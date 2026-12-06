const test = require('node:test'), assert = require('node:assert/strict');
const { pathToFileURL } = require('node:url'), path = require('node:path');
const load = name => import(pathToFileURL(path.resolve(`src/js/studio/${name}.js`)));

test('explicit sessions isolate new, saved, resumed and migrated work without changing snapshots', async () => {
  const values = new Map();
  global.localStorage = {
    getItem: k => values.get(k) ?? null, setItem: (k,v) => values.set(k,v),
    removeItem: k => values.delete(k), key: i => [...values.keys()][i], get length() { return values.size; },
  };
  const { enterWorkspace } = await load('session'), repo = await load('repository');
  const { defaultDesign, selectOption } = await load('state');
  const { template, MOCK_CUSTOMER_ID } = await load('data');
  const { priceDesign } = await load('pricing');
  const base = 'https://veltra.test/index.php?page=customize&template=white-court';
  const fresh = await enterWorkspace(base + '&mode=new');
  assert.deepEqual(fresh.config, defaultDesign());
  let config = selectOption(fresh.config, 1201, 'finish', 1201203);
  config.size = template.sizes.find(s => s.enabled).value; config.quantity = 2; config.name = 'Design A';
  await repo.persistWorkspace({ ...fresh, config });
  assert.deepEqual((await enterWorkspace(fresh.href)).config, config);
  assert.equal(priceDesign(config).unitCentavos, template.basePriceCentavos + 35000);
  const a = await repo.saveDesign({ config });
  const unrelated = await repo.saveDesign({ config: { ...defaultDesign(), name: 'Unrelated' } });
  await repo.addDesignToCart(config, 'snapshot');
  const cartBefore = values.get('soleform_cart');
  const edit = await enterWorkspace(base + '&mode=edit&design=' + a.id);
  assert.deepEqual(edit.config, a.config);
  assert.equal(edit.savedId, a.id);
  const changed = { ...edit.config, name: 'Updated A' };
  const updated = await repo.saveDesign({ id: edit.savedId, config: changed });
  assert.equal(updated.id, a.id); assert.equal((await repo.listSavedDesigns()).length, 2);
  const copy = await repo.saveDesign({ config: { ...changed, name: 'A copy' } });
  assert.notEqual(copy.id, a.id);
  assert.deepEqual(await repo.getSavedDesign(a.id), updated);
  await repo.persistWorkspace({ ...edit, config: { ...changed, quantity: 3 } });
  assert.equal((await enterWorkspace(edit.href)).config.quantity, 3);
  const newEntry = await enterWorkspace(base + '&mode=new&design=' + a.id);
  assert.deepEqual(newEntry.config, defaultDesign()); assert.equal(newEntry.savedId, null);
  assert.notEqual(newEntry.sessionId, fresh.sessionId);
  const drafts = await repo.listWorkspaceDrafts();
  assert(drafts.some(d => d.sessionId === fresh.sessionId));
  await repo.persistWorkspace({ ...fresh, sessionId: 'older-copy', config, updatedAt: '2020-01-01T00:00:00Z' });
  await repo.persistWorkspace({ ...fresh, sessionId: 'same-name-different-quantity', config: { ...config, quantity: 1 } });
  await repo.persistWorkspace({ ...fresh, sessionId: 'same-design-different-delivery', config, requestDetails: { delivery_address: 'Other test address' } });
  const listed = (await repo.listWorkspaceDrafts()).map(d => d.sessionId);
  assert(listed.includes(fresh.sessionId) && !listed.includes('older-copy'));
  assert(listed.includes('same-name-different-quantity') && listed.includes('same-design-different-delivery'));
  assert.deepEqual((await repo.loadWorkspace('older-copy')).config, config);
  assert.deepEqual((await enterWorkspace(base + '&mode=resume&session=' + fresh.sessionId)).config, config);
  await repo.discardWorkspace(edit.sessionId);
  assert.equal(await repo.loadWorkspace(edit.sessionId), null);
  assert.deepEqual(await repo.getSavedDesign(a.id), updated);
  assert.deepEqual(await repo.getSavedDesign(unrelated.id), unrelated);
  assert.equal(values.get('soleform_cart'), cartBefore);
  assert.deepEqual(defaultDesign(), fresh.config);
  await assert.rejects(enterWorkspace(base.replace('white-court', 'other-template') + '&mode=new'), /template is unavailable/);
  await assert.rejects(enterWorkspace(base + '&mode=edit&design=missing'), /unavailable/);
  await assert.rejects(enterWorkspace(base + '&mode=resume&session=missing'), /no longer available/);
  await assert.rejects(enterWorkspace(base + '&mode=edit&design=' + copy.id + '&session=' + fresh.sessionId), /different design/);
  // Legacy migration is explicit, preserves original data, and does not return
  // after the migrated draft is discarded.
  values.delete(`veltra_workspace_v2:${encodeURIComponent(MOCK_CUSTOMER_ID)}:migration-complete`);
  await repo.persistWorkspace({ config, baseline: JSON.stringify(defaultDesign()), savedId: a.id });
  const legacy = values.get('soleform_custom_workspace_v1');
  assert((await repo.listWorkspaceDrafts()).some(d => d.sessionId === 'legacy-workspace'));
  await repo.discardWorkspace('legacy-workspace');
  assert(!(await repo.listWorkspaceDrafts()).some(d => d.sessionId === 'legacy-workspace'));
  assert.equal(values.get('soleform_custom_workspace_v1'), legacy);
  values.set('veltra_workspace_v2:other-customer:foreign', JSON.stringify({ customerId: 'other-customer', sessionId: 'foreign', config }));
  assert(!(await repo.listWorkspaceDrafts()).some(d => d.sessionId === 'foreign'));
  delete global.localStorage;
});
