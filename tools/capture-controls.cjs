// Capture real PHP controls at matching viewport/scroll positions, with measured landmarks.
const fs = require("node:fs/promises"),
  path = require("node:path");
const { startPhpServer } = require("./php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
async function captureControls(phase = "after") {
  const server = await startPhpServer();
  let browser;
  const metrics = [];
  try {
    browser = await chromium.launch({
      channel: "msedge",
      headless: true,
      args: ["--enable-unsafe-swiftshader"],
    });
    const page = await browser.newPage();
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.route("https://**/*", (r) => r.abort());
    const ready = () =>
      page.waitForFunction(
        () =>
          document.querySelector(".workspace-actions .studio-primary")
            ?.disabled === false,
      );
    const part = async (id) => {
      await page.locator(".workspace-part-picker summary").click();
      await page.locator(`[data-part-id="${id}"]`).click();
    };
    const folder = `artifacts/compact-controls/${phase}`;
    await fs.mkdir(folder, { recursive: true });
    for (const [width, height] of [
      [1440, 1000],
      [390, 950],
      [320, 950],
    ]) {
      await page.setViewportSize({ width, height });
      await page.goto(
        server.url + "/index.php?page=customize&template=white-court",
      );
      await ready();
      for (const [name, id, tab, selection] of [
        ["color", 1201, "Color"],
        ["tongue", 1301, "Logo"],
        ["charms", 1302, "Design", 3301],
        ["logo-color", 1301, "Logo Color"],
        ["charm-finish", 1302, "Finish"],
      ]) {
        await part(id);
        await page.getByRole("tab", { name: tab, exact: true }).click();
        if (selection) {
          await page.locator(`[data-accessory-id="${selection}"]`).click();
          await ready();
        }
        await page.evaluate(() => scrollTo(0, 0));
        await page.screenshot({
          path: `${folder}/${name}-${width}.png`,
          fullPage: true,
        });
        let focus;
        if (phase === "after") {
          await page
            .locator(".workspace-option-group .workspace-option")
            .first()
            .focus();
          await page.keyboard.press(name === "color" ? "End" : "Tab");
          await ready();
          focus = await page.evaluate(() => {
            const node = document.activeElement,
              style = getComputedStyle(node);
            const rect = node.getBoundingClientRect();
            const outset =
              parseFloat(style.outlineWidth) + parseFloat(style.outlineOffset);
            let clipped = false;
            for (let p = node.parentElement; p; p = p.parentElement) {
              const css = getComputedStyle(p),
                box = p.getBoundingClientRect();
              if (["auto", "scroll", "hidden", "clip"].includes(css.overflowX))
                clipped ||=
                  rect.left - outset < box.left - 1 ||
                  rect.right + outset > box.right + 1;
              if (["auto", "scroll", "hidden", "clip"].includes(css.overflowY))
                clipped ||=
                  rect.top - outset < box.top - 1 ||
                  rect.bottom + outset > box.bottom + 1;
            }
            return {
              visible: node.matches(":focus-visible"),
              outline: parseFloat(style.outlineWidth),
              clipped,
            };
          });
          if (width === 320 && ["color", "charms"].includes(name))
            await page.screenshot({
              path: `${folder}/focus-${name}-${width}.png`,
              fullPage: true,
            });
          if (name === "color") {
            await page.keyboard.press("Home");
            await ready();
          }
          await page.evaluate(() => scrollTo(0, 0));
        }
        const extra = await page.evaluate(() => {
          const group = document.querySelector(".workspace-option-group");
          const buttons = [...group.querySelectorAll(".workspace-option")];
          const previews = [
            ...group.querySelectorAll(".workspace-accessory-preview"),
          ];
          const labels = [
            ...group.querySelectorAll(".workspace-accessory-name"),
          ];
          return {
            targets: buttons.map((b) => ({
              width: b.getBoundingClientRect().width,
              height: b.getBoundingClientRect().height,
            })),
            previews: previews.map((b) => ({
              width: b.getBoundingClientRect().width,
              height: b.getBoundingClientRect().height,
            })),
            textFits: labels.every((b) => b.scrollWidth <= b.clientWidth),
            perTilePrices: group.querySelectorAll("small").length,
            images: group.querySelectorAll("img").length,
            swatches: group.querySelectorAll(".workspace-color-check").length,
            summaryText: group.querySelector(".workspace-selected-name")
              .textContent,
            optionScroll: getComputedStyle(
              group.querySelector(".workspace-option-list"),
            ).overflowX,
          };
        });
        metrics.push({
          focus,
          ...extra,
          ...(await page.evaluate(
            ({ name, width }) => {
              const rect = (s) => {
                const r = document.querySelector(s).getBoundingClientRect();
                return { x: r.x, y: r.y, width: r.width, height: r.height };
              };
              return {
                name,
                width,
                scroll: scrollY,
                overflow: document.documentElement.scrollWidth > innerWidth,
                tray: rect(".workspace-tray"),
                stage: rect(".workspace-stage"),
                heading: rect(".workspace-part-nav"),
                tabs: rect(".workspace-tabs"),
                options: rect(".workspace-option-list"),
                summary: rect(".workspace-selected-name"),
                footer: rect(".workspace-tray-footer"),
              };
            },
            { name, width },
          )),
        });
      }
    }
    await fs.writeFile(
      `${folder}/metrics.json`,
      JSON.stringify(metrics, null, 2),
    );
    console.log(
      phase,
      metrics.map((m) => ({
        name: m.name,
        width: m.width,
        tray: m.tray.height,
        summaryY: m.summary.y,
        footerY: m.footer.y,
        stageHeight: m.stage.height,
      })),
    );
    if (errors.length) throw Error(errors.join("\n"));
    return metrics;
  } finally {
    await browser?.close();
    await server.close();
  }
}
module.exports = { captureControls };
if (require.main === module)
  captureControls(process.argv[2] || "after").catch((e) => {
    console.error(e);
    process.exitCode = 1;
  });
