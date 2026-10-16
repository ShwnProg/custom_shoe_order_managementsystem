const test = require("node:test"),
  assert = require("node:assert/strict"),
  path = require("node:path");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
test(
  "actual alpha decals, opaque tongues and outer-eyelet hardware clear the upper on both feet",
  { timeout: 180000 },
  async () => {
    const server = await startPhpServer();
    let browser;
    try {
      browser = await chromium.launch({ channel: "msedge", headless: true });
      const page = await browser.newPage();
      await page.goto(server.url + "/index.php?page=templates");
      const result = await page.evaluate(async () => {
        const T = await import("./src/vendor/three/build/three.module.js");
        const { GLTFLoader } =
          await import("./src/vendor/three/addons/loaders/GLTFLoader.js");
        const { createShoePair } = await import("./src/js/studio/pair.js");
        const { createAttachmentLayer } =
          await import("./src/js/studio/accessories.js");
        const { template } = await import("./src/js/studio/data.js");
        const S = await import("./src/js/studio/state.js"),
          A = await import("./src/js/studio/accessory-data.js");
        const pair = createShoePair(
          (await new GLTFLoader().loadAsync(template.model)).scene,
          template.components,
        );
        const layer = await createAttachmentLayer(pair, template),
          report = [];
        for (const charm of [3301, 3303]) {
          let c = A.selectAccessory(S.defaultDesign(), "charm", charm);
          layer.commit(layer.prepare(c));
          pair.group.updateMatrixWorld(true);
          for (const [foot, parent] of Object.entries(pair.feet)) {
            const sign = foot === "right" ? 1 : -1;
            const shells = template.components
              .filter((c) => c.id !== 1208)
              .map(
                (c) =>
                  new T.Mesh(
                    pair.components.get(c.id)[foot].geometry,
                    new T.MeshBasicMaterial({ side: T.DoubleSide }),
                  ),
              );
            shells.forEach((m) => m.updateMatrixWorld());
            const attachments = parent.children.find(
              (o) => o.name === foot + "_veltra_attachments",
            );
            const logo = attachments.children.find(
              (o) => o.userData.componentId === 1301,
            );
            const pixels = logo.material.map.image
              .getContext("2d")
              .getImageData(0, 0, 1024, logo.material.map.image.height).data;
            const alpha = { corner: pixels[3], transparent: 0, ink: 0 };
            for (let i = 3; i < pixels.length; i += 4) {
              if (pixels[i] === 0) alpha.transparent++;
              if (pixels[i] === 255) alpha.ink++;
            }
            const inverse = parent.matrixWorld.clone().invert();
            const clearance = [];
            attachments.children
              .filter((o) => o.name.startsWith("veltra_charm_"))
              .forEach((g) =>
                g.traverse((mesh) => {
                  if (!mesh.isMesh) return;
                  const matrix = inverse.clone().multiply(mesh.matrixWorld),
                    positions = mesh.geometry.attributes.position;
                  let min = Infinity,
                    inside = 0,
                    samples = 0,
                    metalInside = 0;
                  const metal = new T.Mesh(
                    pair.components.get(1208)[foot].geometry,
                    new T.MeshBasicMaterial({ side: T.DoubleSide }),
                  );
                  metal.updateMatrixWorld();
                  for (
                    let i = 0;
                    i < positions.count;
                    i +=
                      mesh.name.includes("ring") || mesh.name.includes("link")
                        ? 1
                        : Math.max(1, Math.floor(positions.count / 180))
                  ) {
                    const p = new T.Vector3()
                      .fromBufferAttribute(positions, i)
                      .applyMatrix4(matrix);
                    const exits = new T.Raycaster(
                      p,
                      new T.Vector3(-sign, 0, 0),
                    ).intersectObject(metal);
                    const distances = exits
                      .map((h) => h.distance)
                      .filter(
                        (d, i, all) =>
                          i === 0 || Math.abs(d - all[i - 1]) > 1e-6,
                      );
                    if (distances.length % 2) metalInside++;
                    const ray = new T.Raycaster(
                      new T.Vector3(-2 * sign, p.y, p.z),
                      new T.Vector3(sign, 0, 0),
                    );
                    const hit = ray.intersectObjects(shells, false)[0];
                    if (!hit) continue;
                    const gap = (hit.point.x - p.x) * sign;
                    min = Math.min(min, gap);
                    samples++;
                    if (gap < -0.001) inside++;
                  }
                  clearance.push({
                    name: mesh.name || mesh.geometry.type,
                    min,
                    samples,
                    inside,
                    metalInside,
                  });
                }),
              );
            report.push({
              charm,
              foot,
              alpha,
              tongueOpaque:
                !pair.components.get(1203)[foot].material.transparent,
              clearance,
            });
          }
        }
        layer.dispose();
        return report;
      });
      console.log(
        "Verified alpha, opaque tongues and upper/eyelet clearance for",
        result.length,
        "actual foot/charm assemblies.",
      );
      for (const row of result) {
        assert.equal(row.alpha.corner, 0);
        assert(row.alpha.ink > 0);
        assert(row.alpha.transparent > row.alpha.ink);
        assert(row.tongueOpaque);
        for (const mesh of row.clearance) {
          assert.equal(
            mesh.inside,
            0,
            `${row.foot} ${row.charm} ${mesh.name}: clearance ${mesh.min}`,
          );
          assert.equal(
            mesh.metalInside,
            0,
            `${row.foot} ${row.charm} ${mesh.name} intersects eyelet`,
          );
        }
      }
    } finally {
      await browser?.close();
      await server.close();
    }
  },
);
