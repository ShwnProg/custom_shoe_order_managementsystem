# Folder organization - 2026-10-16

Historical migration record: the later [public routing migration](ROUTING.md) replaces the six root storefront wrappers with `index.php?page=...`. Current URLs and the final root structure are documented there.

Git was clean before changes. The existing 23-test suite passed before any moves. Desktop/mobile baseline screenshots and measurements were captured outside the application.

## Before and after

Before (relevant root files):

```text
root/
  index.php, shop.php, product.php, templates.php,
  customize.php, saved-designs.php, cart.php    # full page bodies
  shop.css
  schema.sql
  CLEANUP.md, PHP_MIGRATION.md, PRODUCT_SETUP.md, STUDIO_SETUP.md,
  GOOGLE_AUTH_SETUP.md, PASSWORD_RESET_SETUP.md
  autoload.php, composer.json, composer.lock, .env, .gitignore
  assets/, images/, src/, views/, controllers/, classes/, config/,
  database/, tests/, tools/, artifacts/, vendor/
```

After:

```text
root/
  README.md
  index.php, shop.php, product.php, templates.php,
  customize.php, saved-designs.php, cart.php    # stable thin entry points
  autoload.php, composer.json, composer.lock, .env, .gitignore
  docs/
    STRUCTURE.md, CLEANUP.md, PHP_MIGRATION.md,
    PRODUCT_SETUP.md, STUDIO_SETUP.md,
    GOOGLE_AUTH_SETUP.md, PASSWORD_RESET_SETUP.md
  database/
    schema.sql
    migrations/                              # unchanged historical SQL
  views/
    storefront/                              # seven public page bodies
    customer/, auth/, layouts/               # existing routes unchanged
  src/
    css/storefront.css                       # former root shop.css
    css/shop.css                             # existing customer stylesheet
    css/, js/, images/, vendor/
  assets/, images/, controllers/, classes/, config/,
  tests/, tools/, artifacts/, vendor/         # existing responsibilities
```

Root file count falls from 20 to 13. Required public URLs and bootstrap/manifests remain accessible without rewriting rules or a new document root.

## Move map and dependency checks

| Original | Destination | Purpose, references and compatibility |
| --- | --- | --- |
| `index.php` body | `views/storefront/index.php` | Landing markup moved; root index requires it. Path helper uses the new filesystem location. Existing `app_url()` URLs stay unchanged. |
| `shop.php` body | `views/storefront/shop.php` | Public catalog body moved; root URL, forms and relative browser links stay stable. Stylesheet points to `src/css/storefront.css`. |
| `product.php` body | `views/storefront/product.php` | Root URL stays stable. Shared product partial is required relative to its new filesystem location; both public and authenticated product entries still share one body. |
| `templates.php` body | `views/storefront/templates.php` | Public template entry remains at root; shared JS imports and data-driven model paths are unchanged. |
| `customize.php` body | `views/storefront/customize.php` | Same public URL and persistence origin/path; root entry does not add database/auth requirements. |
| `saved-designs.php` body | `views/storefront/saved-designs.php` | Same saved-design URL and storage keys; navigation and restored previews unchanged. |
| `cart.php` body | `views/storefront/cart.php` | Same public cart URL and immutable snapshots. |
| `shop.css` | `src/css/storefront.css` | Byte-identical stylesheet. All six public consumers updated. No CSS URLs/imports needed rebasing. Scoped customer `src/css/shop.css` remains distinct. |
| `schema.sql` | `database/schema.sql` | Byte-identical proposed catalog schema. Updated product/isolated SQL test readers and setup instructions. No SQL statements or historical migrations changed. |
| `CLEANUP.md` | `docs/CLEANUP.md` | Historical source-cleanup record; linked from README and kept with other maintenance records. |
| `PHP_MIGRATION.md` | `docs/PHP_MIGRATION.md` | Historical entry migration, updated with current stylesheet location; earlier root names remain where they identify historical moves. |
| `PRODUCT_SETUP.md` | `docs/PRODUCT_SETUP.md` | Product setup; current schema path updated. Commands still run from project root. |
| `STUDIO_SETUP.md` | `docs/STUDIO_SETUP.md` | Studio, SQL and asset-preparation guidance; commands remain project-root relative. |
| `GOOGLE_AUTH_SETUP.md` | `docs/GOOGLE_AUTH_SETUP.md` | Existing authentication setup; no handler/config change. |
| `PASSWORD_RESET_SETUP.md` | `docs/PASSWORD_RESET_SETUP.md` | Existing mail/reset setup; no handler/config change. |

