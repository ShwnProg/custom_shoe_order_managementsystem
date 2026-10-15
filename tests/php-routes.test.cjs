const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);

test(
  "PHP application routes, navigation, saved designs and cart need no retired HTML pages",
  { timeout: 120000 },
  async () => {
    const server = await startPhpServer();
    let browser;
    try {
      browser = await chromium.launch({
        channel: "msedge",
        headless: true,
        args: ["--enable-unsafe-swiftshader"],
      });
      const page = await browser.newPage();
      const missing = [],
        errors = [];
      page.on("response", (response) => {
        if (response.url().startsWith(server.url) && response.status() >= 400)
          missing.push(response.url());
      });
      page.on("pageerror", (error) => errors.push(error.message));
      for (const name of [
        "shop",
        "product",
        "templates",
        "customize",
        "saved-designs",
        "cart",
      ]) {
        const response = await page.goto(
          server.url +
            "/index.php?page=" +
            name +
            (name === "product" ? "&slug=form-one-low" : ""),
          { waitUntil: "networkidle" },
        );
        assert.equal(response.status(), 200);
        assert.match(response.headers()["content-type"], /text\/html/);
        if (name === "customize")
          await page.waitForFunction(() => {
            const button = document.querySelector(
              ".workspace-actions .studio-primary",
            );
            return button && !button.disabled;
          });
        const destinations = await page
          .locator("a[href], form[action]")
          .evaluateAll((nodes) =>
            nodes.map((node) => node.href || node.action),
          );
        for (const destination of destinations) {
          const url = new URL(destination);
          if (url.origin !== server.url) continue;
          // Existing future own-pair upload workflow has no implemented handler.
          if (url.pathname === "/custom-request") continue;
          assert.match(
            url.pathname,
            /\.php$/,
            "application destination: " + url.pathname,
          );
          await fs.access(path.join(process.cwd(), url.pathname));
        }
      }

      // Exercise restored saved designs through the replacement page's real links.
      await page.evaluate(async () => {
        const { defaultDesign } = await import("/src/js/studio/state.js");
        const repo = await import("/src/js/studio/repository.js");
        const config = defaultDesign();
        config.name = "PHP route pair";
        config.size = 38;
        await repo.saveDesign({ config });
        await repo.addDesignToCart(config, null);
      });
      await page.goto(server.url + "/index.php?page=saved-designs");
      await page
        .getByRole("heading", { name: "PHP route pair", exact: true })
        .waitFor();
      await page.getByRole("link", { name: /Continue Design/ }).click();
      assert.equal(new URL(page.url()).pathname, "/index.php");
      assert.equal(new URL(page.url()).searchParams.get("page"), "customize");
      await page.waitForFunction(() => {
        const button = document.querySelector(
          ".workspace-actions .studio-primary",
        );
        return button && !button.disabled;
      });
      assert.equal(await page.locator("#studio-viewer canvas").count(), 1);
      await page.goto(server.url + "/index.php?page=cart");
      await page
        .getByRole("heading", { name: "PHP route pair", exact: true })
        .waitFor();
      assert.match(
        await page.locator(".studio-cart-total").innerText(),
        /1,200/,
      );
      const snapshot = await page.evaluate(
        () => JSON.parse(localStorage.soleform_cart)[0],
      );
      assert.equal(snapshot.quantity, 1);
      assert.equal(snapshot.pricingSnapshot.unitCentavos, 120000);

      const review = await page.goto(
        server.url + "/artifacts/surface-review/index.php",
        { waitUntil: "networkidle" },
      );
      assert.equal(review.status(), 200);
      assert.deepEqual(missing, []);
      assert.deepEqual(errors, []);

      // Retired HTML fixtures and PHP wrappers must stay absent.
      for (const name of [
        "shop",
        "product",
        "templates",
        "customize",
        "saved-designs",
        "cart",
      ]) {
        await assert.rejects(
          fs.access(path.join(process.cwd(), name + ".html")),
          { code: "ENOENT" },
        );
        await assert.rejects(
          fs.access(path.join(process.cwd(), name + ".php")),
          { code: "ENOENT" },
        );
      }
      for (const route of [
        "/index.php",
        "/views/auth/login.php",
        "/views/auth/register.php",
        "/views/auth/forgot-password.php",
      ]) {
        const response = await fetch(server.url + route);
        assert.equal(response.status, 200);
        await response.arrayBuffer();
      }
    } finally {
      await browser?.close();
      await server.close();
    }
  },
);
