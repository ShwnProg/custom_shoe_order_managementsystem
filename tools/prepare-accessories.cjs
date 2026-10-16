// Sample the actual V2 mesh in localized right-foot coordinates. Never guess screen positions.
const fs = require("node:fs/promises"),
  path = require("node:path");
const { startPhpServer } = require("./php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
(async () => {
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
      const { template } = await import("./src/js/studio/data.js");
      const pair = createShoePair(
        (await new GLTFLoader().loadAsync(template.model)).scene,
        template.components,
      );
      const localMesh = (id) =>
        new T.Mesh(
          pair.components.get(id).right.geometry,
          new T.MeshBasicMaterial({ side: T.DoubleSide }),
        );
      const tongue = localMesh(1203),
        laces = localMesh(1207);
      const sample = (mesh, x, z) => {
        mesh.updateMatrixWorld();
        const ray = new T.Raycaster(
          new T.Vector3(x, 2, z),
          new T.Vector3(0, -1, 0),
        );
        const hit = ray.intersectObject(mesh)[0];
        if (!hit) throw Error(`No verified attachment surface at ${x}, ${z}`);
        const n = hit.face.normal.clone();
        if (n.y < 0) n.negate();
        return { point: hit.point.toArray(), normal: n.toArray() };
      };
      const patches = {};
      for (const [key, width, depth] of [
        ["icon", 0.2, 0.15],
        ["full", 0.36, 0.14],
      ]) {
        const points = [],
          normals = [],
          segmentsX = 24,
          segmentsY = 12;
        for (let j = 0; j <= segmentsY; j++)
          for (let i = 0; i <= segmentsX; i++) {
            const hit = sample(
              tongue,
              0.08 + (i / segmentsX - 0.5) * width,
              -0.35 + (0.5 - j / segmentsY) * depth,
            );
            points.push(hit.point);
            normals.push(hit.normal);
          }
        patches[key] = { width, depth, segmentsX, segmentsY, points, normals };
      }
      const mount = sample(laces, 0.08, 0.55);
      const mapping = {
        templateId: 101,
        configurationVersion: 2,
        assetVersion: "court-attachments-v2",
        model: "assets/models/white-court-v2.glb",
        coordinateSpace: "localized-right-foot",
        sourceComponents: { tongue: 1203, lace: 1207 },
        patches,
        eyelet: {
          componentId: 1208,
          point: [-0.1292550538, 0.830567528, -0.232210946],
          // Sampled outer upper rest path; localized anatomy is reflected per foot.
          path: [],
          pendant: [],
        },
        charm: {
          ...mount,
          width: 0.26,
          thickness: 0.012,
          laceRadius: 0.022,
          mounting: "rear loops around lower transverse lace",
        },
      };
      // Raycast the outer panel at the hanging assembly's heights.
      const eyeletPositions =
        pair.components.get(1208).right.geometry.attributes.position;
      const center = new T.Vector3();
      let count = 0;
      for (let i = 0; i < eyeletPositions.count; i++)
        if (eyeletPositions.getX(i) < 0) {
          center.add(new T.Vector3().fromBufferAttribute(eyeletPositions, i));
          count++;
        }
      if (count !== 440)
        throw Error(
          "Re-prepare the changed outer-eyelet topology before publishing.",
        );
      center.divideScalar(count);
      mapping.eyelet.point = center.toArray();
      const covariance = Array.from({ length: 3 }, () => [0, 0, 0]);
      for (let i = 0; i < eyeletPositions.count; i++)
        if (eyeletPositions.getX(i) < 0) {
          const v = new T.Vector3()
            .fromBufferAttribute(eyeletPositions, i)
            .sub(center)
            .toArray();
          for (let r = 0; r < 3; r++)
            for (let c = 0; c < 3; c++)
              covariance[r][c] += (v[r] * v[c]) / count;
        }
      const inverse = new T.Matrix3().set(...covariance.flat()).invert();
      const axis = new T.Vector3(-1, 0, 0);
      for (let i = 0; i < 30; i++) axis.applyMatrix3(inverse).normalize();
      if (axis.x > 0) axis.negate();
      mapping.eyelet.normal = axis.toArray();
      mapping.eyelet.pendantClearance = 0.025;
      mapping.eyelet.chainClearance = 0.055;
      mapping.eyelet.jumpRing = {
        normalOffset: 0.023,
        downOffset: 0.004,
        radii: [0.03, 0.017],
      };
      mapping.eyelet.wireRadius = 0.0035;
      mapping.eyelet.linkHalfWidth = 0.015;
      const upper = new T.Group();
      for (const c of template.components)
        if (![1207, 1208, 1209, 1210].includes(c.id))
          upper.add(localMesh(c.id));
      const outside = (y, z) => {
        upper.updateMatrixWorld();
        const hits = new T.Raycaster(
          new T.Vector3(-2, y, z),
          new T.Vector3(1, 0, 0),
        ).intersectObject(upper, true);
        if (!hits.length) throw Error("Missing outer upper rest surface");
        return [hits[0].point.x - 0.022, y, z];
      };
      mapping.eyelet.path = [0.81, 0.77, 0.73, 0.69].map((y) =>
        outside(y, center.z),
      );
      mapping.eyelet.pendant = outside(0.62, center.z);
      console.log(JSON.stringify(mapping.eyelet));
      // Trace the supplied symbol's alpha boundary into real extrudable geometry.
      const img = new Image();
      img.src = "./assets/brand/veltra-logo.png";
      await img.decode();
      const canvas = document.createElement("canvas");
      canvas.width = 160;
      canvas.height = 108;
      const ctx = canvas.getContext("2d");
      ctx.drawImage(img, 0, 0, 500, 327, 2, 2, 156, 104);
      const pixels = ctx.getImageData(0, 0, 160, 108).data;
      const solid = (x, y) =>
        x >= 0 &&
        y >= 0 &&
        x < 160 &&
        y < 108 &&
        pixels[(y * 160 + x) * 4 + 3] > 96;
      const edges = new Map(),
        add = (x, y, xx, yy) => edges.set(x + "," + y, [xx, yy]);
      for (let y = 0; y < 108; y++)
        for (let x = 0; x < 160; x++)
          if (solid(x, y)) {
            if (!solid(x, y - 1)) add(x, y, x + 1, y);
            if (!solid(x + 1, y)) add(x + 1, y, x + 1, y + 1);
            if (!solid(x, y + 1)) add(x + 1, y + 1, x, y + 1);
            if (!solid(x - 1, y)) add(x, y + 1, x, y);
          }
      const contours = [];
      while (edges.size) {
        const first = edges.keys().next().value,
          points = [];
        let key = first;
        do {
          const p = key.split(",").map(Number),
            next = edges.get(key);
          if (!next) break;
          points.push([p[0] / 160 - 0.5, 0.5 - p[1] / 108]);
          edges.delete(key);
          key = next.join(",");
        } while (key !== first && points.length < 5000);
        if (points.length > 20) {
          // Remove redundant collinear pixel edges without inventing a different mark.
          const simple = points.filter((p, i) => {
            const a = points[(i + points.length - 1) % points.length],
              b = points[(i + 1) % points.length];
            return (
              Math.abs(
                (p[0] - a[0]) * (b[1] - p[1]) - (p[1] - a[1]) * (b[0] - p[0]),
              ) > 1e-8
            );
          });
          contours.push(simple);
        }
      }
      return {
        mapping,
        symbol: {
          asset: "assets/brand/veltra-logo.png",
          sourceRegion: [0, 0, 500, 327],
          aspect: 500 / 327,
          contours,
        },
      };
    });
    await fs.writeFile(
      "assets/models/court-attachments-v2.json",
      JSON.stringify(result.mapping, null, 2),
    );
    await fs.writeFile(
      "assets/brand/veltra-symbol-contours.json",
      JSON.stringify(result.symbol),
    );
    console.log(
      `Prepared ${Object.keys(result.mapping.patches).length} fitted label regions, a raycast lace mount and ${result.symbol.contours.length} official symbol contours.`,
    );
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
