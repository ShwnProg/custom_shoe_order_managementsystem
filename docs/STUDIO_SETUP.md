# VELTRA detailed customization workspace

For the current multi-template catalog, account-owned MySQL saves, cart submission and admin review, see the [VELTRA Street implementation handover](STREET_TEMPLATE.md). The historical public browser-only workflow described below remains available for guests.

See [tongue branding and lace charms](ACCESSORIES.md) for prepared attachment regions, official artwork, sample pair surcharges, persistence, SQL migration 010 and close-up verification.

Paths and commands in this guide are relative to the project root unless stated otherwise.

## Run

Serve the project root through PHP, for example `php -S localhost:8080 -t .`, then open `index.php?page=templates` or `index.php?page=customize&template=white-court`. Runtime assets and Three.js are local; no Node install, CDN, account, or database is needed for the public mock flow. Static-only servers cannot execute PHP includes. File URLs do not support module/model loading.

Authenticated PHP wrappers reuse the existing session guard. The customization workspace replaces storefront navigation with a compact toolbar; template, saved-design, shop and cart pages keep their navigation. The earlier `?draft=` route remains available through `customize-legacy.php`.

## Current composition

The workspace uses a compact toolbar, a large light-neutral viewer and a centered bottom tray. Color, Material and Pattern are keyboard-accessible tabs; only one supported category is displayed. The color palette has 25 prototype colors: the 24 requested color families plus the historical Warm Stone choice, retained with its existing ID. All six original color records and configuration version 2 remain compatible. The full horizontal VELTRA logo uses the supplied transparent artwork, with excess padding trimmed. Black and white variants preserve the original proportions; the symbol-only favicon is extracted from the same image. Camera framing uses projected source vertices and recenters each preset. Square previews use a separately fitted camera without changing the live orbit. Price details are beside the price, reset is in More, and save status is beside the actions.

## Surface rendering and pattern contrast

The current appearance version is `surface-v2`. `appearance.js` contains pure luminance/contrast rules and SVG samples; `surfaces.js` composes original or construction maps, repeatable material-detail maps, physical material properties and a separate antialiased pattern-ink layer. The old atlas combined already-baked fabric with weak detail, and tinted dark pattern images by the dark base color. The source GLB also sets `KHR_materials_specular.specularFactor=0`, which made roughness-only Matte almost indistinguishable. Original now restores the actual physical properties and original maps exactly. Matte uses zero specular, roughness 1 and a rough diffuse coating response. Weave and grain use distinct normal/color tiles at data-defined scales, preserving construction seams. A neutral studio environment makes material response readable; the interface background and pair geometry are unchanged.

Each component stores `patternToneMode` (auto/light/dark). Auto compares the contrast of off-white and charcoal inks using sRGB relative luminance. Pattern ink is composed after the base-color map, rather than multiplied by the base color. Explicit non-white recoloring neutralizes the source albedo hue while keeping luminance/construction detail; default Original retains its source albedo. Solid disables only the pattern layer. Tone carries no surcharge. Material sample images come from the prepared surfaces; pattern thumbnails use the current base color and resolved ink. The tone group is shown only for a selected non-Solid pattern in the Pattern category.

Asset preparation: `tools/prepare_surfaces_v2.py`, run with Blender 5.2 from the root. Output: `assets/materials/surface-v2`. Old assets remain for historical version identification. Reproduce actual comparisons with `node tools/capture_surfaces.cjs after`; before captures were recorded prior to the rendering change. Open `artifacts/surface-review/index.php` for the before/after gallery and both-foot examples.

Applying a selection prepares all required textures before committing any component. Only the latest request may commit. The UI displays the last working price during loading; failure restores the previous configuration/appearance and offers Retry surface. Failed options are not persisted or charged. Reusable assets preload without changing the working surface. WebGL/context failures remain separately blocked until the viewer is retried.

Existing configs without appearance/tone metadata require an explicit surface update in the editor; the saved original is retained until Save. Unsupported versions and unknown choices are not silently discarded. New saves/cart snapshots include the appearance version, tone mode and resolved ink. Historical order snapshots remain immutable. Editable carts are validated and repriced through the current catalog rules.

