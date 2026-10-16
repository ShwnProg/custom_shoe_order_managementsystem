const test = require("node:test");
const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const { execFileSync } = require("node:child_process");
const { startPhpServer, phpExecutable } = require("../tools/php-server.cjs");
const { chromium } = require(path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"));

test("VELTRA branding, supplied transparent logos and original persistence across PHP surfaces", { timeout: 180000 }, async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({ channel: "msedge", headless: true, args: ["--enable-unsafe-swiftshader"] });
    const page = await browser.newPage();
    await page.emulateMedia({ reducedMotion: "reduce" });
    const errors = [], missing = [];
    page.on("pageerror", e => errors.push(e.message));
    page.on("response", r => {
      if (r.url().startsWith(server.url) && r.status() >= 400 && !r.url().includes("page=unknown")) missing.push(r.url());
    });
    // External libraries are existing integrations, independent of local branding.
    await page.route(/https:\/\/(?!127\.0\.0\.1)/, r => r.abort());
    await fs.mkdir("artifacts/rebrand-review", { recursive: true });
    const screens = [
      ["home", "/index.php"], ["shop", "/index.php?page=shop"],
      ["product", "/index.php?page=product&slug=form-one-low"],
      ["templates", "/index.php?page=templates"],
      ["saved", "/index.php?page=saved-designs"], ["cart", "/index.php?page=cart"],
      ["login", "/views/auth/login.php"], ["register", "/views/auth/register.php"],
      ["forgot", "/views/auth/forgot-password.php"],
      ["404", "/index.php?page=unknown"],
    ];
    for (const width of [1440, 390, 320]) {
      await page.setViewportSize({ width, height: 900 });
      for (const [name, route] of screens) {
        await page.goto(server.url + route);
        if (["templates", "saved", "cart"].includes(name)) await page.locator("#studio-root h1").waitFor();
        assert.match(await page.title(), /VELTRA/);
        assert.doesNotMatch(await page.locator("body").innerText(), /soleform/i);
        const logo = page.locator(".site-logo, .landing-logo, .auth-logo").first();
        assert.equal((await logo.innerText()).trim(), "", "wordmark is part of the image");
        const dimensions = await logo.locator("img").evaluate(async img => {
          await img.decode();
          const box = img.getBoundingClientRect();
          return { width: box.width, ratio: box.width / box.height, natural: img.naturalWidth / img.naturalHeight, alt: img.alt };
        });
        assert(dimensions.width >= 130, `${name} logo must be readable at ${width}px`);
        assert(Math.abs(dimensions.ratio - dimensions.natural) < 0.02, `${name} logo proportions`);
        assert.equal(dimensions.alt, "VELTRA");
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), `${name}: horizontal overflow`);
        if (["home", "shop", "templates", "login"].includes(name))
          await page.screenshot({ path: `artifacts/rebrand-review/${name}-${width}.png`, fullPage: true });
      }
    }
    // Exercise the unchanged keys before entering the newly branded workspace.
    await page.goto(server.url + "/index.php?page=templates");
    const savedId = await page.evaluate(async () => {
      const S = await import("./src/js/studio/state.js"), R = await import("./src/js/studio/repository.js");
      const config = S.defaultDesign(); config.name = "Existing saved pair"; config.size = 38;
      const saved = await R.saveDesign({ config });
      await R.addDesignToCart(config, "");
      return saved.id;
    });
    await page.goto(server.url + "/index.php?page=customize&template=white-court&design=" + savedId);
    await page.waitForFunction(() => document.querySelector(".workspace-actions .studio-primary")?.disabled === false);
    assert.equal(await page.locator(".workspace-brand img").getAttribute("alt"), "VELTRA");
    assert.equal((await page.locator(".workspace-brand").innerText()).trim(), "");
    assert.match(await page.locator(".workspace-live-price").innerText(), /2,400/);
    assert(await page.evaluate(() => !!localStorage.getItem("soleform_custom_designs_v1") && !!localStorage.getItem("soleform_cart")));
    await page.screenshot({ path: "artifacts/rebrand-review/workspace-320.png", fullPage: true });
    // Render the actual shared authenticated layout with a fixture, without a login bypass or DB writes.
    const customerHtml = execFileSync(phpExecutable(), ["-r", `
      require 'config/paths.php'; require 'config/security.php';
      csrf_token();
      $currentUser=['firstname'=>'Alex','lastname'=>'Member','email'=>'alex@example.test'];
        $activePage='templates'; $title='Choose Your VELTRA';
      $content='<main><h1>Choose a Template</h1></main>';
      require 'views/layouts/customer.php';
    `], { encoding: "utf8" });
    for (const width of [1440, 390, 320]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(server.url + "/index.php?page=shop");
      await page.setContent(customerHtml.replace("<head>", `<head><base href="${server.url}/">`));
      const img = page.locator(".customer-logo img");
      await img.evaluate(i => i.decode());
      assert.match(await page.title(), /VELTRA/);
      assert.doesNotMatch(await page.locator("body").innerText(), /soleform/i);
      assert.equal((await page.locator(".customer-logo").innerText()).trim(), "");
      assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
      await page.screenshot({ path: `artifacts/rebrand-review/customer-${width}.png`, fullPage: true });
    }
    assert.deepEqual(missing, []);
    assert.deepEqual(errors, []);
  } finally { await browser?.close(); await server.close(); }
});
