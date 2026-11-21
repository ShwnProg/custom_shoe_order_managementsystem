# VELTRA Street implementation handover

## One outer accent per shoe (current v7)

Street now has one physical lateral accent per foot, with plain medial side panels. Anatomical classification follows the existing sole-arch evidence: the native right foot's medial side is +X and lateral side is -X. Existing handedness-safe mirroring creates the matching left lateral accent on +X; screen position is not used to classify either foot.

`tools/keep-street-outer-accent.cjs` runs after the established panel fitting. It removes all 966 medial triangles and retains all 968 lateral triangles. Every retained position, normal, tangent and UV component is exact; every other mesh's attributes, indices and materials remain unchanged. Each foot has one connected accent island. No runtime hiding, transparency or covering geometry is involved. The existing continuous quarter panel is exposed beneath the removed motif without requiring a patch.

Component `2211` remains the shared selection for both outer accents, named **Outer side accents**, with the description **Changes the outer accent on both shoes. Inner sides stay plain.** The description is visible when selected. Clicking either outer accent selects that same component. Component IDs, allowed options, configuration version 2, upper-layout version 2, pricing and stored selections remain unchanged; there is no migration or extra surcharge. The previously removed strap, hardware, badge and lower accent remain absent. Court is unchanged.

The current model is `assets/models/veltra-street-v7.glb` (614,728 bytes, 17,068 triangles). Presentation version `street-outer-accents-v10` refreshes derived previews through the existing mechanism, without rewriting saved configurations or submitted snapshots. The catalog thumbnail has been regenerated. Rebuild with `node tools/prepare-street.cjs` and `node tools/capture-template.cjs veltra-street`.

Actual before/after captures using identical colors, cameras and lighting are in `artifacts/street-outer-accents/`: `before-after.png`, `outer-sides.png`, `all-views.png` and `editor-control.png`. The review produced 60 renders with no page errors, covering neutral, red-accent and navy combinations across ten views. Visual inspection of both sides, front, rear, top and three-quarter views confirms plain inner panels, unchanged outer motifs and no exposed holes or floating remnants. Reproduce with `node tools/review-street-outer-accents.cjs`.

Verification passed: 24 focused unit checks and four browser/integration checks. New `tests/street-outer-accent.test.cjs` verifies exact retained attributes, one connected accent per anatomical foot, unchanged other geometry and mapping. New `tests/street-outer-accent-browser.test.cjs` verifies both clickable outer accents, underlying medial-panel ray hits, synchronized independent recoloring, unchanged price and preserved camera. Existing suites verify old layouts/drafts, authoritative JavaScript/PHP prices, themes/undo, Original/reset, responsive controls, saved-design reopening/Save as New, cart snapshots, order/admin details, security and Court's order flow.

No new geometry limitation was observed at the removed accent locations. Existing stylized low-poly detail, linked collar/lining and sole/outsole surfaces, and open eyelets remain as documented below; this change does not claim a manufacturing-ready model.

## Independent upper zones (v6)

Street now has **Side panels** (`2201`) and an independent **Toe box** (`2213`), with ten visible controls. Existing identifiers, including retired strap/hardware/badge IDs, are preserved. The source's upper was one connected outward-facing shell: its inward appearance came from back faces, rather than an independent lining mesh. The actual padded collar/lining remains under `2203`; no misleading new lining control was invented.

`tools/redesign-street-upper.cjs` partitions the existing upper at a cut hidden beneath the facing/toe-overlay overlap. Intersections interpolate existing positions, normals and UVs. Upper rim faces now belong to the collar control, while fabric behind the facing belongs to its control; the side/toe partition conserves the original upper's complete surface area. The heel overlay's deep notch and long upper wing are reshaped into a gentler continuous leading edge and reseated on the underlying surface. This changes the physical panel boundaries; it does not disguise the earlier result through lighting, camera framing, transparency or a covering mesh. The fitted side accent is reseated inside the revised quarter window.

The current asset is `assets/models/veltra-street-v6.glb` (643,804 bytes, 18,034 triangles, ten meshes). The ankle strap, hardware, heel badge and small lower accent remain absent. Toe overlay, tongue, laces and sole retain their exact v5 geometry/attributes. Native right-foot orientation, the mirrored opposite foot, pair arrangement, camera presets, lighting and framing remain unchanged. Court's catalog and geometry remain unchanged.

