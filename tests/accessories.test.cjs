const test = require("node:test"),
  assert = require("node:assert/strict"),
  path = require("node:path"),
  { pathToFileURL } = require("node:url");
const load = (name) =>
  import(pathToFileURL(path.resolve("src/js/studio/" + name + ".js")));
test("accessories charge once per matching pair, replace prices, validate IDs and preserve original designs", async () => {
  const A = await load("accessory-data"),
    S = await load("state"),
    P = await load("pricing");
  let c = S.defaultDesign();
  assert.equal(c.accessories.tongueLogoId, 3101);
  assert.equal(P.priceDesign(c).unitCentavos, 240000);
  for (let i = 0; i < 12; i++) c = A.selectAccessory(c, "charm", 3301);
  assert.equal(P.priceDesign(c).unitCentavos, 265000);
  c = A.selectAccessory(c, "metal", 3402);
  assert.equal(P.priceDesign(c).unitCentavos, 265000);
  c = A.selectAccessory(c, "charm", 3302);
  assert.equal(P.priceDesign(c).unitCentavos, 260000);
  c = A.selectAccessory(c, "charm", 3303);
  assert.equal(P.priceDesign(c).unitCentavos, 255000);
  c = S.selectOption(c, 1201, "finish", 1201204);
  c.quantity = 3;
  assert.equal(P.priceDesign(c).lineCentavos, 915000);
  c = A.selectAccessory(c, "charm", 3300);
  assert.equal(P.priceDesign(c).lineCentavos, 870000);
  assert.equal(
    A.accessorySnapshot(c).selections.find((o) => o.kind === "metal")
      .applicable,
    false,
  );
  assert.throws(() => A.selectAccessory(c, "logo", 3301), /unavailable/);
  const legacy = S.defaultDesign();
  delete legacy.accessories;
  const original = JSON.stringify(legacy);
  const restored = S.migrateDesign(legacy);
  assert.equal(restored.config.accessories.tongueLogoId, 3100);
  assert.equal(restored.config.accessories.charmDesignId, 3300);
  assert.equal(JSON.stringify(legacy), original);
  assert.equal(restored.needsConfirmation, false);
  assert.equal(P.priceDesign(legacy).unitCentavos, 240000);
  const invalid = structuredClone(c);
  invalid.accessories.assetVersion = "future-version";
  assert(S.validateDesign(invalid).some((e) => e.includes("version")));
  assert.throws(() => P.priceDesign(invalid));
});
test("save and cart retain complete, independent accessory snapshots and versioned assets", async () => {
  const storage = new Map();
  global.localStorage = {
    getItem: (k) => storage.get(k) || null,
    setItem: (k, v) => storage.set(k, v),
  };
  const A = await load("accessory-data"),
    S = await load("state"),
    R = await load("repository");
  assert(
    (await R.getTemplateOptions(101)).some(
      (o) => o.id === 3301 && o.kind === "charm",
    ),
  );
  assert.deepEqual(await R.getTemplateOptions(999), []);
  let c = S.defaultDesign();
  c.size = 38;
  c.quantity = 2;
  c = A.selectAccessory(c, "logo", 3102);
  c = A.selectAccessory(c, "label", 3202);
  c = A.selectAccessory(c, "charm", 3301);
  c = A.selectAccessory(c, "metal", 3402);
  const saved = await R.saveDesign({ config: c, preview: "branded-pair" });
  const item = await R.addDesignToCart(c, "charmed-pair"),
    before = JSON.stringify(item);
  assert.equal(item.pricingSnapshot.lineCentavos, 530000);
  assert.equal(item.accessorySnapshot.assetVersion, "court-attachments-v2");
  assert.equal(item.accessorySnapshot.modelAsset, "white-court-v2.glb");
  assert.deepEqual(
    item.accessorySnapshot.selections.map((o) => o.optionId),
    [3102, 3202, 3301, 3402],
  );
  assert.equal(saved.accessorySnapshot.selections[2].surchargeCentavos, 25000);
  c = A.selectAccessory(c, "charm", 3300);
  await R.saveDesign({ id: saved.id, config: c, preview: "no-charm" });
  assert.equal(JSON.stringify((await R.getCart())[0]), before);
  assert.equal(
    (await R.getSavedDesign(saved.id)).config.accessories.charmDesignId,
    3300,
  );
});

test("legacy label IDs map to transparent ink without mutating snapshots", async () => {
  const A = await load("accessory-data"),
    S = await load("state");
  for (const [oldId, color] of [
    [3201, "black"],
    [3202, "white"],
  ]) {
    const c = S.defaultDesign();
    c.accessories = {
      assetVersion: "court-attachments-v1",
      tongueLogoId: 3102,
      labelTreatmentId: oldId,
      charmDesignId: 3301,
      charmFinishId: 3401,
    };
    const before = JSON.stringify(c),
      normalized = S.migrateDesign(c).config;
    assert.equal(JSON.stringify(c), before);
    assert.equal(normalized.accessories.assetVersion, "court-attachments-v2");
    assert.equal(normalized.accessories.logoColorId, oldId);
    assert.equal(A.accessoryChoice("label", oldId).key, color);
    assert.equal(normalized.accessories.attachmentType, "eyelet");
    assert.equal(
      A.selectAccessory(normalized, "charm", 3302).accessories.attachmentType,
      "lace",
    );
    assert.equal(
      A.selectAccessory(normalized, "charm", 3300).accessories.attachmentType,
      "none",
    );
  }
});
