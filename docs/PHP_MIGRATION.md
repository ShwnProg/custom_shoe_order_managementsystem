# PHP application-page migration - 2026-10-16

Historical migration record: the later [public routing migration](ROUTING.md) replaces the six root storefront wrappers with `index.php?page=...`. Current URLs and the final root structure are documented there.

Paths and commands in this guide are relative to the project root unless stated otherwise.

Git was clean before this migration. All project-owned HTML/HTM files were inventoried; vendor/dependency files were excluded. No credentials, persistent data, SQL records, uploads, models, Blender sources, textures, component IDs, prices, or option mappings were changed.

## Page audit and replacements

| Removed path | PHP replacement | Existing authenticated equivalent |
| --- | --- | --- |
| `shop.html` | `shop.php` | `views/customer/collection.php` |
| `product.html` | `product.php` | `views/customer/product.php` |
| `templates.html` | `templates.php` | `views/customer/templates.php` |
| `customize.html` | `customize.php` | `views/customer/customize.php` |
| `saved-designs.html` | `saved-designs.php` | `views/customer/saved.php` |
| `cart.html` | `cart.php` | `views/customer/cart.php` |
| `views/customer/components/product-content.html` | `views/customer/components/product-content.php` | Now required directly by both product entries |
| `artifacts/surface-review/index.html` | `artifacts/surface-review/index.php` | Documentation gallery, not an application route |

The public mock storefront remains accessible without database authentication, as before. Its six PHP entry points preserve the original headers, layout, mock data and browser persistence. Existing authenticated customer routes keep their session guards, customer layout, account/order integrations and legacy draft handling. These boundaries are intentional: converting a public preview to PHP does not make it a customer login route.

The only duplicated product body was removed: public and authenticated entries now require the same PHP partial, supplying their appropriate Shop URL. Other application pages retain their existing layout differences. The review gallery and its images remain available through PHP. No project-owned HTML/HTM files remain.

## Dependencies and navigation

- `src/js/product.js` and `src/js/studio/ui.js` now generate PHP destinations for all public navigation; authenticated destinations stay unchanged.
- Public Shop links to orders, profile and saved designs now resolve to existing PHP routes. Search submits to `shop.php`. Ready-pair forms use GET destinations on `product.php`, preserving selection-before-cart behavior and providing a valid non-JavaScript destination.
- `src/css/storefront.css` (relocated from root `shop.css`) remains the public storefront stylesheet; `src/css/shop.css` remains the scoped authenticated stylesheet. Their header/global rules differ. Product, studio and workspace CSS/JS, images, local Three.js and all model/material assets are still used by the PHP replacements. No supporting asset was confirmed obsolete solely because HTML entry points were removed.
- Mock repositories, storage keys, pricing and immutable snapshots are unchanged. No database authentication or live persistence was added to public pages.

## Preview and tests

Run `php -S localhost:8080 -t .` at the project root, then open `http://localhost:8080/shop.php` or `http://localhost:8080/customize.php?template=white-court`. Static-only servers and file URLs are no longer supported application previews.

`tools/php-server.cjs` starts/stops an isolated loopback PHP server for tests and captures. `PHP_BINARY` overrides its executable. All three existing browser suites, the standalone studio smoke check, and `tools/capture_surfaces.cjs` now use it. Product DOM fixtures are rendered by PHP rather than read from an HTML duplicate. The old smoke test's pre-existing premature button access was corrected with a readiness wait and assertions.

`tests/php-routes.test.cjs` additionally verifies PHP page responses, navigation/form destinations, saved-design resume links, the restored viewer, cart totals/snapshots, the documentation gallery and public auth routes. Its remaining HTML suffix is an intentional filesystem-absence assertion, not a page dependency. PHP's development server may fall back to `index.php` for unknown paths; no new routing policy was introduced.

Browser tests write screenshots to the temporary test directory. To verify capture tooling without overwriting tracked review evidence, set `SOLEFORM_CAPTURE_OUTPUT` to a temporary directory before `node tools/capture_surfaces.cjs after`. Setup documents use PHP commands and routes.

## Recovery

All eight removed files were backed up before modification/deletion to `C:\Users\ADMINI~1\AppData\Local\Temp\soleform-php-migration-20261016-1792080122265`. The backup's `manifest.json` records relative paths, lengths and SHA-256 hashes. Each original was checked against its backup hash before deletion. Git also retains the previous versions.

## Verification and limits

Before removing HTML, all six PHP replacements were opened through a PHP server at 1366x768 and 390x844. Their measured page/gallery/viewer/tray dimensions exactly matched the corresponding HTML baseline, with no horizontal overflow, missing local assets or page errors. Screenshots were captured outside the project and the mobile customizer was visually inspected. Product DOM tests and template-to-customizer navigation passed before removal. All 73 non-vendor PHP files pass syntax checks.

Final results: all 22 existing tests passed after migration, including PHP-served desktop/tablet/mobile product and 3D customizer browser suites, pair geometry, material pixel/contrast checks, pricing, saved-state migration/restoration, review/cart snapshots, and isolated MySQL migration checks. The additional PHP route/saved-design/cart test passed on its focused rerun, and `node tests/studio-smoke.cjs` passed. During the first run the new route test incorrectly expected unknown HTML URLs to return 404; PHP's existing index fallback returns 200. The assertion was corrected to verify that retired files are absent, then rerun successfully. No application regression was found.

The capture tool completed through PHP with its output directed outside the project. Separate PHP browser checks visited 13 existing public/protected routes: four public routes returned 200 and nine protected/redirecting customer routes reached login, without local missing-file responses. The source scan checked 235 literal asset references and found no missing required assets. The retained analysis script's diagnostic JSON path is intentionally an output it regenerates, not an input dependency. Remaining HTML filename references are only this removal audit and the filesystem-absence assertion; vendor files were untouched. `git diff --check` passed. Existing Node module-type warnings remain unrelated to this migration.

The pre-existing `/custom-request` own-pair upload link has no implementation in this project; it was retained rather than redirected to an unrelated workflow. Existing authenticated workflows were not bypassed for testing. Account/order/admin/payment behavior beyond public routes and session-guard redirects remains outside the public mock tests. PHP/MySQL integration remains prepared through unchanged schemas/migrations and repository boundaries.