### Explicit compatibility and pricing

Configuration version remains 2, with **`upperLayoutVersion: 2`** marking the separated upper. New designs include the toe row. Existing layouts without this marker (or with marker 1) remain valid and render the toe from the original `2201` color/material/pattern/tone through a read-only selection resolver. Existing carts can retain that legacy schema. The original upper rim and eyelet backing now follow the adjacent physical collar/facing controls; this necessary mapping change is disclosed in the upgrade review and means a legacy render cannot be exactly identical in those small regions.

Opening an older design creates an in-memory candidate with copied/translated toe option IDs and an **Update design** review. Editing/saving is disabled until approval. No candidate is written to a draft, saved configuration or submitted snapshot before that approval. Unapproved previews do not count as unsaved customer edits; an approved draft remains unsaved to the account until Save/Save as New, including after reload. Original records and historical prices remain intact until an explicit save. No SQL migration is required.

Side panels and toe box share the existing upper upgrade allowance: for each material/pattern category, both JavaScript and authoritative PHP charge the **highest existing allowed surcharge once**, rather than charging copied upgrades twice. Thus a legacy Canvas + Pinstripe upper remains PHP 2,950 per pair after adoption. Choosing Fine Grain and Microcheck across the two zones yields PHP 3,150, using the existing PHP 500 material and PHP 250 pattern amounts. Other component pricing is unchanged. Option chips show the actual price change or **Included in upper**, and price details identify the shared upper allowance. Legacy checkout labels identify `2201` as upper body covering side panels and toe box; current snapshots expose the two choices separately. Client-supplied prices remain ignored.

### Actual rendered review

`artifacts/street-upper/` contains `before-after.png`, `all-views.png`, `color-comparison.png`, `component-highlights.png`, `materials.png`, `desktop-editor.png` and `mobile-editor.png`. These are actual renderer captures. The comparison includes red/light gray with black laces, black/white, navy/cream, soft neutral and blush palettes, individual edits after a theme and restrained Canvas/microcheck. Ten individual red-part highlights were inspected from outer, inner and top views. Original/Matte/Canvas/Fine Grain were compared using the same Charcoal color. Before/after captures use the same cameras, pair presentation and lights. Reproduce with `node tools/review-street-upper.cjs` and regenerate the catalog thumbnail with `node tools/capture-template.cjs veltra-street`.

All 23 focused unit checks and five browser/integration checks passed. Dedicated `tests/street-upper.test.cjs` verifies area conservation, independent selections, old-layout approval, invalid-layout rejection and client/server once-per-upper pricing. `tests/street-upper-browser.test.cjs` verifies unchanged old records/drafts before approval, approval/reload state, independent toe edits, price chips, Save as New and cart snapshots. Existing browser suites cover themes/undo, Original/reset, responsive controls, all mapped parts and camera presets, account saves, My Orders/admin details, CSRF, ownership, duplicate submissions and Court's order flow. One old test's array-position assumption was updated to identify the toe overlay by stable component ID.

The final capture contains 123 renders and no page errors, with matching corresponding foot colors. Independent raycasting samples 13,568 points on the fitted side accents: all remain over the intended side panel, border probes pass, and sampled separation from the panel is 0.001291–0.009212 normalized units. These are model-space checks, not manufacturing dimensions. The source's open eyelets can still reveal side fabric behind them; the active part description identifies that behavior. Collar/rim/lining and sole/outsole remain linked, and some original low-poly lace/edge detail remains. No bug-free or manufacturing-ready claim is made.

## Clean high-top and nine-part editor (v5)

Street's ankle strap (`2206`), strap hardware (`2210`) and heel badge (`2212`) are physically absent from `veltra-street-v5.glb`. The user's later instruction to remove the ankle strap supersedes the initial plan to retain it; no replacement strap or fastener was added. The original source meshes remain only in archived assets. Template `102`, slug `veltra-street`, and configuration version 2 are unchanged.

Removing the badge exposed shallow intersections between the original upper and heel shell. The existing heel shell is now seated outward by up to 0.005 normalized units with a feathered transition, retaining its original topology and thickness. No covering patch or transparency hides the issue. Rear raycasts and contrasting renders verify the exposed heel remains continuous. All remaining non-heel mesh attributes and indices, including the fitted larger side accent, match v4 exactly. The small lower accent remains absent; handedness, source scale, pair spacing, lighting and camera controls remain unchanged.

