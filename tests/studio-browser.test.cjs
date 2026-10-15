const test = require("node:test"),
  assert = require("node:assert/strict"),
  fs = require("node:fs/promises"),
  path = require("node:path"),
  http = require("node:http");
const { chromium } = require(
  path.join(process.env.TEMP, "soleform-dom-check/node_modules/playwright"),
);
test(
  "focused 11-part workspace: real surfaces, migration, saved designs, review, snapshots and responsive layouts",
  { timeout: 240000 },
  async () => {
    const root = process.cwd(),
      server = http.createServer(async (req, res) => {
        try {
          const file = path.resolve(
            root,
            "." +
              decodeURIComponent(new URL(req.url, "http://localhost").pathname),
          );
          if (!file.startsWith(root + path.sep)) throw Error();
          res.setHeader(
            "Content-Type",
            {
              ".js": "text/javascript",
              ".css": "text/css",
              ".html": "text/html",
              ".glb": "model/gltf-binary",
              ".png": "image/png",
              ".svg": "image/svg+xml",
              ".json": "application/json",
            }[path.extname(file)] || "application/octet-stream",
          );
          res.end(await fs.readFile(file));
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
      const page = await browser.newPage({
          viewport: { width: 1366, height: 768 },
        }),
        base = "http://127.0.0.1:" + server.address().port,
        errors = [];
      page.on("pageerror", (e) => errors.push(e.message));
      page.on("dialog", (d) => d.accept());
      const ready = () =>
        page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .waitFor()
          .then(() =>
            page.waitForFunction(
              () =>
                !document.querySelector(".workspace-actions .studio-primary")
                  ?.disabled,
            ),
          );
      await page.goto(base + "/customize.html?template=white-court");
      await ready();
      const dir = path.join(process.env.TEMP, "soleform-dom-check/screenshots");
      await fs.mkdir(dir, { recursive: true });
      await page.screenshot({
        path: path.join(dir, "workspace-desktop.png"),
        fullPage: true,
      });
      assert.equal(await page.locator("#studio-viewer canvas").count(), 1);
      assert.equal(await page.locator(".workspace-option-group").count(), 1);
      assert.equal(
        await page.locator(".workspace-part-title h1").innerText(),
        "Outer side panel",
      );
      await page.locator('[data-option-id="1201101"]').focus();
      await page.keyboard.press("ArrowRight");
      await ready();
      assert.equal(
        await page.locator(".workspace-selected-name").innerText(),
        "Ivory",
      );
      await page.keyboard.press("Home");
      await ready();
      assert.equal(
        await page.locator(".workspace-selected-name").innerText(),
        "Cloud White",
      );
      await page.getByRole("tab", { name: "Color", exact: true }).focus();
      await page.keyboard.press("ArrowRight");
      assert.equal(
        await page
          .getByRole("tab", { name: "Material", exact: true })
          .getAttribute("aria-selected"),
        "true",
      );
      assert.equal(await page.locator(".workspace-option-group").count(), 1);
      await page.keyboard.press("Home");
      assert.equal(
        await page
          .getByRole("tab", { name: "Color", exact: true })
          .getAttribute("aria-selected"),
        "true",
      );
      await page.locator('[data-option-id="1201104"]').click();
      await ready();
      await page
        .getByRole("button", { name: "Next part", exact: true })
        .click();
      assert.equal(
        await page.locator(".workspace-part-title h1").innerText(),
        "Inner side panel",
      );
      await page
        .getByRole("button", { name: "Previous part", exact: true })
        .click();
      assert.equal(
        await page
          .locator('[data-option-id="1201104"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      await page.getByRole("tab", { name: "Material", exact: true }).click();
      await page.locator('[data-option-id="1201203"]').click();
      await ready();
      await page.getByRole("tab", { name: "Pattern", exact: true }).click();
      await page.locator('[data-option-id="1201302"]').click();
      await ready();
      assert.match(
        await page.locator(".workspace-live-price").innerText(),
        /1,750/,
      );
      await page.getByRole("tab", { name: "Color", exact: true }).click();
      assert.equal(
        await page.locator(".workspace-color .workspace-option").count(),
        25,
      );
      assert.equal(await page.locator(".workspace-option-group").count(), 1);
      const logoAlpha = await page
        .locator(".workspace-brand img")
        .evaluate(async (img) => {
          await img.decode();
          const c = document.createElement("canvas");
          c.width = 100;
          c.height = 55;
          const ctx = c.getContext("2d");
          ctx.drawImage(img, 0, 0, 100, 55);
          const d = ctx.getImageData(0, 0, 100, 55).data;
          return {
            corner: d[3],
            ink: [...d].filter((v, i) => i % 4 === 3 && v > 200).length,
          };
        });
      assert.equal(logoAlpha.corner, 0);
      assert(logoAlpha.ink > 500);
      // A separately instantiated public viewer verifies material independence, texture loading and no camera reset on color changes.
      const actual = await page.evaluate(async () => {
        const { createViewer } = await import("/src/js/studio/viewer.js"),
          { template } = await import("/src/js/studio/data.js"),
          { defaultDesign, selectOption } =
            await import("/src/js/studio/state.js");
        const holder = document.createElement("div");
        holder.style.cssText = "width:400px;height:300px";
        document.body.append(holder);
        const v = await createViewer(holder, template);
        let c = defaultDesign();
        await v.apply(c);
        const initialFrame = v.viewState().projectedBounds,
          defaultPairPreview = v.capture();
        const before = v.inspect(),
          pos = v.viewState().position;
        c = selectOption(c, 1201, "color", 1201102);
        c = selectOption(c, 1201, "finish", 1201203);
        c = selectOption(c, 1201, "pattern", 1201302);
        await v.apply(c);
        const after = v.inspect(),
          end = v.viewState().position;
        const surfaces = [];
        for (const f of [201, 202, 203, 204])
          for (const p of [301, 302, 303]) {
            let appearance = defaultDesign();
            appearance = selectOption(appearance, 1201, "finish", 1201000 + f);
            appearance = selectOption(appearance, 1201, "pattern", 1201000 + p);
            await v.apply(appearance);
            surfaces.push({
              finish: f,
              pattern: p,
              material: v.inspect()[0],
              image: v.capture(),
            });
          }
        const componentChecks = [];
        for (const component of template.components) {
          let changed = selectOption(
            defaultDesign(),
            component.id,
            "color",
            component.id * 1000 + 104,
          );
          changed = selectOption(
            changed,
            component.id,
            "finish",
            component.id * 1000 + 202,
          );
          await v.apply(changed);
          const state = v.inspect();
          componentChecks.push({ id: component.id, parts: state });
        }
        const transitionFrames = [];
        v.preset("bottom");
        for (let i = 0; i < 60; i++) {
          await new Promise(requestAnimationFrame);
          transitionFrames.push(v.viewState().projectedBounds);
        }
        v.reset();
        for (let i = 0; i < 60; i++) await new Promise(requestAnimationFrame);
        v.zoom(0.0001);
        const min = v.viewState();
        v.zoom(10000);
        const max = v.viewState();
        v.dispose();
        holder.remove();
        return {
          before,
          after,
          pos,
          end,
          min,
          max,
          surfaces,
          initialFrame,
          componentChecks,
          transitionFrames,
          defaultPairPreview,
        };
      });
      await fs.writeFile(
        path.join(dir, "pair-default.jpg"),
        Buffer.from(actual.defaultPairPreview.split(",")[1], "base64"),
      );
      assert.equal(actual.before.length, 11);
      for (const part of actual.before) {
        assert.equal(part.feet.length, 2);
        assert.equal(part.feet[0].foot, "right");
        assert.equal(part.feet[1].foot, "left");
        assert.equal(part.feet[0].materialUUID, part.feet[1].materialUUID);
        assert(part.feet.every((f) => f.worldDeterminant > 0));
      }
      for (const part of actual.after) {
        assert.equal(typeof part.feet[0].color, "string");
        assert.equal(part.feet[0].color, part.feet[1].color);
        assert.equal(part.feet[0].baseSource, part.feet[1].baseSource);
        assert.equal(part.feet[0].normalSource, part.feet[1].normalSource);
      }
      for (const check of actual.componentChecks) {
        for (const part of check.parts) {
          assert.equal(part.feet[0].color, part.feet[1].color);
          assert.equal(part.feet[0].roughness, part.feet[1].roughness);
          if (part.componentId !== check.id)
            assert.equal(
              part.color,
              actual.before.find((p) => p.componentId === part.componentId)
                .color,
            );
        }
      }
      for (const b of actual.transitionFrames)
        assert(
          b.minX >= -0.91 &&
            b.maxX <= 0.91 &&
            b.minY >= -0.91 &&
            b.maxY <= 0.91,
          "both feet remain framed during the underside transition: " +
            JSON.stringify(b),
        );
      assert(
        actual.initialFrame.minX >= -0.87 &&
          actual.initialFrame.maxX <= 0.87 &&
          actual.initialFrame.minY >= -0.87 &&
          actual.initialFrame.maxY <= 0.87,
        JSON.stringify(actual.initialFrame),
      );
      assert(
        Math.max(
          actual.initialFrame.maxX - actual.initialFrame.minX,
          actual.initialFrame.maxY - actual.initialFrame.minY,
        ) > 1.45,
        "shoe uses the available framing",
      );
      assert.equal(new Set(actual.before.map((m) => m.materialUUID)).size, 11);
      assert(actual.before.every((m) => m.textures && m.normalMap));
      assert.notEqual(actual.before[0].color, actual.after[0].color);
      assert.equal(actual.before[1].color, actual.after[1].color);
      assert.match(actual.after[0].baseSource, /construction-base/);
      assert.match(actual.after[0].detailNormalSource, /woven-normal-tile/);
      assert.deepEqual(actual.pos, actual.end);
      assert.equal(actual.surfaces.length, 12);
      assert(
        new Set(actual.surfaces.map((s) => s.image)).size >= 9,
        "finishes and patterns produce different rendered appearances",
      );
      for (const surface of actual.surfaces) {
        if (surface.finish === 203)
          assert.match(
            surface.material.detailNormalSource,
            /woven-normal-tile/,
          );
        if (surface.finish === 204) {
          assert.match(
            surface.material.detailNormalSource,
            /grain-normal-tile/,
          );
          assert.equal(surface.material.roughness, 0.48);
        }
        if (surface.pattern === 302)
          assert.equal(surface.material.appearance.pattern, "pinstripe");
        if (surface.pattern === 303)
          assert.equal(surface.material.appearance.pattern, "microcheck");
        if (surface.pattern === 301)
          await fs.writeFile(
            path.join(dir, "surface-" + surface.finish + ".jpg"),
            Buffer.from(surface.image.split(",")[1], "base64"),
          );
      }
      assert(Math.abs(actual.min.distance - actual.min.minDistance) < 0.001);
      assert(Math.abs(actual.max.distance - actual.max.maxDistance) < 0.001);
      await page.emulateMedia({ reducedMotion: "reduce" });
      const pairFraming = await page.evaluate(async () => {
        const { createViewer } = await import("/src/js/studio/viewer.js"),
          { template } = await import("/src/js/studio/data.js"),
          { defaultDesign } = await import("/src/js/studio/state.js");
        const holder = document.createElement("div");
        holder.style.cssText = "width:400px;height:300px";
        document.body.append(holder);
        const viewer = await createViewer(holder, template);
        await viewer.apply(defaultDesign());
        const frames = [],
          previews = [];
        for (const [width, height] of [
          [1366, 413],
          [820, 500],
          [390, 414],
          [320, 310],
          [667, 280],
        ]) {
          holder.style.width = width + "px";
          holder.style.height = height + "px";
          await new Promise(requestAnimationFrame);
          await new Promise(requestAnimationFrame);
          for (const view of [
            "default",
            "front",
            "outer",
            "inner",
            "side",
            "rear",
            "top",
            "bottom",
          ]) {
            viewer.preset(view);
            frames.push({ width, height, view, ...viewer.viewState() });
            if (width === 1366)
              previews.push({ view, image: viewer.capture() });
          }
        }
        viewer.dispose();
        holder.remove();
        return { frames, previews };
      });
      for (const state of pairFraming.frames) {
        const b = state.projectedBounds;
        assert(
          b.minX >= -0.9 && b.maxX <= 0.9 && b.minY >= -0.9 && b.maxY <= 0.9,
          JSON.stringify({ view: state.view, width: state.width, b }),
        );
        assert(
          Math.abs(state.feet[0].min[1]) < 1e-5 &&
            Math.abs(state.feet[1].min[1]) < 1e-5,
        );
        assert(state.feet[0].max[0] < state.feet[1].min[0]);
      }
      for (const preview of pairFraming.previews)
        await fs.writeFile(
          path.join(dir, "pair-" + preview.view + ".jpg"),
          Buffer.from(preview.image.split(",")[1], "base64"),
        );
      await page.emulateMedia({ reducedMotion: "no-preference" });
      await page
        .getByRole("button", { name: "Save Design", exact: true })
        .click();
      await page.locator("#workspace-name").fill("Forest woven pair");
      await page.locator("#workspace-name").press("Tab");
      await page
        .locator("dialog[open]")
        .getByRole("button", { name: "Save design", exact: true })
        .click();
      await page.waitForFunction(() => !document.querySelector("dialog[open]"));
      await page.reload();
      await ready();
      await page.getByRole("tab", { name: "Material", exact: true }).click();
      assert.equal(
        await page
          .locator('[data-option-id="1201203"]')
          .getAttribute("aria-pressed"),
        "true",
      );
      assert.match(
        await page.evaluate(
          () =>
            JSON.parse(localStorage.soleform_custom_designs_v1)[0].config.name,
        ),
        /Forest woven pair/,
      );
      await page
        .getByRole("button", { name: "Finish Editing", exact: true })
        .click();
      await page
        .getByRole("button", { name: "Add to Cart", exact: true })
        .click();
      assert.match(
        await page.locator("#review-error").innerText(),
        /Select a size/,
      );
      assert.equal(
        await page
          .getByRole("button", { name: "Size 45 unavailable" })
          .isDisabled(),
        true,
      );
      await page.getByRole("button", { name: "Size 38", exact: true }).click();
      await page.locator("#review-quantity").selectOption("2");
      await page.screenshot({
        path: path.join(dir, "workspace-review.png"),
        fullPage: true,
      });
      await page
        .getByRole("button", { name: "Add to Cart", exact: true })
        .click();
      await page
        .getByRole("link", { name: "View Cart", exact: true })
        .waitFor();
      const snapshot = await page.evaluate(
        () => JSON.parse(localStorage.soleform_cart)[0],
      );
      assert.equal(snapshot.quantity, 2);
      assert.equal(snapshot.configuration.size, 38);
      assert.equal(snapshot.pricingSnapshot.lineCentavos, 350000);
      assert.equal(snapshot.selectionSnapshot[0].pattern, "Pinstripe");
      await page
        .getByRole("button", { name: "Continue editing", exact: true })
        .click();
      await page.getByRole("tab", { name: "Color", exact: true }).click();
      await page.locator('[data-option-id="1201102"]').click();
      await ready();
      assert.deepEqual(
        await page.evaluate(() => JSON.parse(localStorage.soleform_cart)[0]),
        snapshot,
      );
      for (const [w, h] of [
        [1280, 720],
        [820, 900],
        [390, 844],
        [320, 740],
        [667, 375],
      ]) {
        await page.setViewportSize({ width: w, height: h });
        await page.waitForTimeout(120);
        const dims = await page.evaluate(() => ({
          width: document.documentElement.scrollWidth,
          view: innerWidth,
        }));
        assert(
          dims.width <= dims.view + 1,
          `overflow at ${w}: ${JSON.stringify(dims)}`,
        );
        await page.locator(".workspace-part-picker summary").click();
        await page
          .getByRole("button", { name: "Outsole", exact: true })
          .click();
        assert.equal(
          await page.locator(".workspace-part-title h1").innerText(),
          "Outsole",
        );
        await page.locator(".workspace-part-picker summary").click();
        await page
          .getByRole("button", { name: "Outer side panel", exact: true })
          .click();
        const overlays = await page.evaluate(() => {
          const hint = document.querySelector(".workspace-hint"),
            controls = document.querySelector(".workspace-view-controls");
          if (!hint || !controls) return true;
          const a = hint.getBoundingClientRect(),
            b = controls.getBoundingClientRect();
          return (
            a.right <= b.left ||
            a.left >= b.right ||
            a.bottom <= b.top ||
            a.top >= b.bottom
          );
        });
        assert(overlays, "view controls do not overlap the interaction hint");
        await page.waitForTimeout(550);
        await page.screenshot({
          path: path.join(dir, `workspace-${w}.png`),
          fullPage: true,
        });
      }
      // Explicit V1 migration keeps the old record unchanged until confirmed and saved.
      await page.evaluate(async () => {
        const { defaultDesign } =
          await import("/src/js/studio/legacy-state.js");
        const c = defaultDesign();
        c.name = "Legacy pair";
        c.selections[0].finishOptionId = 1101202;
        localStorage.soleform_custom_designs_v1 = JSON.stringify([
          {
            id: "old-design",
            customerId: "mock-customer-soleform-001",
            config: c,
            updatedAt: new Date().toISOString(),
          },
        ]);
      });
      await page.setViewportSize({ width: 1440, height: 900 });
      await page.goto(base + "/customize.html?design=old-design");
      await page
        .getByRole("button", { name: "Update design", exact: true })
        .waitFor();
      assert.equal(
        await page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .isDisabled(),
        true,
      );
      assert.equal(
        await page.evaluate(
          () =>
            JSON.parse(localStorage.soleform_custom_designs_v1)[0].config
              .configurationVersion,
        ),
        1,
      );
      await page
        .getByRole("button", { name: "Update design", exact: true })
        .click();
      await ready();
      assert.match(
        await page.locator(".workspace-live-price").innerText(),
        /1,700/,
      );
      assert.equal(
        await page.evaluate(
          () =>
            JSON.parse(localStorage.soleform_custom_designs_v1)[0].config
              .configurationVersion,
        ),
        1,
      );
      await page
        .getByRole("button", { name: "Save Design", exact: true })
        .click();
      await page
        .locator("dialog[open]")
        .getByRole("button", { name: "Save design", exact: true })
        .click();
      await page.waitForFunction(
        () =>
          JSON.parse(localStorage.soleform_custom_designs_v1)[0].config
            .configurationVersion === 2,
      );
      // Missing asset offers an actionable retry and preserves choices.
      await page.route("**/white-court-v2.glb", (r) => r.abort());
      await page.reload();
      await page
        .getByRole("button", { name: "Retry 3D view", exact: true })
        .waitFor();
      await page.unroute("**/white-court-v2.glb");
      await page
        .getByRole("button", { name: "Retry 3D view", exact: true })
        .click();
      await ready();
      // Unavailable stored choices do not obscure the shoe or silently overwrite the saved record.
      await page.evaluate(() => {
        const rows = JSON.parse(localStorage.soleform_custom_designs_v1);
        rows[0].config.selections[0].colorOptionId = 99999;
        localStorage.soleform_custom_designs_v1 = JSON.stringify(rows);
      });
      await page.reload();
      await page
        .locator(".workspace-loading[hidden]")
        .waitFor({ state: "attached" });
      assert.equal(await page.locator("#studio-viewer canvas").count(), 1);
      assert.match(
        await page.locator(".workspace-notice").innerText(),
        /replace unavailable selections/,
      );
      assert.equal(
        await page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .isDisabled(),
        true,
      );
      await page.locator('[data-option-id="1201101"]').click();
      await ready();
      assert.equal(
        await page.evaluate(
          () =>
            JSON.parse(localStorage.soleform_custom_designs_v1)[0].config
              .selections[0].colorOptionId,
        ),
        99999,
      );
      // Direct picking chooses an actual visible surface, after leaving an underside part.
      await page.locator(".workspace-part-picker summary").click();
      await page.getByRole("button", { name: "Outsole", exact: true }).click();
      await page
        .getByRole("button", { name: "Reset view", exact: true })
        .click();
      await page.waitForTimeout(700);
      const surface = page.locator("#studio-viewer canvas");
      const r = await surface.boundingBox();
      for (const x of [0.5, 0.55, 0.45]) {
        await surface.click({
          position: { x: r.width * x, y: r.height * 0.55 },
        });
        if (
          (await page.locator(".workspace-part-title h1").innerText()) !==
          "Outsole"
        )
          break;
      }
      assert.notEqual(
        await page.locator(".workspace-part-title h1").innerText(),
        "Outsole",
      );
      // Context loss blocks capture until a new viewer is loaded.
      await surface.evaluate((c) =>
        c.dispatchEvent(new Event("webglcontextlost", { cancelable: true })),
      );
      await page
        .getByRole("button", { name: "Retry 3D view", exact: true })
        .waitFor();
      assert.equal(
        await page
          .getByRole("button", { name: "Finish Editing", exact: true })
          .isDisabled(),
        true,
      );
      await page
        .getByRole("button", { name: "Retry 3D view", exact: true })
        .click();
      await ready();
      const unsupported = await browser.newPage();
      await unsupported.addInitScript(() => {
        const get = HTMLCanvasElement.prototype.getContext;
        HTMLCanvasElement.prototype.getContext = function (type, ...args) {
          return type.startsWith("webgl")
            ? null
            : get.call(this, type, ...args);
        };
      });
      await unsupported.goto(base + "/customize.html?template=white-court");
      await unsupported
        .getByRole("button", { name: "Retry 3D view", exact: true })
        .waitFor();
      assert.match(
        await unsupported.locator(".workspace-loading").innerText(),
        /hardware acceleration/,
      );
      await unsupported.close();
      assert.deepEqual(errors, []);
      console.log("Screenshots:", dir);
    } finally {
      await browser?.close();
      await new Promise((r) => server.close(r));
    }
  },
);
