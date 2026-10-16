# VELTRA tongue branding and charms

The VELTRA: Custom Shoe Order Management System keeps its existing PHP routes, shared workspace, monochrome square controls, save/review actions and mock repository boundaries. Template 101 (`white-court`, configuration version 2) supports Tongue Branding and Charms alongside the 11 surface parts. The designing toolbar has no logo.

## Artwork and controls

Tongue Branding offers VELTRA Icon and VELTRA Full Logo, with Black and White under Logo Color. Original Tongue is retained only for legacy designs using it. The official source `assets/brand/veltra-logo.png` already contains alpha transparency; no background removal or invented replacement mark is needed.

The artwork canvas starts transparent. White ink uses source-in compositing, preserving the original alpha and negative space. There is no fabric rectangle or added border/stitching. A dense surface grid sampled from the actual tongue carries an alpha-tested, transparent decal 0.0012 model units above that surface with depth writing disabled and polygon offset. The tongue mesh keeps its opaque independent material, color and texture. Mirrored anatomy reverses U so full lettering reads correctly on both shoes. Product-option previews use a neutral scene background separate from the transparent texture.

## Attachment geometry

`assets/models/court-attachments-v2.json` stores the actual outer top-eyelet center, raycast outer-upper rest path, pendant clearance, wire radius, link width and original lace-bar mount in localized right-foot coordinates. The preparation tool verifies the eyelet topology and samples the existing GLB. Each assembly belongs to its respective foot; left-foot positions reflect the anatomy while the upright pendant basis keeps the artwork readable from that shoe's outer side.

Icon and Loop hang from the outer eyelet using a small oval jump ring, two interlocking short links and a pendant bail. Connectors are closed 3D tubes, not sprites. The official extruded icon uses thin rear supports to join its separate strokes into one casting. Loop is an open torus with its bail above its circumference; there is no center graphic or rear mounting ring inside it. The stable resting pose follows gravity beside the outer panel and does not face the camera automatically. Lace Bar (lace-mounted) retains its separate transverse-lace attachment and rear loops.

Charms opens a wider outer three-quarter view. Tongue Branding uses a wider elevated view of both tongues. Desktop and narrow-screen framing account for pair width. The asset-review API `focusAttachment(foot, view)` provides deterministic side/three-quarter close-ups without changing configuration.

## Compatibility, persistence and prices

IDs remain 3100-3102 for logo, 3201-3202 for logo color, 3300-3303 for design and 3401-3402 for finish. Sections remain 1301 and 1302. Original Tongue and No Charm restore designs with no accessory fields. V1 accessory choices normalize on a copy to V2: the old white label (3201) means **black ink**; the old black label (3202) means **white ink**. Unknown versions/IDs are rejected. Reading or editing a saved design does not rewrite historical order or cart snapshots.

New saves and cart entries store `tongueLogoId`, `logoColorId`, `charmDesignId`, `charmFinishId`, `attachmentType` (`none`, `eyelet`, `lace`) and `assetVersion`. `labelTreatmentId` remains an equal-ID compatibility alias for existing clients/SQL kinds. Snapshots include the resolved color, attachment type, labels, selected IDs, artwork/model versions and per-pair surcharges. The workspace normalizes its baseline as well as its working copy, so opening a compatible legacy design does not manufacture unsaved changes. Explicit Save updates only the named design; cart copies and historical orders remain independent.

| Choice | Surcharge per matching pair |
| --- | ---: |
| Icon or Full Logo, Black or White | Included |
| No Charm | Included |
| VELTRA Icon | PHP 250 |
| Lace Bar (lace-mounted) | PHP 200 |
| Loop | PHP 150 |
| Brushed Silver or Matte Black | Included |

The base remains PHP 2,400 per pair. Each charm surcharge covers two matching accessories and is charged once per pair before quantity multiplication. Changing a charm replaces the surcharge; No Charm removes both assemblies and the surcharge. Prices remain editable prototype values in `accessory-data.js`; development pricing instructions do not appear in the customer tray.

Apply migration 010 after 009, then `011_transparent_branding_outer_eyelet_charms.sql`. Migration 011 updates only current catalog names, properties and mapping references. SQL compatibility kind `label_treatment` and all IDs/foreign keys remain stable. Existing configuration JSON, order snapshots and historical prices are untouched. The migrations are supplied for future PHP/MySQL integration; the application still uses its existing async mock repository. No live database is migrated automatically.

## Verification and visual evidence

```sh
node tools/prepare-accessories.cjs
node tools/capture-accessories.cjs
node --test --test-concurrency=1 tests/accessories.test.cjs tests/accessories-browser.test.cjs tests/accessory-geometry-browser.test.cjs tests/studio-sql.test.cjs
```

The capture tool renders the actual production viewer and attached geometry, including light/dark tongue artwork and right/left side/three-quarter eyelet views. Current screenshots are in `artifacts/accessory-correction-review/`. Thumbnails use the production texture/geometry helpers. Earlier V1 metadata is retained for compatibility reference.

Tests cover alpha pixels, opaque tongue materials, mirrored UVs, actual geometry clearance from the shoe/eyelets, both outer anchors, replacements and No Charm, each surcharge, saved restoration, immutable cart snapshots, unsupported versions, desktop and 390/320px controls, missing assets and JavaScript errors. SQL verification runs in its own temporary MySQL instance without accessing the application database.

## Compact accessory controls

The tray shares its heading, tabs, arrows, options row, summary and All Parts control with Color. Logo and charm previews are 52px square, with short names below; Logo Color reuses Black/White swatches and Finish uses small material samples. Prices appear once in the selected summary. Accessible names and summaries retain full option names, including Lace Bar (lace-mounted).

A shared 72px options row derives from the 52px preview, 4px gap and 16px label. The 32px summary accommodates the selected name/price plus the charm helper note. The tray follows natural content height, with no fixed oversized card/tray minimum. Narrow-screen Color swatches scroll horizontally with room for keyboard outlines. The 3D stage bounds, physical logo/charm sizes, IDs and configuration/pricing logic are unchanged.

[Before/after screenshots and measured landmarks](../artifacts/compact-controls/README.md) cover desktop, 390px and 320px. Run `node --test tests/compact-controls-browser.test.cjs` for layout/focus assertions, and the existing accessory/workspace tests for integration.