The editor exposes nine parts in this order: upper, toe overlay, heel overlay, collar/lining, tongue, lace bed/facing, laces, side accents and sole. Stable IDs are not renumbered or reused. Retired descriptors remain in the shared catalog for validation, with `retired: true` and zero geometry, while rendering, navigation, option lists, themes, current summaries and pricing use active parts only. New designs have nine selection rows. Older designs/drafts with the optional retired rows remain valid, preserve those rows through opening/migration/theme edits/Save as New, and show a dismissible explanation of the removed parts and current estimate. An explicit Reset design creates the new nine-part default.

Retired strap upgrades could previously carry a Canvas/Fine Grain or pattern surcharge. Both JavaScript and authoritative PHP pricing now exclude all retired parts from current editable estimates. Current snapshots list nine visible parts, while a legacy configuration may retain its archived retired rows. Existing saved historical prices and submitted request snapshots are not silently rewritten; editable carts follow their existing authoritative repricing path. A regression fixture with a former PHP 2,950 strap-upgraded design retains that historical saved price while its current editable estimate is PHP 2,400. Ownership, CSRF and transactional submission handling are unchanged. No database migration is needed.

Color Themes and Original restoration affect only visible parts; retired colors are excluded from swatches and retained archival rows are not recolored. Materials, patterns, size, quantity and camera behavior remain independent. The default and five palettes continue to use deliberate roles for the upper, overlays, collar, tongue, laces, sole and single remaining accent. Court's catalog entry and rendering remain unchanged.

The current asset has 17,812 triangles and nine mesh components. Presentation version `street-clean-high-top-v8` uses existing account/cart/request preview refreshes; the catalog thumbnail is regenerated. Reproduce the model with `node tools/prepare-street.cjs`, the thumbnail with `node tools/capture-template.cjs veltra-street`, and renders with `node tools/review-street-simplification.cjs`.

Evidence is in `artifacts/street-simplification/`: before/after and all-view sheets, a multicolor/pattern comparison, and desktop/mobile editor screenshots. `before-catalog.json` preserves the metadata needed to render v4 accurately. Inspection includes the neutral default, strong red/gray contrast, both sides, rear, top, three-quarter views and an individually recolored side accent. The original source's linked upper/toe/lower inner rim, collar/interior and sole/outsole remain linked; low-poly upper shapes and some thin lace overlaps remain source-model limitations. This refinement does not claim to redesign the upper's physical color zones.

Verification: 21 focused unit checks and four browser/integration checks passed, including current and older saved configurations, old draft recovery, Save as New, explicit reset, retired-price exclusion, client/server pricing agreement, geometry absence, rear seam continuity, both-foot synchronization, themes/undo, responsive controls, account/cart preview refresh, My Orders/admin details, ownership, CSRF, duplicate submissions and Court's order flow. `tests/street-retirement.test.cjs` and `tests/street-retirement-browser.test.cjs` contain the dedicated compatibility checks.

## Large side accent panel fit (v4)

The retained `yb002` accent originally overlapped the heel overlay: independent raycasting found 960 sampled points landing over the heel rather than the intended upper side panel, and shallow intersections with the curved upper. Simply shrinking the logo without reseating it would not correct its surface contact.

Offline preparation now fits the accent against an eroded visibility mask of the actual upper panel on both sides. The selected fit shortens its longitudinal extent to 84%, shifts it toward the toe by 0.10 normalized units, and lowers it by 0.04 while retaining its height and recognizable outline. It then projects the original closed relief onto the upper surface. Adaptive shared-edge subdivision prevents long flat triangles from cutting through the curved underlying mesh. UVs interpolate across subdivisions; normals and tangents are recomputed. No unrelated panel is extended, recolored or moved, and no lighting or runtime masking conceals the former overlap.

The new source-foot asset is `assets/models/veltra-street-v4.glb` (779,748 bytes, 19,852 triangles). The accent uses 2,008 triangles; every other mesh retains its exact v3 attributes and indices. The small `yk002` accent remains absent. The prepared right foot is still mirrored by the existing handedness-safe pair code, and component `2211`, template `102`, slug `veltra-street`, configuration version 2, themes, materials, sizes and pricing remain compatible. Court and the editor's camera controls, lighting and pair arrangement are unchanged.

