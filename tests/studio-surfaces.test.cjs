const test = require("node:test"),
  assert = require("node:assert/strict"),
  path = require("node:path"),
  { pathToFileURL } = require("node:url");
const mod = (p) => import(pathToFileURL(path.resolve(p)));
test("relative luminance resolves auto ink; manual tone and all selections remain independent", async () => {
  const A = await mod("src/js/studio/appearance.js"),
    S = await mod("src/js/studio/state.js"),
    P = await mod("src/js/studio/pricing.js");
  assert.equal(A.relativeLuminance("#000000"), 0);
  assert.equal(A.relativeLuminance("#ffffff"), 1);
  for (const hex of ["#292a2b", "#34465f"])
    assert.equal(A.resolvePatternTone(hex), "light");
  for (const hex of ["#ffffff", "#e9dfc6"])
    assert.equal(A.resolvePatternTone(hex), "dark");
  let c = S.defaultDesign();
  c = S.selectOption(c, 1201, "color", 1201102);
  c = S.selectOption(c, 1201, "finish", 1201203);
  c = S.selectOption(c, 1201, "pattern", 1201303);
  const price = P.priceDesign(c);
  c = S.selectPatternTone(c, 1201, "light");
  c = S.selectOption(c, 1201, "color", 1201101);
  assert.equal(c.selections[0].patternToneMode, "light");
  assert.equal(c.selections[0].finishOptionId, 1201203);
  assert.equal(c.selections[0].patternOptionId, 1201303);
  assert.deepEqual(P.priceDesign(c), price);
  c = S.selectOption(c, 1201, "pattern", 1201301);
  assert.equal(c.selections[0].patternToneMode, "light");
  assert.equal(c.selections[0].finishOptionId, 1201203);
  assert.throws(() => S.selectPatternTone(c, 1201, "neon"), /unavailable/);
});
test("older V2 configurations require explicit surface upgrade and keep unknown choices", async () => {
  const S = await mod("src/js/studio/state.js");
  const old = S.defaultDesign();
  delete old.appearanceVersion;
  old.selections.forEach((r) => delete r.patternToneMode);
  old.selections[0].colorOptionId = 99999;
  const before = JSON.stringify(old),
    m = S.migrateDesign(old);
  assert(m.needsConfirmation);
  assert.equal(m.kind, "appearance");
  assert.equal(JSON.stringify(old), before);
  assert.equal(m.config.selections[0].colorOptionId, 99999);
  assert.equal(m.config.selections[0].patternToneMode, "auto");
  assert(S.validateAppearance(m.config).some((e) => e.includes("color")));
  assert.throws(
    () => S.migrateDesign({ ...old, appearanceVersion: "future-v99" }),
    /saved copy/,
  );
});
test("Original restores physical properties and maps exactly after weave/grain/matte", async () => {
  const T = await mod("src/vendor/three/build/three.module.js"),
    F = await mod("src/js/studio/surfaces.js"),
    D = await mod("src/js/studio/data.js");
  const source = new T.MeshPhysicalMaterial({
    roughness: 0.83,
    metalness: 0.2,
    specularIntensity: 0,
  });
  source.map = new T.Texture();
  source.normalMap = new T.Texture();
  source.roughnessMap = new T.Texture();
  source.metalnessMap = new T.Texture();
  source.normalScale.set(0.8, 0.9);
  const material = F.prepareSurfaceMaterial(source),
    base = F.snapshotSurface(material),
    texture = async () => new T.Texture();
  for (const finish of [
    D.finishes[2],
    D.finishes[3],
    D.finishes[1],
    D.finishes[0],
  ]) {
    const layer = await F.composeSurface({
      base,
      finish,
      pattern: D.patterns[0],
      color: D.colors.find((c) => c.id === 2101),
      texture,
    });
    F.applySurface(material, layer);
  }
  assert.equal(material.map, source.map);
  assert.equal(material.normalMap, source.normalMap);
  assert.equal(material.roughnessMap, source.roughnessMap);
  assert.equal(material.metalnessMap, source.metalnessMap);
  assert.equal(material.roughness, source.roughness);
  assert.equal(material.metalness, source.metalness);
  assert.equal(material.specularIntensity, 0);
  assert.deepEqual(material.normalScale, source.normalScale);
  assert.equal(material.userData.surfaceUniforms.sfSurface.value, 0);
  assert.equal(material.userData.surfaceUniforms.sfPattern.value, 0);
  assert.equal(material.userData.surfaceUniforms.sfNeutralBase.value, 0);
});

test("Slip-On Cloud White neutralizes colored albedo and Original restores it", async () => {
  const T = await mod("src/vendor/three/build/three.module.js"),
    F = await mod("src/js/studio/surfaces.js"),
    D = await mod("src/js/studio/data.js");
  const material = F.prepareSurfaceMaterial(new T.MeshStandardMaterial({
    color: "#b88926", map: new T.Texture(), normalMap: new T.Texture(),
  }));
  const base = F.snapshotSurface(material);
  const upper = D.getTemplate(103).components[0];
  for (const offset of [101, 100]) {
    const choice = D.options.find(o => o.id === upper.id * 1000 + offset && o.kind === "color");
    const preserveBaseColor = choice.preserveSource === true;
    F.applySurface(material, await F.composeSurface({
      base, finish: D.finishes[0], pattern: D.patterns[0],
      color: D.colors.find(c => c.id === choice.colorId),
      preserveBaseColor,
    }));
    assert.equal(material.userData.surfaceUniforms.sfNeutralBase.value, preserveBaseColor ? 0 : 1);
    assert.equal(material.color.getHexString(), preserveBaseColor ? base.color.getHexString() : "ffffff");
    assert.equal(material.map, base.map);
    assert.equal(material.normalMap, base.normalMap);
  }
});
