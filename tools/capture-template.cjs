// Rebuild the lightweight catalog image from the actual customization model.
const path = require("node:path");
const { startPhpServer } = require("./php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));
(async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true,
      args: ["--enable-unsafe-swiftshader"] });
    const page = await browser.newPage({ viewport: { width: 1000, height: 750 }, deviceScaleFactor: 1 });
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(server.url + "/index.php?page=templates");
    await page.evaluate(async () => {
      document.body.replaceChildren();
      const holder = document.createElement("div");
      holder.style.cssText = "position:fixed;inset:0";
      document.body.append(holder);
      const { createViewer } = await import("./src/js/studio/viewer.js");
      const { template } = await import("./src/js/studio/data.js");
      const { defaultDesign } = await import("./src/js/studio/state.js");
      window.previewViewer = await createViewer(holder, template);
      await previewViewer.apply(defaultDesign());
      // Catalog tiles need breathing room beyond the interactive viewer's fit.
      previewViewer.zoom(1.24);
    });
    await page.locator("canvas").screenshot({ path: "assets/models/white-court-pair-preview.png" });
    await page.evaluate(() => previewViewer.dispose());
    console.log("Rendered VELTRA Court pair preview from white-court-v2.glb");
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((error) => { console.error(error); process.exitCode = 1; });
