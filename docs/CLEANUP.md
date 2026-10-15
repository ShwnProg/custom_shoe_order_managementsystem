# Source cleanup - 2026-10-15

Paths and commands in this guide are relative to the project root unless stated otherwise.

This records the earlier conservative cleanup. The later PHP-only page migration supersedes the decision below to retain standalone HTML entry points; see [PHP_MIGRATION.md](PHP_MIGRATION.md) for replacements, removals, and verification.

Git was clean before inspection. No application code, routes, dependency versions, persistent data, credentials, SQL, model geometry, or source assets were changed.

## Removed outputs

| Path | Evidence |
| --- | --- |
| `assets/models/diagnostic-inner.png` | Output-only diagnostic render from `tools/diagnose_regions.py`; no runtime, test, SQL, or regeneration input references. |
| `assets/models/diagnostic-outer.png` | Same output-only diagnostic, generated from the retained V1 model. |
| `assets/models/diagnostic-top.png` | Same output-only diagnostic, generated from the retained V1 model. |
| `assets/models/region-analysis.json` | Output-only connected-surface report from `tools/analyze_regions.py`. Export recalculates connectivity directly from V1 geometry and does not read this report. |
| `assets/models/shoe-inspection.json` | Output-only report from `tools/inspect_shoe.py`. Neither exporter nor runtime reads it; the source, preparation scripts, and component mapping records are retained. |

Five files total: 3,874,355 bytes. Checked full-project references, PHP routes/includes, HTML/CSS paths, dynamic JS loaders, scripts, mock data, SQL asset records, tests, and setup documentation. References to these names only write reports/renders; the former setup statement that diagnostics were supplied was updated with regeneration instructions.

All five files were copied outside the application to `C:\Users\ADMINI~1\AppData\Local\Temp\soleform-cleanup-20261015-235235` before deletion. `manifest.json` records relative paths, byte counts, and SHA-256 hashes; each backup hash was verified. Restore by copying the listed files back to their original relative paths. Git also retains their previous versions.

## Retained after review

- All static HTML entry points: documented prototype flow, shared scripts/styles, navigation, and browser tests.
- Both GLB versions and component mappings: V1 is an export input and legacy catalog asset; V2 is the active model. Original Blender source outside this project was untouched.
- Old material maps and placeholders: historical SQL seeds and dynamic material filenames still reference them.
- `source-packed.png` and small legacy pattern thumbnails: no definite active consumer was established, but source/provenance or external integration use is uncertain. Kept conservatively.
- `artifacts/surface-review`: documented visual evidence, including pre-change renders that cannot be recreated from the current renderer alone; current tray screenshots are also browser-test outputs.
- `tests/studio-smoke.cjs`: retains a focused template-to-customizer navigation check despite overlap with the larger browser suite.
- Existing PHP components, sample data, schemas/migrations, vendor dependencies, and preparation tools: preserved for current routes and future integration.

## Verification

Before cleanup: 22/22 existing tests passed, including headless Edge product/customizer checks and isolated MySQL migration checks. All 65 non-vendor PHP files passed syntax checks. A scan of 233 literal model/material/image/script/style references found no missing files.

After cleanup: the same 22/22 tests passed, with no baseline suite failures or new regressions. Headless Edge verified responsive product pages, the interactive matching pair, all supported finish/pattern combinations, component selection, camera presets, pricing, saved-design restoration, review, and cart snapshots. All 65 PHP files still pass syntax checks. The 233-reference scan has no missing required assets; the intentionally absent `region-analysis.json` is an output path that its retained generator creates.

Separate headless Edge checks against a temporary PHP server visited 13 routes before and after cleanup with identical results: four public pages return 200, and nine protected/redirecting customer routes reach the login page. No local 404 responses occurred. Authenticated account/order/admin workflows were not exercised. No live database migration was performed; SQL checks use an isolated temporary MySQL instance.

The optional standalone `node tests/studio-smoke.cjs` has a pre-existing timing error: it reads `.disabled` before the workspace button exists. The same failure was reproduced with all five original outputs temporarily restored, then those outputs were removed again after hash verification. A temporary copy outside the project using a null-safe readiness wait successfully navigated from the template card to the ready 3D workspace. The repository smoke script was retained unchanged. Existing Node module-type warnings also remain unchanged.

Browser tests regenerate two tracked tray screenshots. Their original Git bytes were restored after testing to avoid unrelated visual changes. The final source diff contains only the five output deletions, the regeneration note in `STUDIO_SETUP.md`, and this cleanup record.
