const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs"),
  path = require("node:path"),
  { pathToFileURL } = require("node:url");
const load = (n) =>
  import(pathToFileURL(path.resolve("src/js/studio/" + n + ".js")));
test("detailed GLB maps 11 real parts and preserves all original triangles and UV/normal attributes", async () => {
  const D = await load("data"),
    mapping = JSON.parse(
      fs.readFileSync("assets/models/component-mapping-v2.json"),
    );
  let counts = [];
  for (const v of [1, 2]) {
    const b = fs.readFileSync(`assets/models/white-court-v${v}.glb`),
      g = JSON.parse(b.toString("utf8", 20, 20 + b.readUInt32LE(12)));
    assert.equal(b.readUInt32LE(8), b.length);
    assert.equal(g.meshes.length, v === 1 ? 3 : 11);
    assert.equal(g.images.length, 3);
    assert(!g.animations?.length);
    assert(!g.cameras?.length);
    let triangles = 0;
    for (const m of g.meshes)
      for (const p of m.primitives) {
        assert(p.attributes.NORMAL !== undefined);
        assert(p.attributes.TEXCOORD_0 !== undefined);
        triangles += g.accessors[p.indices].count / 3;
      }
    counts.push(triangles);
    if (v === 2)
      for (const c of D.template.components) {
        assert(g.nodes.some((n) => n.name === c.mesh));
        assert(
          mapping.components.some((m) => m.id === c.id && m.mesh === c.mesh),
        );
      }
  }
  assert.equal(counts[0], 84337);
  assert.equal(counts[1], counts[0]);
  assert.equal(new Set(D.options.map((o) => o.id)).size, D.options.length);
});
test("valid compatibility, pattern prices, integer centavos and repeat clicks", async () => {
  const S = await load("state"),
    P = await load("pricing");
  let c = S.defaultDesign();
  assert.deepEqual(S.validateAppearance(c), []);
  assert.equal(P.priceDesign(c).unitCentavos, 240000);
  for (let i = 0; i < 12; i++) {
    c = S.selectOption(c, 1201, "finish", 1201203);
    c = S.selectOption(c, 1201, "pattern", 1201302);
  }
  assert.equal(P.priceDesign(c).unitCentavos, 295000);
  c.quantity = 3;
  assert.equal(P.priceDesign(c).lineCentavos, 885000);
  assert.throws(
    () => S.selectOption(c, 1207, "finish", 1207203),
    /unavailable/,
  );
  assert.throws(() => S.selectOption(c, 1201, "color", 1202101), /unavailable/);
  assert(
    S.validateDesign(c, { forCart: true }).some((e) => e.includes("size")),
  );
  c.size = 45;
  assert(S.validateDesign(c).length);
  c.size = 38;
  assert.deepEqual(S.validateDesign(c), []);
  c.selections[0].patternOptionId = 999;
  assert(S.validateAppearance(c).some((e) => e.includes("pattern")));
});
test("explicit migration maps legacy parts, preserves old IDs/source and paid upgrade once", async () => {
  const S = await load("state"),
    L = await load("legacy-state"),
    P = await load("pricing");
  let old = L.defaultDesign();
  old.selections[0].colorOptionId = 1101 * 100 + 104;
  old.selections[0].finishOptionId = 1101 * 100 + 202;
  old.size = 38;
  old.quantity = 2;
  const original = JSON.stringify(old),
    m = S.migrateDesign(old);
  assert(m.needsConfirmation);
  assert.equal(JSON.stringify(old), original);
  assert.deepEqual(S.validateDesign(m.config), []);
  assert.equal(m.config.selections[0].colorOptionId, 1201104);
  assert.equal(m.config.selections[1].colorOptionId, 1202104);
  assert.equal(m.config.selections[6].colorOptionId, 1207101);
  assert.equal(P.priceDesign(m.config).unitCentavos, 290000);
  assert.equal(P.priceDesign(m.config).lineCentavos, 580000);
  assert.equal(
    m.config.selections.filter((s) => s.finishOptionId === 1201902).length,
    1,
  );
  old.selections[0].colorOptionId = 99999;
  const invalid = S.migrateDesign(old);
  assert.equal(invalid.config.selections[0].colorOptionId, null);
  assert(S.validateAppearance(invalid.config).length);
  assert.throws(
    () => S.migrateDesign({ ...old, configurationVersion: 99 }),
    /saved copy/,
  );
});
test("save without size, restore pricing, owned update, immutable cart and storage failures", async () => {
  const storage = new Map();
  global.localStorage = {
    getItem: (k) => storage.get(k) || null,
    setItem: (k, v) => storage.set(k, v),
  };
  const R = await load("repository"),
    S = await load("state");
  let c = S.defaultDesign();
  c = S.selectOption(c, 1201, "finish", 1201204);
  const d = await R.saveDesign({ config: c });
  assert.equal(d.config.size, null);
  assert.equal(d.pricingSnapshot.unitCentavos, 290000);
  await assert.rejects(R.addDesignToCart(c, null), /Select a size/);
  c.size = 38;
  const item = await R.addDesignToCart(c, "preview"),
    snapshot = JSON.stringify(item);
  c = S.selectOption(c, 1201, "pattern", 1201303);
  await R.saveDesign({ id: d.id, config: c });
  assert.equal((await R.listSavedDesigns()).length, 1);
  assert.equal(JSON.stringify((await R.getCart())[0]), snapshot);
  assert.equal(item.selectionSnapshot[0].pattern, "Solid");
  await assert.rejects(
    R.saveDesign({ id: "other-owner", config: c }),
    /no longer available/,
  );
  await R.persistWorkspace({ savedId: d.id, config: c, baseline: "baseline" });
  assert.deepEqual((await R.loadWorkspace()).config, c);
  const before = storage.get("soleform_custom_designs_v1");
  localStorage.setItem = () => {
    throw Error("quota");
  };
  await assert.rejects(R.saveDesign({ id: d.id, config: c }), /could not save/);
  assert.equal(storage.get("soleform_custom_designs_v1"), before);
  storage.set("soleform_custom_designs_v1", "corrupt");
  await assert.rejects(R.listSavedDesigns(), /preserved/);
});
test("versioned SQL catalog seeds agree with frontend and retain historical rows", async () => {
  const D = await load("data"),
    sql =
      fs.readFileSync(
        "database/migrations/004_detailed_customization.sql",
        "utf8",
      ) +
      fs.readFileSync("database/migrations/005_customizer_palette.sql", "utf8");
  for (const o of D.options.filter(o => D.getTemplate(101).components.some(c => c.id === o.componentId)))
    assert(sql.includes(`VALUES(${o.id},101,${o.componentId},`));
  assert(
    !/DELETE FROM|TRUNCATE TABLE|CREATE TABLE (users|cart|orders|products)\b/.test(
      sql,
    ),
  );
  assert(sql.includes("customization_surface_assets"));
  assert(sql.includes("ENUM('color','finish','pattern')"));
  assert(sql.includes("retired_version=2"));
  for (const f of [
    "woven-normal.png",
    "grain-normal.png",
    "woven-solid.png",
    "grain-microcheck.png",
    "original-pinstripe.png",
  ])
    assert(fs.statSync("assets/materials/" + f).size > 100);
});

