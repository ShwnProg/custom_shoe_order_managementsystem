const test = require("node:test"),
  assert = require("node:assert/strict");
const { captureControls } = require("../tools/capture-controls.cjs");
test(
  "compact Color, Tongue Branding and Charms keep matching landmarks and touch targets",
  { timeout: 180000 },
  async () => {
    const metrics = await captureControls("after");
    for (const width of [1440, 390, 320]) {
      const rows = metrics.filter((r) => r.width === width),
        baseline = rows[0];
      for (const r of rows) {
        assert.equal(r.scroll, 0);
        assert.equal(r.overflow, false, `${r.name} overflows ${width}`);
        for (const key of [
          "tray",
          "stage",
          "heading",
          "tabs",
          "options",
          "summary",
          "footer",
        ])
          for (const dimension of ["y", "height"])
            assert(
              Math.abs(r[key][dimension] - baseline[key][dimension]) < 1,
              `${r.name} ${key} ${dimension} moved at ${width}`,
            );
        assert(r.tray.height <= 290);
        assert(r.targets.every((b) => b.width >= 44 && b.height >= 44));
        assert(
          r.previews.every(
            (b) => b.width >= 48 && b.width <= 56 && b.width === b.height,
          ),
        );
        assert(r.textFits);
        assert(r.focus.visible);
        assert(r.focus.outline >= 2);
        assert.equal(
          r.focus.clipped,
          false,
          `${r.name} keyboard outline clipped at ${width}`,
        );
        assert(!r.summaryText.includes("\uFFFD"));
        if (r.name !== "color") assert.equal(r.perTilePrices, 0);
        if (r.name === "logo-color") {
          assert.equal(r.images, 0);
          assert.equal(r.swatches, 2);
        }
        if (r.name === "charm-finish") assert.equal(r.images, 0);
      }
    }
  },
);
