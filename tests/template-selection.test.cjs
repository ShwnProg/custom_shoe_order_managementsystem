const test = require("node:test"), assert = require("node:assert/strict"),
  path = require("node:path"), fs = require("node:fs/promises");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));
test("template collection fits desktop/tablet/mobile and preserves the renamed model's route and price", { timeout: 120000 }, async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true, args: ["--enable-unsafe-swiftshader"] });
    const page = await browser.newPage();
    const requests = [], errors = [];
    page.on("request", r => requests.push(r.url()));
    page.on("pageerror", e => errors.push(e.message));
    await fs.mkdir("artifacts/template-review", { recursive: true });
    for (const width of [1440, 1366, 1024, 820, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(server.url + "/index.php?page=templates");
      await page.getByRole("heading", { name: "Choose Your VELTRA" }).waitFor();
      await page.locator(".template-selection img").evaluateAll(images => Promise.all(images.map(img => img.decode())));
      assert.equal(await page.locator(".studio-card").count(), 2);
      assert.deepEqual(await page.locator(".studio-card h2").allTextContents(), ["Low-Top Sneaker", "High-Top Sneaker"]);
      assert.equal(await page.locator(".template-price-note").count(), 1);
      assert(!(await page.locator(".studio-intro").innerText()).includes("Three silhouettes"));
      assert.match(await page.locator(".studio-price").first().innerText(), /2,400 \/ pair/);
      assert.equal(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
      const preview = await page.locator(".studio-card > a").first().boundingBox();
      const info = await page.locator(".studio-card-body").first().boundingBox();
      assert(info.y >= preview.y + preview.height);
      assert(Math.abs(preview.width / preview.height - 4 / 3) < 0.01);
      const columns = await page.locator(".template-selection").evaluate(n => getComputedStyle(n).gridTemplateColumns.split(" ").length);
      assert.equal(columns, width > 1024 ? 3 : width > 600 ? 2 : 1);
      const heading = await page.locator(".studio-intro").boundingBox();
      const header = await page.locator(".site-header").boundingBox();
      assert(heading.y > header.y + header.height + 24);
      await page.screenshot({ path: `artifacts/template-review/templates-${width}.png`, fullPage: true });
      // Layout-only fixtures, never catalog records or captured product evidence.
      await page.locator(".template-selection").evaluate(grid => {
        const card = grid.firstElementChild;
        for (const text of ["A longer description to verify that flexible card spacing keeps the starting prices and customization buttons aligned across a complete collection row."]) {
          const fixture = card.cloneNode(true);
          fixture.dataset.layoutFixture = "true";
          fixture.querySelector(".template-description").textContent = text;
          grid.append(fixture);
        }
      });
      if (width > 1024) {
        for (const selector of ["h2", ".studio-price", ".studio-primary"] ) {
          const positions = await page.locator(".template-selection " + selector).evaluateAll(nodes => nodes.map(n => n.getBoundingClientRect().y));
          assert(positions.every(y => Math.abs(y - positions[0]) < 1), "aligned " + selector);
        }
      }
      await page.locator("[data-layout-fixture]").evaluateAll(nodes => nodes.forEach(n => n.remove()));
    }
    assert(!requests.some(u => /three|\.glb|viewer\.js/.test(u)), "catalog should load no 3D dependencies");
    await page.getByRole("link", { name: "Customize", exact: true }).first().click();
    assert.equal(new URL(page.url()).searchParams.get("template"), "white-court");
    await page.waitForFunction(() => document.querySelector(".workspace-actions .studio-primary")?.disabled === false);
    assert.match(await page.locator(".workspace-live-price").innerText(), /2,400/);
    assert.match(await page.locator(".workspace-meta > span").innerText(), /^Low-Top Sneaker/);
    assert.equal(await page.locator(".workspace-entry-indicator").innerText(), "New design");
    assert.equal(new URL(page.url()).searchParams.get("mode"), "new");
    assert.deepEqual(errors, []);
  } finally { await browser?.close(); await server.close(); }
});
