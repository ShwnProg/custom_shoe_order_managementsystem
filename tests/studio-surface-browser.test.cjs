const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs/promises"),
  path = require("node:path"),
  http = require("node:http");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
test(
  "rendered material pixels, contrast, tone persistence, failed textures and rapid switching",
  { timeout: 240000 },
  async () => {
    const root = process.cwd(),
      server = http.createServer(async (req, res) => {
        try {
          const f = path.resolve(
            root,
            "." + new URL(req.url, "http://localhost").pathname,
          );
          if (!f.startsWith(root + path.sep)) throw Error();
          res.setHeader(
            "Content-Type",
            {
              ".js": "text/javascript",
              ".html": "text/html",
              ".css": "text/css",
              ".png": "image/png",
              ".glb": "model/gltf-binary",
              ".svg": "image/svg+xml",
            }[path.extname(f)] || "application/octet-stream",
          );
          res.end(await fs.readFile(f));
        } catch {
          res.writeHead(404).end();
        }
      });
    await new Promise((r) => server.listen(0, "127.0.0.1", r));
    let browser;
    try {
      browser = await chromium.launch({
        channel: "msedge",
        headless: true,
        args: ["--enable-unsafe-swiftshader"],
      });
      const base = "http://127.0.0.1:" + server.address().port,
        page = await browser.newPage({
          viewport: { width: 1366, height: 768 },
        }),
        shaderErrors = [];
      page.on("console", (m) => {
        if (
          m.type() === "error" &&
          /Shader|VALIDATE_STATUS|program not valid|GL_INVALID/.test(m.text())
        )
          shaderErrors.push(m.text());
      });
      await page.emulateMedia({ reducedMotion: "reduce" });
      await page.goto(base + "/customize.html");
      const ready = (p) =>
        p.waitForFunction(
          () =>
            !document.querySelector(".workspace-actions .studio-primary")
              .disabled,
        );
      await ready(page);
      const metrics = await page.evaluate(async () => {
        const { createViewer } = await import("/src/js/studio/viewer.js"),
          { template } = await import("/src/js/studio/data.js"),
          { defaultDesign, selectOption, selectPatternTone } =
            await import("/src/js/studio/state.js");
        document.querySelector("#studio-root").style.display = "none";
        const holder = document.createElement("div");
        holder.style.cssText = "width:900px;height:650px";
        document.body.append(holder);
        const v = await createViewer(holder, template);
        v.focusPart(1201);
        v.zoom(0.65);
        const canvas = holder.querySelector("canvas"),
          copy = document.createElement("canvas");
        copy.width = canvas.width;
        copy.height = canvas.height;
        const ctx = copy.getContext("2d");
        const pixels = () => {
          ctx.drawImage(canvas, 0, 0);
          return ctx.getImageData(0, 0, copy.width, copy.height).data;
        };
        const difference = (a, b) => {
          let sum = 0;
          for (let i = 0; i < a.length; i += 4)
            sum +=
              Math.abs(a[i] - b[i]) +
              Math.abs(a[i + 1] - b[i + 1]) +
              Math.abs(a[i + 2] - b[i + 2]);
          return sum / ((a.length / 4) * 3);
        };
        let c = defaultDesign();
        await v.apply(c);
        const original = pixels(),
          originalState = v.inspect()[0];
        c = selectOption(c, 1201, "finish", 1201202);
        await v.apply(c);
        const matte = pixels();
        c = selectOption(c, 1201, "finish", 1201203);
        await v.apply(c);
        const woven = pixels();
        c = selectOption(c, 1201, "finish", 1201204);
        await v.apply(c);
        const grain = pixels();
        c = selectOption(c, 1201, "finish", 1201201);
        await v.apply(c);
        const restored = pixels(),
          restoredState = v.inspect()[0],
          examples = [];
        for (const color of [102, 105, 101, 108])
          for (const pattern of [302, 303]) {
            let design = selectOption(
              defaultDesign(),
              1201,
              "color",
              1201000 + color,
            );
            design = selectOption(design, 1201, "finish", 1201203);
            await v.apply(design);
            const solid = pixels();
            design = selectOption(design, 1201, "pattern", 1201000 + pattern);
            await v.apply(design);
            const auto = pixels(),
              state = v.inspect()[0];
            design = selectPatternTone(
              design,
              1201,
              color === 102 || color === 105 ? "dark" : "light",
            );
            await v.apply(design);
            examples.push({
              color,
              pattern,
              contrast: difference(solid, auto),
              overrideDifference: difference(auto, pixels()),
              state,
            });
          }
        v.dispose();
        holder.remove();
        document.querySelector("#studio-root").style.display = "";
        return {
          matteDifference: difference(original, matte),
          weaveGrainDifference: difference(woven, grain),
          restoredDifference: difference(original, restored),
          originalState,
          restoredState,
          examples,
        };
      });
      console.log(
        "Rendered pixel differences",
        JSON.stringify({
          matte: metrics.matteDifference,
          weaveVsGrain: metrics.weaveGrainDifference,
          originalRestored: metrics.restoredDifference,
          patterns: metrics.examples.map((x) => ({
            color: x.color,
            pattern: x.pattern,
            difference: x.contrast,
          })),
        }),
      );
      assert(metrics.matteDifference > 0.05);
      assert(metrics.weaveGrainDifference > 0.7);
      assert(metrics.restoredDifference < 0.05);
      assert.equal(metrics.originalState.specularIntensity, 0);
      assert.equal(metrics.restoredState.specularIntensity, 0);
      for (const e of metrics.examples) {
        assert(e.contrast > 0.7);
        assert(e.overrideDifference > 0.7);
        assert.equal(
          e.state.appearance.resolvedTone,
          e.color === 102 || e.color === 105 ? "light" : "dark",
        );
        assert.equal(
          e.state.feet[0].appearance.resolvedTone,
          e.state.feet[1].appearance.resolvedTone,
        );
      }
      // UI: tone is a free, per-component selection which survives category changes and reload.
      await page.getByRole("tab", { name: "Color", exact: true }).click();
      await page.locator('[data-option-id="1201102"]').click();
      await ready(page);
      await page.getByRole("tab", { name: "Pattern", exact: true }).click();
      assert.equal(await page.locator("[data-tone]").count(), 0);
      await page.locator('[data-option-id="1201302"]').click();
      await ready(page);
      await page
        .getByRole("button", { name: "Pattern tone light", exact: true })
        .click();
      await ready(page);
      const priceBefore = await page
        .locator(".workspace-live-price")
        .innerText();
      await page.getByRole("tab", { name: "Material", exact: true }).click();
      await page.locator('[data-option-id="1201204"]').click();
      await ready(page);
      await page.getByRole("tab", { name: "Pattern", exact: true }).click();
      assert.equal(
        await page.locator('[data-tone="light"]').getAttribute("aria-pressed"),
        "true",
      );
      await page
        .getByRole("button", { name: "Pattern tone dark", exact: true })
        .click();
      await ready(page);
      await page
        .getByRole("button", { name: "Pattern tone auto", exact: true })
        .click();
      await ready(page);
      assert.equal(
        await page.locator(".workspace-live-price").innerText(),
        "₱1,900",
      );
      await page
        .getByRole("button", { name: "Save Design", exact: true })
        .click();
      await page
        .locator("dialog[open]")
        .getByRole("button", { name: "Save design", exact: true })
        .click();
      await page.waitForFunction(() => !document.querySelector("dialog[open]"));
      await page.reload();
      await ready(page);
      await page.getByRole("tab", { name: "Pattern", exact: true }).click();
      assert.equal(
        await page.locator('[data-tone="auto"]').getAttribute("aria-pressed"),
        "true",
      );
      assert.equal(
        await page
          .locator('[data-option-id="1201302"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      const dir = path.join(root, "artifacts/surface-review");
      await fs.mkdir(dir, { recursive: true });
      assert(
        await page
          .locator(".workspace-tray-footer")
          .evaluate(
            (el) => el.getBoundingClientRect().bottom <= innerHeight + 2,
          ),
        "desktop tone controls fit below the viewer",
      );
      await page.screenshot({
        path: path.join(dir, "tray-desktop.png"),
        fullPage: true,
      });
      await page.setViewportSize({ width: 390, height: 844 });
      assert(
        (await page.evaluate(() => document.documentElement.scrollWidth)) <=
          390,
      );
      await page.screenshot({
        path: path.join(dir, "tray-mobile.png"),
        fullPage: true,
      });
      // Fresh context ensures a genuinely failed asset cannot hide behind a populated viewer cache.
      const failure = await browser.newPage({
        viewport: { width: 1366, height: 768 },
      });
      await failure.route("**/surface-v2/grain-normal-tile.png", (r) =>
        r.abort(),
      );
      await failure.goto(base + "/customize.html");
      await ready(failure);
      await failure.getByRole("tab", { name: "Material", exact: true }).click();
      await failure.locator('[data-option-id="1201204"]').click();
      await failure
        .getByRole("button", { name: "Retry surface", exact: true })
        .waitFor();
      assert.equal(
        await failure.locator(".workspace-live-price").innerText(),
        "₱1,200",
      );
      assert.equal(
        await failure
          .locator('[data-option-id="1201201"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      assert.equal(
        await failure
          .getByRole("button", { name: "Finish Editing", exact: true })
          .isEnabled(),
        true,
      );
      await failure.unroute("**/surface-v2/grain-normal-tile.png");
      await failure
        .getByRole("button", { name: "Retry surface", exact: true })
        .click();
      await ready(failure);
      assert.equal(
        await failure
          .locator('[data-option-id="1201204"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      assert.equal(
        await failure.locator(".workspace-live-price").innerText(),
        "₱1,700",
      );
      await failure.close();
      const racing = await browser.newPage();
      await racing.route("**/surface-v2/grain-normal-tile.png", async (r) => {
        await new Promise((resolve) => setTimeout(resolve, 700));
        await r.continue();
      });
      await racing.goto(base + "/customize.html");
      await ready(racing);
      await racing.getByRole("tab", { name: "Material", exact: true }).click();
      await racing.locator('[data-option-id="1201204"]').click();
      await racing.locator('[data-option-id="1201202"]').click();
      await ready(racing);
      await racing.waitForTimeout(1000);
      assert.equal(
        await racing
          .locator('[data-option-id="1201202"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      assert.equal(
        await racing.locator(".workspace-live-price").innerText(),
        "₱1,200",
      );
      const stored = await racing.evaluate(
        () => JSON.parse(localStorage.soleform_custom_workspace_v1).config,
      );
      assert.equal(stored.selections[0].finishOptionId, 1201202);
      await racing.close();
      const old = await page.evaluate(async () => {
        const { defaultDesign } = await import("/src/js/studio/state.js");
        const config = defaultDesign();
        delete config.appearanceVersion;
        config.selections.forEach((s) => delete s.patternToneMode);
        const row = {
          id: "legacy-surface",
          customerId: "mock-customer-soleform-001",
          config,
          updatedAt: new Date().toISOString(),
        };
        localStorage.soleform_custom_designs_v1 = JSON.stringify([row]);
        return config;
      });
      await page.goto(base + "/customize.html?design=legacy-surface");
      await page
        .getByRole("button", { name: "Update design", exact: true })
        .waitFor();
      assert.match(
        await page.locator(".workspace-notice").innerText(),
        /surface rendering/,
      );
      assert.equal(
        await page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .isDisabled(),
        true,
      );
      await page
        .getByRole("button", { name: "Update design", exact: true })
        .click();
      await ready(page);
      assert.deepEqual(
        await page.evaluate(
          () => JSON.parse(localStorage.soleform_custom_designs_v1)[0].config,
        ),
        old,
      );
      assert.deepEqual(shaderErrors, []);
    } finally {
      await browser?.close();
      await new Promise((r) => server.close(r));
    }
  },
);