test("pair preview refresh changes only derived imagery, preserves prices/configuration/timestamps and ignores stale tabs", async () => {
  const storage = new Map();
  global.localStorage = {
    getItem: (k) => storage.get(k) || null,
    setItem: (k, v) => storage.set(k, v),
  };
  const R = await load("repository"),
    S = await load("state");
  const config = S.defaultDesign();
  config.size = 38;
  const saved = await R.saveDesign({ config, preview: "old-single-shoe" });
  await R.addDesignToCart(config, "historical-cart-image");
  const rows = JSON.parse(storage.get("soleform_custom_designs_v1"));
  delete rows[0].previewPresentationVersion;
  storage.set("soleform_custom_designs_v1", JSON.stringify(rows));
  const before = await R.getSavedDesign(saved.id),
    cartBefore = JSON.stringify(await R.getCart());
  const stale = S.selectOption(config, 1201, "color", 1201104);
  assert.equal(
    await R.refreshSavedDesignPreview(saved.id, stale, "wrong-preview"),
    false,
  );
  assert.equal(
    await R.refreshSavedDesignPreview(saved.id, config, "new-pair-preview"),
    true,
  );
  const after = await R.getSavedDesign(saved.id);
  assert.equal(after.preview, "new-pair-preview");
  assert.equal(
    after.previewPresentationVersion,
    "pair-v2-surface-v2-attachments-v2",
  );
  assert.equal(after.updatedAt, before.updatedAt);
  assert.equal(after.createdAt, before.createdAt);
  assert.deepEqual(after.config, before.config);
  assert.deepEqual(after.pricingSnapshot, before.pricingSnapshot);
  assert.equal(JSON.stringify(await R.getCart()), cartBefore);
  assert.equal((await R.listSavedDesigns()).length, 1);
  assert.equal(
    await R.refreshSavedDesignPreview(saved.id, config, "redundant"),
    false,
  );
});

test("editable carts reprice base and upgrades once per pair, flag invalid rows and preserve saved/history snapshots", async () => {
  const storage = new Map();
  global.localStorage = {
    getItem: (k) => storage.get(k) || null,
    setItem: (k, v) => storage.set(k, v),
  };
  const R = await load("repository"),
    S = await load("state");
  let config = S.defaultDesign();
  config.size = 38;
  config.quantity = 2;
  config = S.selectOption(config, 1201, "finish", 1201203);
  await R.addDesignToCart(config, "pair");
  const rows = JSON.parse(storage.get("soleform_cart"));
  rows[0].price = 1550;
  rows[0].unitPriceCentavos = 155000;
  rows[0].pricingSnapshot.baseCentavos = 120000;
  const invalid = structuredClone(rows[0]);
  invalid.cartItemId = "unavailable";
  invalid.configuration.selections[0].colorOptionId = 999;
  rows.push(invalid, { type: "ready_pair", price: 100, quantity: 1 });
  storage.set("soleform_cart", JSON.stringify(rows));
  storage.set("soleform_orders", "historical order snapshot");
  const saved = await R.saveDesign({ config });
  const before = storage.get("soleform_custom_designs_v1");
  const cart = await R.getCart();
  assert.equal(cart[0].price, 2750);
  assert.equal(cart[0].pricingSnapshot.lineCentavos, 550000);
  assert.match(cart[1].pricingError, /available color/i);
  assert.equal(cart[2].price, 100);
  assert.equal(storage.get("soleform_orders"), "historical order snapshot");
  assert.equal(storage.get("soleform_custom_designs_v1"), before);
  assert.equal((await R.getSavedDesign(saved.id)).config.quantity, 2);
  assert.deepEqual(
    await R.getCart(),
    cart,
    "repeat reads do not add surcharges",
  );
});
