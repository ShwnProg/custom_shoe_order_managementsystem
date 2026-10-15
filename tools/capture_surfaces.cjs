const fs = require("node:fs/promises"),
  path = require("node:path"),
  { startPhpServer } = require("./php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
(async () => {
  const phase = process.argv[2] || "after",
    root = process.cwd(),
    out =
      process.env.SOLEFORM_CAPTURE_OUTPUT ||
      path.join(root, "artifacts/surface-review");
  await fs.mkdir(out, { recursive: true });
  const server = await startPhpServer(root);
  let browser;
  try {
    browser = await chromium.launch({
      channel: "msedge",
      headless: true,
      args: ["--enable-unsafe-swiftshader"],
    });
    const page = await browser.newPage({
      viewport: { width: 1100, height: 760 },
    });
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(server.url + "/index.php?page=customize");
    await page.evaluate(async () => {
      document.querySelector("#studio-root").style.display = "none";
      const holder = document.createElement("div");
      holder.id = "surface-capture";
      holder.style.cssText = "position:fixed;inset:0;width:1100px;height:760px";
      document.body.append(holder);
      const { createViewer } = await import("/src/js/studio/viewer.js"),
        { template } = await import("/src/js/studio/data.js");
      window.surfaceViewer = await createViewer(holder, template);
    });
    const cases = [
      ["original", 201, 101, 301, "auto"],
      ["matte", 202, 101, 301, "auto"],
      ["weave", 203, 101, 301, "auto"],
      ["grain", 204, 101, 301, "auto"],
      ["black-pinstripe", 203, 102, 302, "auto"],
      ["navy-microcheck", 204, 105, 303, "auto"],
      ["white-pinstripe", 203, 101, 302, "dark"],
      ["cream-microcheck", 204, 108, 303, "dark"],
    ];
    for (const [name, finish, color, pattern, tone] of cases) {
      await page.evaluate(
        async ({ finish, color, pattern, tone }) => {
          const { defaultDesign, selectOption } =
            await import("/src/js/studio/state.js");
          let c = defaultDesign();
          for (const [kind, id] of [
            ["color", color],
            ["finish", finish],
            ["pattern", pattern],
          ])
            c = selectOption(c, 1201, kind, 1201000 + id);
          c.selections[0].patternToneMode = tone;
          await surfaceViewer.apply(c);
          surfaceViewer.focusPart(1201);
          surfaceViewer.zoom(0.64);
        },
        { finish, color, pattern, tone },
      );
      await page.waitForTimeout(100);
      await page
        .locator("#surface-capture canvas")
        .screenshot({ path: path.join(out, phase + "-" + name + ".png") });
    }
    if (phase === "after") {
      for (const [name, finish, pattern] of [
        ["pair-weave", 203, 301],
        ["pair-grain", 204, 301],
        ["pair-navy-light-check", 203, 303],
      ]) {
        await page.evaluate(
          async ({ finish, pattern }) => {
            const { defaultDesign, selectOption } =
              await import("/src/js/studio/state.js");
            let c = defaultDesign();
            c = selectOption(c, 1203, "finish", 1203000 + finish);
            if (pattern !== 301) c = selectOption(c, 1203, "color", 1203105);
            c = selectOption(c, 1203, "pattern", 1203000 + pattern);
            await surfaceViewer.apply(c);
            surfaceViewer.focusPart(1203);
          },
          { finish, pattern },
        );
        await page.waitForTimeout(100);
        await page
          .locator("#surface-capture canvas")
          .screenshot({ path: path.join(out, "after-" + name + ".png") });
      }
    }
    await page.evaluate(() => surfaceViewer.dispose());
    console.log(out);
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((e) => {
  console.error(e);
  process.exitCode = 1;
});