The mask targets a 0.024-unit projected margin. Independent triangle raycasting checks 14,192 samples: all hit the intended upper panel, no sampled face intersects it, and all 0.016-unit border probes remain on the upper. Sampled relief ranges from 0.000927 to 0.009401 units. These are normalized model measurements, not manufacturing dimensions. `tools/inspect-street-accent-fit.cjs` verifies the finished triangles independently of the mask-fitting algorithm. `tests/street-accent-fit.test.cjs` also compares every unrelated mesh against v3, checks finite geometry, and confirms the removed small accent remains excluded.

Actual identical-camera/color/light before-and-after renders are retained in `artifacts/street-accent-fit/`: `before-after.png` compares both side views, `close-ups.png` examines the entire accent and heel-side clearance, and `all-views.png` includes outer/inner, rear, three-quarter, top, neutral default and individually recolored accent views. The contrast example uses a light-gray upper, red overlays/facing and brown accent, matching the requested boundary problem. Extra inspection/close-up cameras exist only in the capture tool. Reproduce with `node tools/review-street-accent-fit.cjs`.

Presentation version `street-panel-accent-v7` refreshes derived account/cart/request previews through the existing system without changing saved selections, timestamps, historical prices or immutable submitted configurations. The catalog thumbnail is regenerated from the new asset. Rebuild with `node tools/prepare-street.cjs` followed by `node tools/capture-template.cjs veltra-street`.

Remaining model limitations are the stylized silhouette, original accent outline tessellation, linked collar/interior and sole/outsole, raised heel badge and existing thin/overlapping lace geometry. Surface subdivision conforms the accent to those existing panels; it does not remodel the rest of the shoe or create a manufacturing pattern.

Verification completed for v4: all 20 focused unit checks and all three browser/integration checks passed. The capture tool produced 62 actual renders with zero page errors and matching corresponding foot colors. Browser coverage includes all component controls, responsive camera framing, theme application/undo, draft recovery, Original restoration, account save/reopen/Save as New, derived-preview refresh, cart/request snapshots, authoritative pricing, admin details, ownership/CSRF/idempotency and Court's order flow. Run the previous verification commands with `tests/street-accent-fit.test.cjs` added to the focused unit suite. No production records were submitted by these checks; the workflow suite creates and removes its own test database.

## Lower heel-side accent removal (v3)

The small raised accent below the larger side accent was the independent source mesh `yk002` (176 triangles). Preparation now omits that mesh entirely, retaining `yb002` (496 triangles) as component `2211`, **Side accents**. The control description now states that it changes the larger raised side accents on both shoes. This is a physical geometry removal, with no transparency, recoloring or covering panel used. The remaining heel overlay already extends beneath the removed accent, so no replacement geometry or hole repair was necessary.

The current asset is `assets/models/veltra-street-v3.glb` (734,124 bytes, 18,340 triangles). Runtime mirroring removes the same decoration on both anatomically correct feet. All other component attributes and indices, and the retained larger accent's attributes/indices, match v2 exactly; its heel badge, hardware, structural panels and materials remain intact. The original source and v2 asset remain available for reproducible before/after comparisons. Template `102`, slug `veltra-street`, configuration version 2, all 12 component IDs and all allowed selections/prices remain compatible. No lighting, camera controls, pair positioning, themes, configuration migration, database schema or Court asset changed.

Presentation version `street-simple-accents-v6` uses the existing account/cart/request preview-refresh paths. This updates derived images while keeping saved selections, timestamps, historical prices and submitted snapshots intact. The catalog thumbnail has been regenerated from the simplified model. Rebuild with `node tools/prepare-street.cjs`, then `node tools/capture-template.cjs veltra-street`.

Rendered evidence is in `artifacts/street-accent-removal/`: `before-after.png` shows both heel-side inspection angles using the same contrasting colors, camera and lighting; `all-views.png` includes three-quarter, outer/inner, rear, heel-side and top views of the contrast palette, coordinated default and an individually recolored larger accent. These are actual v2/v3 renders. The extra heel-side cameras exist only in the review tool. Reproduce with `node tools/review-street-accent-removal.cjs`.

`tests/street-accent-removal.test.cjs` verifies the exact geometric removal and preservation of every unrelated component, with no transparent or hidden replacement. Focused unit checks cover handedness, both-foot synchronization, theme/default compatibility, source material restoration, pricing, saving and independent cart snapshots. Browser checks cover Street rendering and component edits, theme/undo/draft recovery, account saves/Save as New, preview refresh, cart submissions, immutable request snapshots, admin details and authorization, including Court's order flow.