Apply `007_surface_layers_and_tones.sql` after 006 for appearance metadata, pattern-tone enums, and versioned surface-asset records. It retains old asset rows and all existing option IDs and surcharges. The frontend retains browser mock persistence; no production database is modified by these changes.

The source atlas has baked shading and UV seams, so some construction shading and pattern discontinuities remain. Finishes are visual prototypes rather than verified production materials. No mesh deformation/displacement is used. Render tests compare actual pixels, verify exact Original restoration, test both feet, and cover automatic/manual tones, failed loads, rapid switching, save/reload, pricing and responsive controls.

## Matching pair presentation

The approved interface is unchanged. The prepared V2 right shoe is converted at runtime into a corresponding left/right pair by `pair.js`. The opposite foot mirrors the baked geometry across X, reverses triangle winding and tangent handedness, and retains UVs and transformed normals. All rendered object transforms have positive determinants. The prepared asset explicitly uses two-sided materials; that source setting is retained, and front-face-culling geometry tests separately verify the corrected winding. Mirroring does not rely on changing material sidedness. The inspected original atlas has no lettering to reverse. Both feet use the original geometry and texture detail.

Right lateral surfaces remain on the negative-X exterior of the pair; mirrored left lateral surfaces face positive X. Both feet are grounded and parallel, with separated X bounds and a small fore/aft stagger of 14% of the shoe length. Each component has one shared material across two meshes; the 11 component materials remain independent. Picking either mesh returns the same stable component ID. There are no separate foot controls or duplicate design records.

Camera fitting and preview capture use both feet's transformed geometry. Presets and reset retain the pair, and spherical camera transitions refit along their path instead of passing through the shoes. Pricing remains per pair: no extra base price or surcharge, and quantity one is one pair. Configuration version 2, variant IDs and SQL compatibility rows are unchanged.

New saves and review/cart captures show the pair. Existing valid saved designs refresh their derived thumbnail when opened, with a `previewPresentationVersion` of `pair-v2-surface-v2`. The repository only refreshes a matching owned configuration; it leaves its timestamps, price snapshot and configuration intact. A stale tab cannot replace a newer configuration's image. Historical orders stay unchanged; editable carts use current validated pricing. No database migration is needed for this viewer presentation; future PHP can use the existing preview path and equivalent cache-version metadata.

Tests additionally cover the actual indexed GLB geometry, mirrored normals/winding/UVs, tangent handedness, positive transforms, grounding, separation, picking both exterior panels, synchronized component edits, all pair presets at desktop/tablet/mobile aspect ratios, animation framing, and preview-cache isolation.

## Prepared asset

The supplied `C:/Users/Administrator/OneDrive/Desktop/backup animation/backup_one_white_shoe_v1.blend` is unchanged. The initial export isolates and normalizes one right shoe. `tools/prepare_detailed_shoe.py` imports that export, groups verified connected surfaces, and creates `assets/models/white-court-v2.glb`. Reproduce with Blender 5.2 in background mode from the project root, passing `--python tools/prepare_detailed_shoe.py`; the initial V1 GLB and extracted source textures must be present.

The V2 export retains all 84,337 source triangles exactly once, with UVs, smooth/custom normals, and three original embedded texture maps. Its 11 meshes receive independent material instances. `component-mapping-v2.json` records stable IDs, source mesh/island keys, camera views and limitations. Disposable connectivity reports and diagnostic renders are not required at runtime or for export. Regenerate them from the project root with Blender's `--background --python tools/analyze_regions.py` or `--background --python tools/diagnose_regions.py`; `tools/inspect_shoe.py` inspects the supplied source when that Blender file is opened. The original preview is an actual Blender render of the same geometry.

