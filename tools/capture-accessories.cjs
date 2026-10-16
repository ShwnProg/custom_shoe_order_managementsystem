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
    await fs.mkdir("assets/accessories", { recursive: true });
    await fs.mkdir("artifacts/accessory-correction-review", {
      recursive: true,
    });
    browser = await chromium.launch({
      channel: "msedge",
      headless: true,
      args: ["--enable-unsafe-swiftshader"],
    });
    const page = await browser.newPage({
      viewport: { width: 320, height: 240 },
    });
    await page.route("https://**/*", (r) => r.abort());
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(server.url + "/index.php?page=templates");
    await page.evaluate(async () => {
      const T = await import("./src/vendor/three/build/three.module.js"),
        A = await import("./src/js/studio/accessories.js"),
        D = await import("./src/js/studio/accessory-data.js"),
        { studioEnvironment } = await import("./src/js/studio/surfaces.js");
      const symbol = await fetch(
        "./assets/brand/veltra-symbol-contours.json",
      ).then((r) => r.json());
      const logo = new Image();
      logo.src = "./assets/brand/veltra-logo.png";
      await logo.decode();
      const renderer = new T.WebGLRenderer({
        antialias: true,
        preserveDrawingBuffer: true,
      });
      renderer.setSize(320, 240);
      renderer.setPixelRatio(1);
      renderer.outputColorSpace = T.SRGBColorSpace;
      renderer.toneMapping = T.ACESFilmicToneMapping;
      renderer.toneMappingExposure = 1.16;
      const scene = new T.Scene();
      scene.background = new T.Color("#aaa9a6");
      scene.environment = studioEnvironment(renderer).texture;
      scene.add(new T.HemisphereLight(0xffffff, 0xaaaaaa, 2));
      const light = new T.DirectionalLight(0xffffff, 3);
      light.position.set(-2, 4, 5);
      scene.add(light);
      const camera = new T.PerspectiveCamera(36, 4 / 3, 0.01, 20);
      document.body.replaceChildren(renderer.domElement);
      window.renderAccessoryThumb = (type, key, finish) => {
        if (window.thumbGroup) scene.remove(thumbGroup);
        let object;
        if (type === "charm") {
          object = A.createCharm(
            key,
            D.accessoryOptions.find(
              (o) => o.kind === "metal" && o.key === finish,
            ),
            symbol,
            logo,
          );
          camera.position.set(0.06, 0.08, 0.42);
        } else {
          const map = A.labelTexture(logo, key, finish);
          object = new T.Mesh(
            new T.PlaneGeometry(1, key === "full" ? 1 / 3 : 3 / 4),
            new T.MeshStandardMaterial({
              map,
              roughness: 0.95,
              transparent: true,
              alphaTest: 0.02,
            }),
          );
          camera.position.set(0, 0, 1.65);
        }
        window.thumbGroup = object;
        scene.add(object);
        camera.lookAt(0, 0, 0);
        renderer.render(scene, camera);
      };
    });
    for (const style of ["icon", "full"])
      for (const treatment of ["white", "black"]) {
        await page.evaluate(
          ([s, t]) => renderAccessoryThumb("label", s, t),
          [style, treatment],
        );
        await page.locator("canvas").screenshot({
          path: `assets/accessories/label-${style}-${treatment}.png`,
        });
      }
    for (const charm of ["icon", "bar", "loop"])
      for (const finish of ["silver", "black"]) {
        await page.evaluate(
          ([c, f]) => renderAccessoryThumb("charm", c, f),
          [charm, finish],
        );
        await page.locator("canvas").screenshot({
          path: `assets/accessories/charm-${charm}-${finish}.png`,
        });
      }
    await page.setViewportSize({ width: 1000, height: 750 });
    await page.goto(server.url + "/index.php?page=templates");
    await page.evaluate(async () => {
      const { createViewer } = await import("./src/js/studio/viewer.js"),
        { template } = await import("./src/js/studio/data.js"),
        S = await import("./src/js/studio/state.js");
      document.body.replaceChildren();
      const holder = document.createElement("div");
      holder.style.cssText = "position:fixed;inset:0";
      document.body.append(holder);
      window.accessoryViewer = await createViewer(holder, template);
      window.captureConfig = S.defaultDesign();
      captureConfig.accessories.tongueLogoId = 3100;
      await accessoryViewer.apply(captureConfig);
    });
    for (const [file, id] of [
      ["original", 1301],
      ["none", 1302],
    ]) {
      await page.evaluate((id) => accessoryViewer.focusPart(id), id);
      await page
        .locator("canvas")
        .screenshot({ path: `assets/accessories/${file}.png` });
    }
    for (const [name, logo, treatment, charm, finish, focus, dark] of [
      ["tongue-icon-black-on-light", 3101, 3201, 3300, 3401, 1301],
      ["tongue-full-black-on-light", 3102, 3201, 3300, 3401, 1301],
      ["charm-icon-silver", 3101, 3201, 3301, 3401, 1302],
      ["charm-bar-silver", 3102, 3201, 3302, 3401, 1302],
      ["charm-loop-black", 3101, 3202, 3303, 3402, 1302],
      ["tongue-icon-white-on-dark", 3101, 3202, 3300, 3401, 1301, true],
      ["tongue-white-on-dark", 3102, 3202, 3300, 3401, 1301, true],
      ["tongue-black-on-dark", 3102, 3201, 3300, 3401, 1301, true],
    ]) {
      const details = await page.evaluate(
        async ([logo, label, charm, finish, focus, dark]) => {
          const S = await import("./src/js/studio/state.js");
          captureConfig = S.defaultDesign();
          if (dark)
            for (const row of captureConfig.selections)
              captureConfig = S.selectOption(
                captureConfig,
                row.componentId,
                "color",
                row.componentId * 1000 + 102,
              );
          captureConfig.accessories = {
            assetVersion: "court-attachments-v2",
            tongueLogoId: logo,
            labelTreatmentId: label,
            charmDesignId: charm,
            charmFinishId: finish,
          };
          await accessoryViewer.apply(captureConfig);
          accessoryViewer.focusPart(focus);
          if (focus === 1301) accessoryViewer.focusTongue("right");
          return accessoryViewer.inspectAccessories();
        },
        [logo, treatment, charm, finish, focus, dark],
      );
      await page.locator("canvas").screenshot({
        path: `artifacts/accessory-correction-review/${name}.png`,
      });
      console.log(name, JSON.stringify(details));
    }
    for (const charm of [3301, 3303]) {
      for (const foot of ["right", "left"])
        for (const view of ["side", "three-quarter"]) {
          await page.evaluate(
            async ([charm, foot, view]) => {
              captureConfig.accessories.charmDesignId = charm;
              captureConfig.accessories.charmFinishId = 3401;
              await accessoryViewer.apply(captureConfig);
              accessoryViewer.focusAttachment(foot, view);
            },
            [charm, foot, view],
          );
          await page.locator("canvas").screenshot({
            path:
              "artifacts/accessory-correction-review/eyelet-" +
              charm +
              "-" +
              foot +
              "-" +
              view +
              ".png",
          });
        }
    }
    await page.evaluate(() => accessoryViewer.dispose());
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