The exposed panel is visually continuous in inspected renders; the source's low-poly contours, raised heel badge, linked surfaces and thin/overlapping lace geometry remain unchanged. This does not remodel those unrelated source limitations.

Verification completed: 19 focused unit checks and all three browser/integration checks passed for this change. The capture tool produced 42 renders with zero page errors and matching per-part colors across both feet. Run `node --test tests/street-accent-removal.test.cjs tests/street-handedness.test.cjs tests/multi-template.test.cjs tests/street-themes.test.cjs tests/studio.test.cjs tests/studio-pair.test.cjs tests/studio-surfaces.test.cjs` and `node --test --test-concurrency=1 tests/street-render-browser.test.cjs tests/street-themes-browser.test.cjs tests/custom-request-browser.test.cjs` to reproduce.

## Coordinated multicolor customization (current)

Street now starts new designs with Ivory uppers/tongue/laces/sole, Light Gray overlays/collar/strap/facing, and Ink Black hardware/raised accents. Existing saved designs, recovered drafts, cart configurations and submitted requests keep their selected option IDs. Reset design restores this new starting configuration. Per-part Original color remains available; Color Themes also offers Restore Original colors without changing finishes or patterns. More → Restore Original appearance explicitly restores all supplied colors, Original finishes and solid patterns while keeping size, quantity and design identity.

The fragmentation came primarily from the old all-Original defaults: changing the upper to pink left gray overlays, purple collar/tongue/laces and white details behind. Source overlays also had roughness around 0.30 and nonzero metalness, while the heel badge had metalness 1. Palette colors now use part-specific nonmetallic fabric/rubber responses, with a restrained hardware response. Source colors with Original finish retain their original physical factors. No geometry, camera, pair arrangement or lighting was changed for this improvement.

All 12 controls were reviewed using red highlights on both feet from front, outer, inner, rear, top and underside views. No incorrect cross-component assignment was found. The broad panel behind the laces is now labeled **Lace bed & facing** (`2208`), and Upper body's description identifies its linked lower inner rim. IDs, selection values and source mesh groups remain unchanged. Existing pulse highlighting, active-part title and All Parts selection remain in use.

Color Themes sits beside All Parts and applies one deliberate color per physical part using existing allowed option IDs. It provides Ivory & Stone, Black & White, Sand & Cream, Navy & Light Gray, and Blush & Ivory, with swatches derived from the authoritative palette. The action explicitly changes all part colors; it preserves materials, patterns, pattern tones, size, quantity, name, accessories and camera. Individual editing remains available. Undo theme restores the colors preceding the latest theme application, including any later individual color changes; later material/pattern/order edits survive. This undo is available during the current editor session. No new pricing or persistence format was introduced.

Street's existing triplanar pattern projection and restrained pinstripe/microcheck contrast are retained. Canvas detail repeats at 8 units and Fine Grain at 4, with moderate normal strengths and Fine Grain roughness 0.76. This makes weave and grain visible without the factory overlay gloss. Court's rendering settings are unchanged. The presentation version is now `street-color-harmony-v5`, allowing existing derived-preview refresh paths to update imagery without changing saved selections or historical prices. No database migration is required. Asset preparation preserves reviewed labels, defaults and material profiles on rebuild.

### Rendered evidence

`artifacts/street-colors/comparison.png` contains the reconstructed pink/factory-gray/purple case, new default, five palettes, individual edits after a theme, a canvas microcheck example, and desktop/mobile editors. The pink case is reconstructed from the request's description; no screenshot was attached to this implementation turn. `all-angles.png` covers front, outer/inner sides, rear and top for every design. `component-boundaries.png` highlights each mapped part from six views. `materials.png` compares the same Charcoal color using Original, Matte, Canvas and Fine Grain. Full-size editor/theme-picker captures and individual renders are retained alongside these sheets.

The renders were visually inspected: both feet match, palette roles continue around the heel and collar, the single patterned upper remains restrained, and Canvas/Fine Grain show different fine surface detail. All nine recorded design cases preserve the camera within floating-point tolerance (maximum delta below 1e-15); per-foot part colors match. Capture recorded no page errors. Reproduce with `node tools/review-street-colors.cjs` and refresh the catalog card with `node tools/capture-template.cjs veltra-street`.