| ID | Editable part | Scope |
| --- | --- | --- |
| 1201 | Outer side panel | Panel, eyelet facing and baked stripe |
| 1202 | Inner side panel | Panel, eyelet facing and baked stripe |
| 1203 | Vamp & tongue | One continuous source surface |
| 1204 | Heel panel | Independent counter panel |
| 1205 | Footbed | Interior floor |
| 1206 | Collar lining | Inside collar wall |
| 1207 | Laces | Lace geometry |
| 1208 | Top eyelets | Two raised top rings |
| 1209 | Midsole | Rubber sidewall |
| 1210 | Outsole | Tread and sole core |
| 1211 | Sole trim | Upper and lower piping together |

Unsupported independent controls: baked stripe, stitching, lower eyelet holes, external collar edge, separate toe/tongue, heel tab, shape/construction variants and animation clips. These are omitted or clearly linked; they are not simulated by recoloring another unrelated mesh.

## Surface assets and prices

`assets/materials` contains atlas-aligned canvas weave and fine-grain base/normal maps and solid, pinstripe and microcheck combinations. The preparation script combines new small-scale surface detail with the original atlas, retaining baked seams. The viewer loads only requested combinations and checks completion before capturing a saved/cart preview. Original uses the GLB's embedded maps; Matte changes roughness. Canvas weave and Fine grain use distinct base and normal textures. These are visual prototype appearances, not verified leather/suede or manufacturing specifications.

**All commercial data is sample data pending business approval.** Base: 120,000 centavos; canvas weave: +35,000 per compatible panel; fine grain: +50,000; pinstripe: +20,000; microcheck: +25,000. Colors, Original and Matte are included in V2. Only the four exterior fabric panels support extra finishes/patterns. Pricing sums selected compatibility rows once, using integer centavos; it never charges for editing actions. Size 45 is disabled; maximum quantity is five. Size-guide centimeter values are illustrative, not verified physical dimensions.

## Code and persistence

- `data.js`: versioned template, stable component/color/finish/pattern/compatibility IDs, asset paths and sample surcharges.
- `state.js`: defaults, validation, selection and explicit V1-to-V2 migration. `legacy-data.js` and `legacy-state.js` retain the original V1 mappings and recognized earlier ID normalization.
- `viewer.js`: local Three.js/GLTFLoader/OrbitControls, picking, reduced-motion-aware part focus, temporary highlight, underside view, viewport-aware framing, lazy textures, bounded zoom, square preview capture and retry.
- `workspace.js` and `workspace.css`: centered viewer, one-part tray, All Parts chooser, naming dialog, review/size/quantity and save/cart flow.
- `ui.js` and `studio.css`: shared template, saved-design and cart pages, dialogs and established store styling.
- `pricing.js`: current selection totals. `repository.js`: async mock API boundary and browser storage. `src/vendor/three` contains Three.js 0.186.1 and its MIT license.

Template 101 / `white-court` now uses configuration version 2. Components 1101-1103 and old compatibility IDs remain historical. Opening V1 prepares an in-memory conversion and asks the customer to update before editing. Each new surface inherits its old group's appearance. The original single paid matte upgrade maps to legacy-only compatibility ID 1201902, preserving its 50,000-centavo surcharge once. Choosing the current included Matte explicitly replaces that historical upgrade. Unknown choices require replacements; unknown versions keep the saved record and show an unavailable-design explanation. No saved record is overwritten until Save Design. Old immutable cart/order snapshots are never migrated.

Storage remains `soleform_custom_designs_v1`, `soleform_custom_workspace_v1` and shared `soleform_cart`; the suffix identifies the storage format, not the model version. Designs store structured selections, configuration version, name, numeric size or null, quantity, price snapshot and preview. The workspace tracks a saved baseline and unsaved state. Saved records use the sample owner `mock-customer-soleform-001`. Cart additions receive an independent UUID, deep configuration/selection/pricing snapshots, captured preview and business-review requirement. Saving later does not mutate a cart item. Existing ready-pair cart rows remain supported.

## MySQL preparation

