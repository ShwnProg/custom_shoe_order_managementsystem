// Rebuild the lightweight catalog image from the actual customization model.
const path = require("node:path");
const { startPhpServer } = require("./php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));
(async () => {
  const slug = process.argv[2] || "white-court";
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true,
      args: ["--enable-unsafe-swiftshader"] });
    const page = await browser.newPage({ viewport: { width: 1000, height: 750 }, deviceScaleFactor: 1 });
    page.on("console", message => { if (message.type() === "error") console.error(message.text()); });
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(server.url + "/index.php?page=templates");
    await page.evaluate(async (slug) => {
      document.body.replaceChildren();
      const holder = document.createElement("div");
      holder.style.cssText = "position:fixed;inset:0";
      document.body.append(holder);
      const { createViewer } = await import("./src/js/studio/viewer.js");
      const { getTemplate } = await import("./src/js/studio/data.js");
      const template = getTemplate(slug);
      const { defaultDesign } = await import("./src/js/studio/state.js");
      window.previewViewer = await createViewer(holder, template);
      await previewViewer.apply(defaultDesign(template.id));
      const rendered = previewViewer.capture({view:"default",purpose:"card",width:1000,height:750,format:"image/png"});
      const image = document.createElement("img");image.src=rendered;await image.decode();
      previewViewer.dispose();holder.replaceChildren(image);
    }, slug);
    await page.locator("img").screenshot({ path: "assets/models/" + (slug === "white-court" ? "white-court" : slug) + "-pair-preview.png" });
    console.log("Rendered matching pair preview: " + slug);
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((error) => { console.error(error); process.exitCode = 1; });