Every public implementation uses `__DIR__` for PHP dependencies and is loaded by its explicit root entry. Direct implementation URLs return 404 to avoid a second page URL with incorrectly resolved relative assets. There is no generic dynamic include or request-selected filename.

The shared path helper, autoloading, authenticated routes, JavaScript imports, model/texture loaders, CSS contents, asset directories, IDs, pricing, browser persistence and SQL asset paths were inspected and retained. No framework, build system, document-root migration, dependency update or visual redesign was introduced.

## Recovery

Backup: `C:\Users\ADMINI~1\AppData\Local\Temp\soleform-structure-20261016-1792081111073`.

The backup contains the 15 original move candidates plus the three existing test/tool files that needed edits. `manifest.json` records paths, byte lengths and SHA-256 hashes; copies and original hashes were verified before moving. `move-plan.json` records destinations and compatibility. Git also retains the originals. No environment file, persistent data, upload, payment proof or external Blender source was copied or modified.

## Verification

Post-move verification completed:

- `node --test --test-concurrency=1 tests/*.test.cjs`: **24/24 passed**, compared with 23/23 before moves. Includes actual PHP-served product/customizer browser checks, mirrored pair geometry, material/pattern rendering, pricing, saved-design restoration, review/cart snapshots, and isolated MySQL migration/constraint checks using `database/schema.sql`. The live application database was not migrated.
- New subdirectory browser test passed with automatic prefix detection and explicit `APP_BASE_URL`, using desktop and mobile widths. It exercises Shop-to-product and template-to-customizer navigation, selections, pricing, Save/Continue Design, review, captured pair previews, cart, all nine protected/redirecting customer routes, direct implementation URL guards, and exact casing of requested local paths. The PHP helper's default root-serving behavior remains unchanged.
- `node tests/studio-smoke.cjs` passed. `tools/capture_surfaces.cjs after` completed with `SOLEFORM_CAPTURE_OUTPUT` directed to `%TEMP%/soleform-structure-capture`, leaving tracked evidence untouched.
- All **80 non-vendor PHP files** pass syntax checks. Changed test/tool JavaScript passes syntax checks.
- All six storefront layouts exactly match baseline measurements at 1366x768 and 390x844, without overflow, missing local assets or page errors. Product/browser suites additionally cover tablet/mobile and scrolled sticky-gallery boundaries. Mobile pair and scrolled desktop product screenshots were visually inspected. Comparison screenshots are under `%TEMP%/soleform-structure-visual`.
- A source scan checked **238 literal asset references** with no missing required assets or case mismatches. Local Markdown links resolve. Old root schema/style names remain only in reviewed historical move records or references to the separate active customer stylesheet. The analysis script's missing diagnostic JSON is intentionally a regeneratable output, not an input.
- `git diff --check` passed, and the final diff was reviewed. The schema and public stylesheet were separately verified byte-identical to their backups. Root file count is 13.

No new test failures remain. Existing Node module-type warnings from the vendored Three.js import remain unchanged; dependency contents were not modified. Setup guides also no longer instruct copying an absent `.env.example`; local environment contents were never read or changed for this migration.

Existing limitations: `/custom-request` is a pre-existing unimplemented own-pair upload link. Authenticated account/order/admin/payment workflows require the existing application/session data and are not bypassed for testing. Historical setup and cleanup claims describe their original runs; current structure is documented here. Original sources, both GLBs, mappings, historical material assets and review evidence are retained for runtime, regeneration and integration compatibility.