### Verification for this change

22 focused unit checks and five browser/integration checks passed. Coverage includes theme application and undo, subsequent per-part edits, non-color preservation, Original restoration, defaults and reset, 320-pixel mobile fit, draft recovery, camera preservation, anatomical handedness, both-foot material sharing, server/client price agreement and rejection of invalid options. The isolated MySQL workflow applies a Street theme followed by a red upper and material/pattern edits, then verifies account save/reopen, Save as New, cart and submitted component snapshots, customer/admin details, ownership, CSRF, repeated submissions and fulfillment. Court editor, materials, migration, saving and order regressions passed.

```sh
node --test tests/street-themes.test.cjs tests/street-handedness.test.cjs tests/multi-template.test.cjs tests/studio.test.cjs tests/studio-pair.test.cjs tests/studio-surfaces.test.cjs tests/accessories.test.cjs tests/workspace-session.test.cjs
node --test tests/street-themes-browser.test.cjs
node --test --test-concurrency=1 tests/street-render-browser.test.cjs tests/studio-browser.test.cjs tests/studio-surface-browser.test.cjs tests/custom-request-browser.test.cjs
```

Remaining source limitations: collar exterior/interior, the broad lace bed/facing, the two strap sections, and sole sidewall/outsole cannot be separately colored through their existing controls. Their links are labeled. Stylized low-poly contours, the raised heel badge/side accents, and some thin/overlapping lace geometry remain inherent to this model. Patterns use physical-coordinate projection rather than a newly authored manufacturing UV layout. Fine surface differences remain subtle at small mobile scale. Additional attachments remain unavailable without a calibrated Street attachment map.

## Source-foot orientation correction

**Root cause: an extra whole-foot X reflection during preparation, based on an incorrect source-foot assumption.** Once the supplied sneaker is aligned toe-forward (+Z), its medial sole indentation is on +X and its heel-to-forefoot bend follows the same convention as Court's normalized source. Preparation had reflected those features onto -X. Runtime then treated that reflected asset as the right source foot, producing a left/right-reversed pair. The previous camera refinements did not correct that geometry assignment.

The source's medial arch is distinguishable from its smoother lateral edge. A cross-section check relative to the heel/forefoot axis measures approximately 0.18 viewer units of medial inset versus 0.01 lateral inset. The heel-to-forefoot offset and collar opening provide supporting shape evidence. The rounded stylized toe alone is not sufficient to certify handedness, and decorative logos/fasteners are not used as the deciding anatomical clue. This identifies the foot within the supplied model and Court's coordinate convention; it is not a manufacturing-last or fit certification.

Preparation now keeps the normalized native right foot unreflected. Runtime creates only the missing left foot using its existing geometry reflection, with reversed winding, reflected normals and tangent handedness. The medial sides face the center gap; both toes remain +Z. Foot object names, camera directions, lighting, spacing, scale and controls were not swapped or retuned to hide the defect.

The corrected asset is `assets/models/veltra-street-v2.glb` (739,600 bytes, the same 18,516 triangles and 12 component IDs). The earlier v1 asset is retained for historical reference. Template ID 102, slug `veltra-street`, configuration version 2, palette choices, prices, sizes and pair quantities are unchanged. The derived presentation version is `street-foot-orientation-v4`; existing preview refresh paths update imagery without rewriting saved configurations, prices, timestamps or submitted records. No database migration is required.

The rendered diagnostic sheet is `artifacts/handedness-review/after-contact-sheet.png`: common top/front/rear/underside cameras for Court and Street, individually labeled Left Foot/Right Foot captures, normal product presentations and supplied-versus-prepared source views. Labels exist only in these diagnostic images. Before-correction images and numerical sole profiles are retained alongside it.

Reproduce with `node tools/inspect-foot-handedness.cjs` and `node tools/review-foot-orientation.cjs after`. The dedicated `tests/street-handedness.test.cjs` compares the actual prepared sole vertices, UVs and winding against the normalized original, measures the medial arch, and verifies the runtime opposite-foot reflection and matching pattern coordinates. The editor/browser and isolated MySQL workflow checks cover both templates through save/edit, cart, revisions, quotes and fulfillment.

## Current composition and preview behavior

The former Street presentation used a wide gap, outward foot rotations, a reversed stagger and a front-biased 36-degree perspective. Its template capture script also applied a separate zoom. This made the shoes look disconnected and made card framing differ from the editor. Earlier checks established visibility but did not compare the overall composition with Court.

