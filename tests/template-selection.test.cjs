const test = require("node:test"), assert = require("node:assert/strict"),
  path = require("node:path"), fs = require("node:fs/promises");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));
test("template feature fits desktop/mobile and defers 3D until the stable customization route", { timeout: 120000 }, async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true, args: ["--enable-unsafe-swiftshader"] });
    const page = await browser.newPage();
    const requests = [], errors = [];
    page.on("request", r => requests.push(r.url()));
    page.on("pageerror", e => errors.push(e.message));
    await fs.mkdir("artifacts/template-review", { recursive: true });
    for (const width of [1440, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(server.url + "/index.php?page=templates");
      await page.getByRole("heading", { name: "Your Pair. Your Style." }).waitFor();
      await page.locator(".template-selection img").evaluate(img => img.decode());
      assert.equal(await page.locator(".studio-card").count(), 1);
      assert.match(await page.locator(".studio-price").innerText(), /2,400 \/ pair/);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      const preview = await page.locator(".studio-card > a").boundingBox();
      const info = await page.locator(".studio-card-body").boundingBox();
      if (width > 700) assert(info.x >= preview.x + preview.width);
      else assert(info.y >= preview.y + preview.height);
      await page.screenshot({ path: `artifacts/template-review/templates-${width}.png`, fullPage: true });
    }
    assert(!requests.some(u => /three|\.glb|viewer\.js/.test(u)), "catalog should load no 3D dependencies");
    await page.getByRole("link", { name: "Customize Your Pair", exact: true }).click();
    assert.equal(new URL(page.url()).searchParams.get("template"), "white-court");
    await page.waitForFunction(() => document.querySelector(".workspace-actions .studio-primary")?.disabled === false);
    assert.match(await page.locator(".workspace-live-price").innerText(), /2,400/);
    assert.deepEqual(errors, []);
  } finally { await browser?.close(); await server.close(); }
});
