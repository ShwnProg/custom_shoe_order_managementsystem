const assert = require("node:assert/strict");
const fs = require("node:fs/promises");
const path = require("node:path");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
(async () => {
  const server = await startPhpServer();
  let browser;
  try {
    browser = await chromium.launch({
      channel: "msedge",
      headless: true,
      args: ["--enable-unsafe-swiftshader"],
    });
    const page = await browser.newPage({
      viewport: { width: 1440, height: 1000 },
    });
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    await page.goto(server.url + "/index.php?page=templates");
    await page.locator("#template-list .studio-card").first().waitFor();
    assert.equal(await page.locator("#template-list .studio-card").count(), 2);
    await page
      .getByRole("link", { name: "Customize", exact: false })
      .last()
      .click();
    await page.waitForFunction(() => {
      const button = document.querySelector(
        ".workspace-actions .studio-primary",
      );
      return button && !button.disabled;
    });
    assert.equal(new URL(page.url()).pathname, "/index.php");
    assert.equal(new URL(page.url()).searchParams.get("page"), "customize");
    assert.equal(await page.locator("#studio-viewer canvas").count(), 1);
    assert.deepEqual(errors, []);
    const out = path.join(process.env.TEMP, "soleform-dom-check/screenshots");
    await fs.mkdir(out, { recursive: true });
    await page.screenshot({
      path: path.join(out, "studio-first.png"),
      fullPage: true,
    });
    console.log("PHP template-to-customizer navigation passed.");
  } finally {
    await browser?.close();
    await server.close();
  }
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