The selected arrangement was chosen from four rendered alternatives alongside Court at identical dimensions. Street now uses parallel feet, a gap of 14% of the source shoe width, a modest 9% total fore/aft stagger, a 24-degree vertical field of view and a restrained three-quarter direction. Scale, source geometry, component IDs, original materials and prices are unchanged. Both soles remain grounded, and the separating gap prevents intersections.

`src/js/studio/presentation.js` resolves the shared Court lighting, exposure, environment, pair defaults and framing. Street's overrides live in its existing shared catalog entry. The default camera is shared by initial load, Reset View and product previews. Editor framing uses 86% of the available frame, preview framing 82%, and card framing 79%; these are aspect-aware fits rather than separate camera zooms. Court retains its existing camera and material treatment.

Street captures now use the canonical product view even after inspecting a heel or sole. Explicit inspection screenshots can still request the current view. Capturing a preview does not move the live camera. Template capture tools use this same renderer path and no longer apply an independent zoom multiplier.

Street's existing physical-coordinate pattern sampling, restrained surface detail and automatic contrast are retained. The controls reuse Court's toolbar, tabs and part navigation. Helper text is reserved for linked surfaces, with stable spacing rather than redundant explanations on every part. Clicking a visible part or changing a finish preserves the customer's view; necessary inspection presets keep both shoes recognizable.

The derived presentation version is `street-foot-orientation-v4`; no configuration migration or database schema change is required. Stale saved previews and editable cart previews regenerate without changing selections. Account preview refresh locks/checks the saved configuration, updating only the image/version while preserving prices and timestamps. Submitted order records and private original images stay immutable; authorized customer/admin detail pages derive a corrected display image when their recorded presentation is older.

## Visual comparison and verification

The actual Court/Street contact sheet is `artifacts/street-composition/comparison.png`. It includes template cards, desktop editors at 1366 x 900, mobile editors at 390 x 900, side inspection, recoloring and pinstripe examples. Each comparison uses matching source dimensions. Full-size individual captures and the reviewed alternatives are in the same directory. `verification.json` records capture errors, per-foot visibility and canonical-image equivalence after inspection.

Reproduce the final comparison with `node tools/compare-templates.cjs`. Reproduce the alternative compositions with `node tools/review-street-composition.cjs`. Rebuild Street's catalog image with `node tools/capture-template.cjs veltra-street`.

Regression checks cover both-foot selection, all Street presets and viewport fits, unchanged camera position during option changes, smooth transitions, reset/default restoration, canonical previews after inspection, price agreement, legacy Court configurations, saved sessions and refreshed account/cart/request previews. The isolated MySQL browser flow covers both templates through save/edit/Save as New, cart submission, revisions, quotes, payment verification and fulfillment. Court's editor and material checks are included.

Remaining source limitations are the combined sole, linked panel geometry, low-poly contours and raised heel/side accents. Street's flat-colored source material does not have Court's photographed surface detail. Additional branding and charms remain disabled without a calibrated attachment map.

## Entry points and workflow

Design It Yourself now lists VELTRA Court (`101`, `white-court`) and VELTRA Street (`102`, `veltra-street`). Both use the existing editor, review screen, cart, My Orders, and admin request detail. Each submitted request includes a complete immutable configuration, template identity, size, pair quantity, authoritative pricing estimate, component labels, accessories, and a private rendered preview.

The shared runtime catalog is `assets/models/studio-catalog.json`. JavaScript and `classes/StudioCatalog.php` read this same file. Template-specific geometry, sizes, defaults, enabled options, and prices are resolved from it. Court identifiers, its configuration version, historical paid matte option, accessory migration, and saved-browser design recovery are retained.

**Street's base price is provisional: PHP 2,400 per pair (`basePriceCentavos: 240000`).** Confirm it with the business and change that value in template 102's catalog entry. Existing saved/order snapshots retain their estimates; editable carts and submissions use the current catalog. Quotes remain the final amount approved through the existing review workflow. Sizes 36–44 reuse the current supported choices; the existing foot-length chart remains illustrative.

## Database and security

Apply migrations 012–017 from the existing request/catalog/checkout implementation, then apply `database/migrations/018_studio_saved_designs.sql`. Migration 018 has been applied to the current local application database.