Apply existing app schemas, then `003_customization.sql`, then `004_detailed_customization.sql`, then `005_customizer_palette.sql` and `006_customizer_base_price.sql`, then `007_surface_layers_and_tones.sql` once. Do not rerun schema migrations on existing tables without a deployment migration plan. Migration 004 retains historical components/options/selections, marks their version boundaries, expands option kinds to patterns, and adds version-2 mappings and a surface-asset table with prototype approval status. It rebuilds the two affected compatibility foreign keys without disabling referential checks. Existing users/products/orders IDs and types remain unchanged. Historical order JSON snapshots remain independent.

The browser mock repository is not connected to MySQL. Future authenticated PHP endpoints must derive ownership from the session, validate supported configuration versions, component/kind compatibility, current approval/availability, size, quantity and authoritative prices, then create immutable cart/order snapshots in transactions. Add CSRF protection and controlled preview storage. Never trust client prices or put DB credentials in browser code.

## Verification

Run `node --test --test-concurrency=1 tests/*.test.cjs` from the root. Run `npm ci` at the project root to install the pinned Playwright, linkedom and prettier test dependencies. The website does not need them, and node_modules is blocked from HTTP access. `npm run test:core` runs server workflow checks without a browser. Browser tests launch isolated headless Edge and start PHP servers on temporary loopback ports. Screenshots are written to `%TEMP%/soleform-dom-check/screenshots`.

The tests additionally check genuine logo transparency, one-category disclosure, keyboard palette/tab navigation, and geometry framing. The tests cover real 11-mesh geometry and attributes, independent textured materials, camera stability on color changes, all 12 compatible finish/pattern combinations with distinct rendered appearances, repeated-price selection, save/reload, review sizing, quantity, immutable cart copies, explicit V1 migration, invalid/blocked storage, direct mesh picking, missing-model retry, context-loss recovery, forced WebGL failure, responsive overflow and part navigation at 1440, 1280, 820, 390, 320 and short landscape widths. The ready-pair product regression suite remains included.

`studio-sql.test.cjs` creates and stops its own temporary MySQL 8 instance on a random loopback port. It verifies both migrations, historical selections, ownership and compatibility foreign keys, pattern-kind constraints, and immutable historical snapshots. It does not use or change the application's database. The migrations are supplied for integration; no live backend connection is claimed.


PHP preview/test server selection: `tools/php-server.cjs` uses `PHP_BINARY` when set, the installed Windows PHP executable when available, or `php` on PATH. Browser tests and `tools/capture_surfaces.cjs` use this helper; they execute PHP pages rather than serving PHP source as static text.

## Template selection and pair pricing

The selection page uses one reusable card in a three-column desktop collection, two columns at tablet widths (601-1024px), and one column on mobile. The page heading is Choose Your VELTRA; the three-silhouette supporting copy is shown only when exactly three enabled templates exist. Only the real configured VELTRA Court template is currently listed and centered at the regular card width; V1 and V2 are versions of the same silhouette. It shares the existing PHP routes, catalog and styles. The catalog loads a static pair render; Three.js is deferred until customization. Rebuild the preview with `node tools/capture-template.cjs`, using the same V2 model, default appearance, mirrored pair, lighting and camera as the workspace.

VELTRA Court starts at PHP 2,400 per pair (240000 centavos). The shared pricing function adds each selected surcharge once per pair, then multiplies by quantity. Workspace drafts and saved designs are priced from their validated configuration when opened. Existing owned editable cart rows are repriced on access; unavailable configurations show a review error and are excluded from totals. Saved design snapshots and historical orders are preserved. Apply `008_template_pair_price.sql` after 007 to update the existing catalog price and preview path; no live database is changed by the code update.

Visual evidence is in `artifacts/template-review/`; `tests/template-selection.test.cjs` checks desktop, tablet, 390px and 320px layouts, the stable template link, starting price and deferred 3D dependencies.

Apply `009_veltra_template_name.sql` after 008 to update the catalog display name to VELTRA Court. Stable template ID 101, slug `white-court`, model and option mappings stay compatible. New default design names use the catalog name; existing user-defined design names and historical cart/order snapshots are preserved. The catalog preview is rendered 24% farther from the fitted pair than the interactive default for comfortable tile margins.
