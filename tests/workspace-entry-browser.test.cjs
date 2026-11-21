const test = require('node:test'), assert = require('node:assert/strict');
const fs = require('node:fs/promises'), path = require('node:path');
const { startPhpServer } = require('../tools/php-server.cjs');
const { chromium } = require(path.join(process.env.TEMP, 'soleform-dom-check/node_modules/playwright'));

test('new, edit, Save as New, draft resume, protected exits and immutable saved/cart data', { timeout: 240000 }, async () => {
  const server = await startPhpServer(); let browser;
  try {
    browser = await chromium.launch({ channel: 'msedge', headless: true, args: ['--enable-unsafe-swiftshader'] });
    const page = await browser.newPage({ viewport: { width: 1440, height: 1000 } });
    const errors = [], warnings = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('dialog', async d => { warnings.push(d.type()); await d.accept(); });
    await page.route('https://**/*', r => r.abort());
    const ready = () => page.waitForFunction(() => document.querySelector('.workspace-actions .studio-primary')?.disabled === false);
    const session = () => page.evaluate(async () => {
      const repo = await import('/src/js/studio/repository.js');
      return repo.loadWorkspace(new URL(location.href).searchParams.get('session'));
    });
    const records = () => page.evaluate(async () => (await import('/src/js/studio/repository.js')).listSavedDesigns());
    const go = async suffix => { await page.goto(server.url + '/index.php?page=' + suffix); };
    const newFromTemplate = async () => {
      await page.locator('[data-template-id="101"]').getByRole('link', { name: 'Customize', exact: true }).click(); await ready();
      assert.equal(new URL(page.url()).searchParams.get('mode'), 'new');
      assert.equal(new URL(page.url()).searchParams.get('design'), null);
      assert.equal((await session()).savedId, null);
      assert.equal(await page.locator('.workspace-entry-indicator').innerText(), 'New design');
    };
    const save = async (name, asNew = false) => {
      if (asNew) { await page.locator('.workspace-more-trigger').click(); await page.getByRole('menuitem', { name: 'Save as New' }).click(); }
      else await page.getByRole('button', { name: 'Save Design', exact: true }).click();
      const dialog = page.getByRole('dialog', { name: asNew ? 'Save as New' : 'Save your design', exact: true });
      await dialog.locator('input').fill(name);
      await dialog.getByRole('button', { name: 'Save design', exact: true }).click();
      await dialog.waitFor({ state: 'hidden' });
    };
    await fs.mkdir('artifacts/session-review', { recursive: true });
    await go('templates'); await newFromTemplate();
    const defaults = (await session()).config;
    assert.equal(await page.locator('.workspace-live-price').innerText(), '₱2,400');
    await page.locator('.workspace-tray').screenshot({ path: 'artifacts/session-review/tray-1440.png' });
    assert((await fs.readFile('artifacts/session-review/tray-1440.png')).equals(await fs.readFile('artifacts/toolbar-review/after/tray-1440.png')));
    await page.screenshot({ path: 'artifacts/session-review/new-desktop.png', fullPage: true });
    await page.getByRole('tab', { name: 'Material', exact: true }).click();
    await page.locator('[data-option-id="1201203"]').click(); await ready();
    const changed = (await session()).config;
    await page.reload(); await ready();
    assert.deepEqual((await session()).config, changed);
    assert(warnings.includes('beforeunload'));
    await page.locator('.workspace-part-picker summary').click();
    await page.locator('[data-part-id="1302"]').click();
    await page.locator('[data-accessory-id="3301"]').click(); await ready();
    await page.getByRole('button', { name: 'Finish Editing', exact: true }).click();
    await page.locator('#review-size-40').click();
    await page.locator('#review-quantity').selectOption('2');
    await page.locator('#review-name').fill('Design A'); await page.locator('#review-name').press('Tab');
    await save('Design A');
    const a = (await records())[0];
    assert.equal(a.config.size, 40); assert.equal(a.config.quantity, 2);
    await page.evaluate(async config => {
      const repo = await import('/src/js/studio/repository.js');
      await repo.saveDesign({ config: { ...config, name: 'Unrelated' } });
      await repo.addDesignToCart(config, 'immutable preview');
    }, a.config);
    const snapshots = await page.evaluate(() => ({ cart: localStorage.soleform_cart, saved: JSON.parse(localStorage.soleform_custom_designs_v1).find(d => d.config.name === 'Unrelated') }));
    await page.getByRole('button', { name: 'Back to Editing' }).click();
    await page.locator('.workspace-back').click();
    await newFromTemplate();
    assert.deepEqual((await session()).config, defaults);
    assert.equal((await records()).length, 2);
    await page.locator('.workspace-back').click();
    await go('saved-designs');
    await page.locator('.studio-card').filter({ has: page.getByRole('heading', { name: 'Design A', exact: true }) }).getByRole('link', { name: /Continue Design/ }).click();
    await ready();
    assert.deepEqual((await session()).config, a.config);
    assert.equal((await session()).savedId, a.id);
    assert.equal(await page.locator('.workspace-entry-indicator').innerText(), 'Editing saved design');
    await page.screenshot({ path: 'artifacts/session-review/edit-desktop.png', fullPage: true });
    await page.locator('[data-option-id="1201102"]').click(); await ready();
    await save('Updated A');
    assert.equal((await records()).length, 2);
    assert.equal((await session()).savedId, a.id);
    const updated = (await records()).find(d => d.id === a.id);
    await save('Copy of A', true);
    assert.equal((await records()).length, 3);
    assert.deepEqual((await records()).find(d => d.id === a.id), updated);
    const copy = (await session()).savedId;
    await page.locator('[data-option-id="1201104"]').click(); await ready();
    const discardedSession = (await session()).sessionId;
    await page.locator('.workspace-back').click();
    const leave = page.getByRole('dialog', { name: 'Leave this design?', exact: true });
    assert(await leave.isVisible());
    await leave.getByRole('button', { name: 'Keep Editing', exact: true }).click();
    assert(await page.locator('#studio-editor').isVisible());
    await page.locator('.workspace-back').click();
    await page.keyboard.press('Escape');
    assert.equal(await leave.isVisible(), false);
    await page.locator('.workspace-back').click();
    await leave.getByRole('button', { name: 'Discard Changes', exact: true }).click();
    await page.locator('[data-template-id="101"]').getByRole('link', { name: 'Customize', exact: true }).waitFor();
    assert.deepEqual((await records()).find(d => d.id === a.id), updated);
    assert.equal((await records()).find(d => d.id === copy).config.selections[0].colorOptionId, 1201102);
    assert.equal(await page.evaluate(async id => (await import('/src/js/studio/repository.js')).loadWorkspace(id), discardedSession), null);
    await newFromTemplate();
    await page.locator('[data-option-id="1201104"]').click(); await ready();
    const unfinished = await session();
    await go('templates');
    await page.getByRole('link', { name: 'Resume draft', exact: true }).click(); await ready();
    assert.equal((await session()).sessionId, unfinished.sessionId);
    assert.deepEqual((await session()).config, unfinished.config);
    await page.locator('.workspace-back').click();
    await page.evaluate(() => {
      window.originalStorageSet = Storage.prototype.setItem;
      Storage.prototype.setItem = function(k,v) { if (k === 'soleform_custom_designs_v1') throw Error('Storage full'); return window.originalStorageSet.call(this,k,v); };
    });
    await leave.getByRole('button', { name: 'Save and Leave', exact: true }).click();
    assert(await leave.isVisible());
    assert.match(await leave.innerText(), /Could not save your design/);
    assert.equal((await records()).length, 3);
    await page.evaluate(() => { Storage.prototype.setItem = window.originalStorageSet; });
    await leave.getByRole('button', { name: 'Save and Leave', exact: true }).click();
    await page.locator('[data-template-id="101"]').getByRole('link', { name: 'Customize', exact: true }).waitFor();
    assert.equal((await records()).length, 4);
    assert.deepEqual(await page.evaluate(() => ({ cart: localStorage.soleform_cart, saved: JSON.parse(localStorage.soleform_custom_designs_v1).find(d => d.config.name === 'Unrelated') })), snapshots);
    for (const width of [390, 320, 768, 1024]) {
      await page.setViewportSize({ width, height: 950 });
      await newFromTemplate();
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
      const s = await session(); assert.deepEqual(s.config, defaults);
      if (width === 390) {
        await page.locator('.workspace-tray').screenshot({ path: 'artifacts/session-review/tray-390.png' });
        assert.equal(await page.locator('[data-option-id="1201101"]').getAttribute('aria-pressed'), 'true');
      }
      await page.screenshot({ path: `artifacts/session-review/new-${width}.png`, fullPage: true });
      const tray = await page.locator('.workspace-tray').evaluate(n => {
        const r = n.getBoundingClientRect(); return { y: r.y + scrollY, height: r.height };
      });
      await go('customize&mode=edit&template=white-court&design=' + a.id); await ready();
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
      assert.deepEqual(await page.locator('.workspace-tray').evaluate(n => {
        const r = n.getBoundingClientRect(); return { y: r.y + scrollY, height: r.height };
      }), tray);
      await page.screenshot({ path: `artifacts/session-review/edit-${width}.png`, fullPage: true });
      await page.locator('.workspace-more-trigger').click();
      await page.getByRole('menuitem', { name: 'Save as New', exact: true }).click();
      const copyDialog = page.getByRole('dialog', { name: 'Save as New', exact: true });
      assert(await copyDialog.isVisible());
      await copyDialog.getByRole('button', { name: 'Cancel', exact: true }).click();
      await page.locator('.workspace-back').click();
    }
    await go('customize&mode=edit&template=white-court&design=missing');
    await page.getByRole('heading', { name: 'This design is unavailable.' }).waitFor();
    assert(await page.getByRole('link', { name: 'Saved Designs', exact: true }).isVisible());
    assert(errors.every(e => e.includes('saved design is unavailable')), errors.join('\n'));
  } finally { await browser?.close(); await server.close(); }
});
