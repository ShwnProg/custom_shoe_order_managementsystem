# Compact customizer controls: before and after

Screenshots come from the real PHP customization route at scroll position 0. Each column uses the same viewport. Color, Tongue Branding and Charms now share a 72px options row, a two-line 32px summary slot, and the existing heading, arrows, tabs and All Parts structure. No tray height is forced; its height follows this compact content. Accessory previews are 52px square. Every option target is at least 44px square.

| Section | Desktop before (1440 x 1000) | Desktop after | Mobile before (390 x 950) | Mobile after |
| --- | --- | --- | --- | --- |
| Color | [Before](before/color-1440.png) | [After](after/color-1440.png) | [Before](before/color-390.png) | [After](after/color-390.png) |
| Tongue Branding | [Before](before/tongue-1440.png) | [After](after/tongue-1440.png) | [Before](before/tongue-390.png) | [After](after/tongue-390.png) |
| Charms | [Before](before/charms-1440.png) | [After](after/charms-1440.png) | [Before](before/charms-390.png) | [After](after/charms-390.png) |

| Section | Tray height desktop, before / after | Tray height mobile 390, before / after | Tray height mobile 320, before / after |
| --- | --- | --- | --- |
| Color | 278 / 285px | 395 / 289px | 441 / 289px |
| Tongue Branding | 360 / 285px | 357 / 289px | 357 / 289px |
| Charms | 408 / 285px | 557 / 289px | 557 / 289px |

The 3D stage stays 645px tall on desktop and 430px on both mobile widths, exactly as before. All five categories (including Logo Color and Finish) have matching tray heights and heading/tab/options/summary/footer positions at each tested viewport. Color uses its existing 44px swatch targets in a horizontal scroller on narrow screens. The short charm note occupies the second summary line. Prices appear in the selected summary instead of every option tile.

Additional narrow-screen evidence: [Color 320 before](before/color-320.png), [after](after/color-320.png); [Tongue 320 before](before/tongue-320.png), [after](after/tongue-320.png); [Charms 320 before](before/charms-320.png), [after](after/charms-320.png). [Logo Color](after/logo-color-320.png) reuses the small Black/White swatches. [Finish](after/charm-finish-320.png) uses compact metal samples without accessory screenshots. Keyboard focus evidence: [last Color swatch](after/focus-color-320.png), [selected charm](after/focus-charms-320.png).

Raw bounds are recorded in [before metrics](before/metrics.json) and [after metrics](after/metrics.json). Reproduce current captures with `node tools/capture-controls.cjs after`. Do not regenerate `before` captures using the updated CSS, as they document the original layout.

The focused browser test checks alignment, tray budget, touch targets, preview dimensions, label fit, focus outlines and page overflow at 1440, 390 and 320px. Existing accessory/workspace tests cover pricing, selection, save/reload, review/cart isolation and paired rendering. This change affects controls only; physical accessory geometry and logo textures remain unchanged.
