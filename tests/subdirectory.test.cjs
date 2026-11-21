const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);

test(
  "subdirectory hosting preserves public shopping, customization and guarded PHP routes",
  { timeout: 180000 },
  async () => {
    const root = process.cwd();
    const prefix = "/" + path.basename(root);
    for (const configured of [false, true]) {
      const server = await startPhpServer(path.dirname(root), {
        basePath: prefix,
        env: { APP_BASE_URL: configured ? prefix : undefined },
      });
      let browser;
      try {
        browser = await chromium.launch({
          channel: "msedge",
          headless: true,
          args: ["--enable-unsafe-swiftshader"],
        });
        const page = await browser.newPage({
          viewport: configured
            ? { width: 390, height: 844 }
            : { width: 1366, height: 768 },
        });
        await page.emulateMedia({ reducedMotion: "reduce" });
        const missing = [],
          errors = [],
          requested = new Set();
        page.on("response", (response) => {
          if (response.url().startsWith(server.url + "/")) {
            requested.add(new URL(response.url()).pathname);
            if (response.status() >= 400) missing.push(response.url());
          }
        });
        page.on("pageerror", (error) => errors.push(error.message));
        await page.goto(server.url + "/index.php", {
          waitUntil: "networkidle",
        });
        const login = await page
          .getByRole("link", { name: "Login", exact: true })
          .first()
          .getAttribute("href");
        assert.equal(login, prefix + "/views/auth/login.php");
        await page.goto(server.url + "/index.php?page=shop", {
          waitUntil: "networkidle",
        });
        assert.equal(
          await page.locator('link[href="src/css/storefront.css?v=8"]').count(),
          1,
        );
        await page.locator(".product-card__media").first().click();
        assert.equal(new URL(page.url()).pathname, prefix + "/index.php");
        assert.equal(new URL(page.url()).searchParams.get("page"), "product");
        await page.locator("#sizes button:not([disabled])").first().click();
        await page.locator("#add-cart").click();
        assert.equal(
          await page.evaluate(
            () => JSON.parse(localStorage.soleform_cart)[0].variantId,
          ),
          10036,
        );
        await page.goto(server.url + "/index.php?page=templates", {
          waitUntil: "networkidle",
        });
        await page.locator('#template-list [data-template-id="101"]').waitFor();
        await page
          .locator('[data-template-id="101"]')
          .getByRole("link", { name: "Customize", exact: true })
          .click();
        const ready = () =>
          page.waitForFunction(() => {
            const button = document.querySelector(
              ".workspace-actions .studio-primary",
            );
            return button && !button.disabled;
          });
        await ready();
        assert.equal(new URL(page.url()).pathname, prefix + "/index.php");
        assert.equal(new URL(page.url()).searchParams.get("page"), "customize");
        assert.equal(await page.locator("#studio-viewer canvas").count(), 1);
        await page.locator('[data-option-id="1201104"]').click();
        await ready();
        await page.getByRole("tab", { name: "Material", exact: true }).click();
        await page.locator('[data-option-id="1201203"]').click();
        await ready();
        await page.getByRole("tab", { name: "Pattern", exact: true }).click();
        await page.locator('[data-option-id="1201302"]').click();
        await ready();
        if (configured) {
          await page.getByRole("button", { name: "More", exact: true }).click();
          await page.getByRole("menuitem", { name: "Save Design", exact: true }).click();
        } else {
          await page.getByRole("button", { name: "Save Design", exact: true }).click();
        }
        await page.locator("#workspace-name").fill("Subdirectory pair");
        await page
          .locator("dialog[open]")
          .getByRole("button", { name: "Save design", exact: true })
          .click();
        await page.waitForFunction(
          () => !document.querySelector("dialog[open]"),
        );
        await page.goto(server.url + "/index.php?page=saved-designs");
        await page.getByRole("link", { name: /Continue Design/ }).click();
        await ready();
        await page.getByRole("tab", { name: "Material", exact: true }).click();
        assert.equal(
          await page
            .locator('[data-option-id="1201203"]')
            .getAttribute("aria-pressed"),
          "true",
        );
        await page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .click();
        await page
          .getByRole("button", { name: "Size 38", exact: true })
          .click();
        await page
          .getByRole("button", { name: "Add to Cart", exact: true })
          .click();
        await page
          .getByRole("link", { name: "View Cart", exact: true })
          .click();
        assert.equal(new URL(page.url()).pathname, prefix + "/index.php");
        assert.equal(new URL(page.url()).searchParams.get("page"), "cart");
        await page
          .getByRole("heading", { name: "Subdirectory pair", exact: true })
          .waitFor();
        const snapshot = await page.evaluate(() =>
          JSON.parse(localStorage.soleform_cart).find(
            (row) => row.type === "custom_design",
          ),
        );
        assert.equal(snapshot.pricingSnapshot.unitCentavos, 295000);
        assert.equal(snapshot.quantity, 1);
        assert(snapshot.image.startsWith("data:image/"));
        assert(
          !(await page.evaluate(
            () => document.documentElement.scrollWidth > innerWidth,
          )),
        );
        assert.deepEqual(missing, []);
        assert.deepEqual(errors, []);

        // Validate exact filename casing even on Windows' case-insensitive filesystem.
        for (const urlPath of requested) {
          const relative = decodeURIComponent(urlPath.slice(prefix.length + 1));
          let current = root;
          for (const segment of relative.split("/")) {
            assert(
              (await fs.readdir(current)).includes(segment),
              "Path casing: " + relative,
            );
            current = path.join(current, segment);
          }
        }
        for (const name of [
          "index",
          "shop",
          "product",
          "templates",
          "customize",
          "saved-designs",
          "cart",
        ]) {
          const response = await fetch(
            server.url + "/views/storefront/" + name + ".php",
          );
          assert.equal(response.status, 404);
          await response.arrayBuffer();
        }
        for (const route of [
          "collection",
          "product",
          "templates",
          "customize",
          "saved",
          "cart",
          "orders",
          "profile",
          "all-templates",
        ]) {
          let response = await fetch(
            server.url + "/views/customer/" + route + ".php",
            { redirect: "manual" },
          );
          assert.equal(response.status, 302);
          const destination = response.headers.get("location");
          assert(destination.startsWith(prefix + "/views/"));
          response = await fetch(new URL(destination, server.url));
          assert(response.url.endsWith(prefix + "/views/auth/login.php"));
          assert.equal(response.status, 200);
          await response.arrayBuffer();
        }
      } finally {
        await browser?.close();
        await server.close();
      }
    }
  },
);
