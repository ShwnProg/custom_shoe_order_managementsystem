const test = require("node:test");
const assert = require("node:assert/strict");
const path = require("node:path");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);

test(
  "allowlisted public routing, GET forms, encoding, reloads and safe 404 recovery",
  { timeout: 120000 },
  async () => {
    const root = process.cwd();
    for (const nested of [false, true]) {
      const prefix = nested ? "/" + path.basename(root) : "";
      const server = await startPhpServer(nested ? path.dirname(root) : root, {
        basePath: prefix,
        env: { APP_BASE_URL: nested ? prefix : undefined },
      });
      let browser;
      try {
        browser = await chromium.launch({ channel: "msedge", headless: true });
        const context = await browser.newContext({ javaScriptEnabled: false });
        await context.route('**/*', r => r.request().url().startsWith(server.url) ? r.continue() : r.abort());
        const page = await context.newPage();
        const query = 'Studio & Navy / ?#= + "';
        await page.goto(
          server.url + "/index.php?page=shop&category=high-top&q=Studio",
        );
        const search = page.locator(".shop-search");
        await search.locator('[name="q"]').fill(query);
        await Promise.all([
          page.waitForURL((url) => url.searchParams.get("q") === query),
          search.locator('[name="q"]').press("Enter"),
        ]);
        let url = new URL(page.url());
        assert.equal(url.pathname, prefix + "/index.php");
        assert.deepEqual(url.searchParams.getAll("page"), ["shop"]);
        assert.equal(url.searchParams.get("category"), "high-top");
        assert.equal(url.searchParams.get("q"), query);
        await page.reload();
        assert.equal(await search.locator('[name="q"]').inputValue(), query);
        const categoryLink = await page
          .locator('[data-category-filter="low-top"]')
          .getAttribute("href");
        const categoryUrl = new URL(categoryLink, page.url());
        assert.equal(categoryUrl.searchParams.get("page"), "shop");
        assert.equal(categoryUrl.searchParams.get("q"), query);
        await Promise.all([
          page.waitForURL((url) => url.searchParams.get("page") === "product"),
          page
            .locator(".product-card__cart button:not([disabled])")
            .first()
            .press("Enter"),
        ]);
        url = new URL(page.url());
        assert.deepEqual(url.searchParams.getAll("page"), ["product"]);
        assert.equal(url.searchParams.get("slug"), "form-one-low");
        assert.equal(url.searchParams.get("quantity"), "1");

        // The normal JS filters must also retain the route and survive a reload.
        const live = await browser.newPage();
        await live.route('**/*', r => r.request().url().startsWith(server.url) ? r.continue() : r.abort());
        const errors = [];
        live.on("pageerror", (error) => errors.push(error.message));
        await live.goto(server.url + "/index.php?page=shop");
        const highTopName = await live.locator('.product-card[data-category="high-top"] .product-card__name').first().innerText();
        await live.locator('[name="q"]').fill(highTopName);
        await live.locator('[data-category-filter="high-top"]').click();
        url = new URL(live.url());
        assert.equal(url.searchParams.get("page"), "shop");
        assert.equal(url.searchParams.get("category"), "high-top");
        assert.equal(url.searchParams.get("q"), highTopName);
        await live.reload();
        assert.equal(
          await live.locator(".product-card:not([hidden])").count(),
          1,
        );
        assert.equal(await live.locator('[name="q"]').inputValue(), highTopName);
        assert.deepEqual(errors, []);

        for (const query of [
          "page=missing",
          "page=",
          "page[]=shop",
          "page=..%2Fconfig%2Fenv.php",
          "page=__proto__",
          "page=views%2Fstorefront%2Fshop.php",
        ]) {
          const response = await fetch(server.url + "/index.php?" + query);
          assert.equal(response.status, 404, query);
          const body = await response.text();
          assert.match(body, /Page not found/);
          assert(!body.includes(root));
          assert(!/Warning:|Fatal error:|Stack trace:|<\?php/.test(body));
        }
        const notFound = await live.goto(
          server.url + "/index.php?page=missing",
        );
        assert.equal(notFound.status(), 404);
        await live
          .getByRole("link", { name: "Browse the shop", exact: true })
          .click();
        assert.equal(new URL(live.url()).searchParams.get("page"), "shop");
        await live.locator(".product-grid").waitFor();
        for (const name of [
          "shop",
          "product",
          "templates",
          "customize",
          "saved-designs",
          "cart",
        ]) {
          const response = await fetch(server.url + "/" + name + ".php");
          assert.equal(response.status, 404, "Retired URL: " + name);
          await response.arrayBuffer();
        }
        const landing = await fetch(server.url + "/");
        assert.equal(landing.status, 200);
        assert.match(await landing.text(), /VELTRA: Custom Shoe Order Management System/);
      } finally {
        await browser?.close();
        await server.close();
      }
    }
  },
);
