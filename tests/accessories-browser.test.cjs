const test = require("node:test"),
  assert = require("node:assert/strict"),
  path = require("node:path"),
  fs = require("node:fs/promises");
const { startPhpServer } = require("../tools/php-server.cjs");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
test(
  "prepared branding and real lace charms: navigation, replacement, none, persistence, snapshots and mobile",
  { timeout: 240000 },
  async () => {
    const server = await startPhpServer();
    let browser;
    try {
      browser = await chromium.launch({
        channel: "msedge",
        headless: true,
        args: ["--enable-unsafe-swiftshader"],
      });
      const page = await browser.newPage({
          viewport: { width: 1366, height: 1000 },
        }),
        errors = [],
        missing = [];
      page.on("pageerror", (e) => errors.push(e.message));
      page.on("response", (r) => {
        if (r.url().startsWith(server.url) && r.status() >= 400)
          missing.push(r.url());
      });
      page.on("dialog", (d) => d.accept());
      await page.emulateMedia({ reducedMotion: "reduce" });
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
      const pick = async (id) => {
        await page.locator(`[data-accessory-id="${id}"]`).click();
        await ready();
      };
      const cost = async (value) =>
        assert.match(
          await page.locator(".workspace-live-price").innerText(),
          new RegExp(value),
        );
      await page.goto(
        server.url + "/index.php?page=customize&template=white-court",
      );
      await ready();
      assert.equal(await page.locator(".workspace-toolbar-logo img").count(), 1);
      assert.equal(
        await page.locator(".workspace-part-list button").count(),
        13,
      );
      await page
        .getByRole("button", { name: "Previous part", exact: true })
        .click();
      assert.equal(
        await page.locator(".workspace-part-title h1").innerText(),
        "Charms",
      );
      assert.equal(
        await page
          .locator('[data-accessory-id="3300"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      assert.equal(
        await page.getByRole("tab", { name: "Finish", exact: true }).count(),
        0,
      );
      await pick(3301);
      await cost("2,650");
      await page.getByRole("tab", { name: "Finish", exact: true }).click();
      await pick(3402);
      await cost("2,650");
      await page.getByRole("tab", { name: "Design", exact: true }).click();
      await pick(3302);
      await cost("2,600");
      await pick(3303);
      await cost("2,550");
      await pick(3300);
      await cost("2,400");
      assert.equal(
        await page.getByRole("tab", { name: "Finish", exact: true }).count(),
        0,
      );
      await pick(3302);
      await page.getByRole("tab", { name: "Finish", exact: true }).click();
      await pick(3401);
      await part(1301);
      await pick(3102);
      await page.getByRole("tab", { name: "Logo Color", exact: true }).click();
      await pick(3202);
      await fs.mkdir("artifacts/accessory-correction-review", {
        recursive: true,
      });
      await page.screenshot({
        path: "artifacts/accessory-correction-review/workspace-desktop.png",
        fullPage: true,
      });
      await page
        .getByRole("button", { name: "Save Draft", exact: true })
        .click();
      await page.locator("#workspace-name").fill("VELTRA branded pair");
      await page
        .locator("dialog[open]")
        .getByRole("button", { name: "Save design", exact: true })
        .click();
      await page.waitForFunction(() => !document.querySelector("dialog[open]"));
      await page.reload();
      await ready();
      const saved = await page.evaluate(
        () => JSON.parse(localStorage.soleform_custom_designs_v1)[0],
      );
      assert.deepEqual(
        saved.accessorySnapshot.selections.map((o) => o.optionId),
        [3102, 3202, 3302, 3401],
      );
      await page
        .getByRole("button", { name: "Review Design", exact: true })
        .click();
      await page.getByRole("button", { name: "Size 38", exact: true }).click();
      await page.locator("#review-quantity").selectOption("2");
      assert.match(
        await page.locator(".workspace-review-bill").innerText(),
        /5,200/,
      );
      await page.locator(".workspace-selection-summary summary").click();
      assert.match(
        await page.locator(".workspace-selection-summary").innerText(),
        /Full Logo/,
      );
      // Preserve coverage for older cart snapshots without using the retired custom checkout UI.
      await page.evaluate(async()=>{
        const repo=await import('/src/js/studio/repository.js');
        const state=await repo.loadWorkspace(new URL(location.href).searchParams.get('session'));
        await repo.addDesignToCart(state.config,document.querySelector('.workspace-review-image').src);
      });
      const before = await page.evaluate(() => localStorage.soleform_cart);
      const cart = JSON.parse(before)[0];
      assert.equal(cart.pricingSnapshot.lineCentavos, 520000);
      assert.equal(cart.configuration.accessories.charmDesignId, 3302);
      await page
        .getByRole("button", { name: "Back to Edit", exact: true })
        .click();
      await part(1302);
      await pick(3300);
      await cost("2,400");
      assert.equal(
        await page.evaluate(() => localStorage.soleform_cart),
        before,
      );
      for (const width of [390, 320]) {
        await page.setViewportSize({ width, height: 950 });
        await part(1301);
        await page.screenshot({
          path: `artifacts/accessory-correction-review/workspace-tongue-${width}.png`,
          fullPage: true,
        });
        await part(1302);
        await pick(3301);
        assert(
          await page.evaluate(
            () => document.documentElement.scrollWidth <= innerWidth,
          ),
        );
        await page.screenshot({
          path: `artifacts/accessory-correction-review/workspace-charms-${width}.png`,
          fullPage: true,
        });
        const images = await page
          .locator(".workspace-accessory-option img")
          .evaluateAll((ns) =>
            ns.every((i) => i.complete && i.naturalWidth > 0),
          );
        assert(images);
      }
      // Verify meshes and UV handedness on the public viewer API, independently of tray labels.
      const geometry = await page.evaluate(async () => {
        const { createViewer } = await import("./src/js/studio/viewer.js"),
          { template } = await import("./src/js/studio/data.js"),
          S = await import("./src/js/studio/state.js"),
          A = await import("./src/js/studio/accessory-data.js");
        const host = document.createElement("div");
        host.style.cssText = "width:900px;height:650px";
        document.body.append(host);
        const viewer = await createViewer(host, template);
        let config = S.defaultDesign();
        config = A.selectAccessory(config, "charm", 3301);
        await viewer.apply(config);
        const withCharm = viewer.inspectAccessories();
        config = A.selectAccessory(config, "charm", 3300);
        await viewer.apply(config);
        const none = viewer.inspectAccessories();
        const old = S.defaultDesign();
        delete old.accessories;
        await viewer.apply(old);
        const original = viewer.inspectAccessories();
        viewer.dispose();
        host.remove();
        return { withCharm, none, original };
      });
      assert.equal(geometry.withCharm.length, 2);
      assert.deepEqual(
        geometry.withCharm.map((f) => f.labelUV),
        [0, 1],
      );
      assert(
        geometry.withCharm.every((f) =>
          f.charmGeometry.includes("ExtrudeGeometry"),
        ),
      );
      assert(
        Math.abs(
          geometry.withCharm[0].charmPosition[0] +
            geometry.withCharm[1].charmPosition[0],
        ) < 1e-6,
      );
      assert(
        geometry.none.every(
          (f) => !f.children.some((n) => n.startsWith("veltra_charm_")),
        ),
      );
      assert(geometry.original.every((f) => f.meshes === 0));
      assert.deepEqual(missing, []);
      assert.deepEqual(errors, []);
    } finally {
      await browser?.close();
      await server.close();
    }
  },
);