Signed-in saves use `controllers/studio_designs.php` and `studio_saved_designs`. Both reads and writes enforce the current PHP session's owner. Writes require CSRF. Save as New creates a new UUID; saving an existing design keeps its original template. Clearing browser storage no longer loses account saves. Previous browser-only Court saves are still listed and are copied into MySQL when saved again. Guest designs and unsaved working sessions remain local to that browser.

Cart submission validates every component, allowed color/material/pattern, tone, size, quantity, accessory and preview on the server. Client prices and descriptive labels are ignored. Requests use the existing transactional, idempotent submission keys, private image access, quotes and history. Production still requires verified payment. Street requests do not require customer-owned shoe receipt/inspection.

## Supplied model and preparation

The archive contained only `source/snicker.glb`: one high-top sneaker, 17 mesh primitives, no image textures, no animation, and material colors/factors embedded in glTF. There was no license, copyright notice, or author information in the archive or glTF metadata. Its usage rights remain unverified; retain the original download's license/attribution information before publishing it.

The supplied geometry is retained under `tools/model-sources/stylized-sneaker.glb`. The prepared `assets/models/veltra-street-v2.glb` contains 18,516 triangles, 12 editable meshes, UVs, normals and computed tangents; size is 739,600 bytes. No network model/texture dependencies or decoder are needed. Preparation bakes source transforms, corrects the source's negative-scale winding, normalizes length to 3 viewer units, aligns the toe to +Z, and adopts Court's lateral-side convention. No source faces are removed. The opposite foot uses the existing geometry mirror, including corrected winding, normals and tangent handedness; both rendered feet retain positive transforms and share each component's material.

| Editable part | Supplied mesh names (normalized by GLTFLoader) |
| --- | --- |
| Upper body | corps008 |
| Toe overlay | corps010 |
| Collar panel | corps011 |
| Tongue | int004 |
| Heel overlay | arriere006 |
| Ankle strap | arriere008, corps012 |
| Laces | Plane004 |
| Lace facing | Cube004 |
| Sole | bas002 |
| Strap hardware | int005, Circle002, Cube007, Plane005 |
| Side accents | yb002 (yk002 lower accent omitted in v3) |
| Heel badge | DB002 |

Street's earlier starting configuration used **Original color** on every part. New designs now use the coordinated neutral defaults described above. Original color still preserves the supplied material color, while palette colors explicitly replace that tint. The existing materials/patterns are available on supported panels; rubber and hardware use the same restricted choices as Court. Untextured Street upgrades use neutral construction and shared weave/grain detail rather than Court's stitched texture atlas. Auto contrast uses the selected part's actual original color.

The sole's sidewall and outsole are one mesh and change together. Some panels/interior surfaces and strap pieces are also continuous and are labeled accordingly. The supplied raised side/heel accents are preserved. Street's strap and hardware arrangement has no calibrated, unobstructed attachment map; added tongue logos and charms are hidden. Court's supported branding and charms remain available.

Rebuild assets and the template's geometry metadata without changing configured prices/sizes:

```sh
node tools/prepare-street.cjs
node tools/capture-template.cjs veltra-street
```

## Verification

Focused unit checks cover both template identities, server/client price agreement, disallowed choices, template isolation, legacy Court migration, independent save/copy/session/cart snapshots, geometry winding/UV/tangent mirroring and once-per-pair pricing.

Browser checks exercise both template cards, every Street component, materials/pattern rendering, original-color restoration, both feet and camera presets at desktop/mobile sizes, refresh/reset, account save/edit/Save as New after clearing local cache, authenticated cart submission, request images, revisions, quotes, payment verification and fulfillment. Account and attachment isolation, CSRF rejection and repeated submission are included. Rendered evidence is retained in `artifacts/street-review/` and `artifacts/template-review/`.

```sh
node --test tests/street-handedness.test.cjs tests/multi-template.test.cjs tests/studio.test.cjs tests/studio-pair.test.cjs tests/studio-surfaces.test.cjs tests/accessories.test.cjs tests/workspace-session.test.cjs
node --test --test-concurrency=1 tests/street-render-browser.test.cjs tests/template-selection.test.cjs tests/studio-browser.test.cjs tests/custom-request-browser.test.cjs
```

Browser checks use the project's existing Playwright/Edge setup. The request workflow test creates and removes its own MySQL database; it does not submit sample orders into the application database.
