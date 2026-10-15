# Public storefront routing - 2026-10-16

`index.php` is the only public storefront entry point. It selects a fixed implementation file from an explicit allowlist. No request value is concatenated into an include path. Implementations stay under `views/storefront/` and retain direct-access guards.

## URL migration

| Removed public URL | Replacement |
| --- | --- |
| `shop.php` | `index.php?page=shop` |
| `product.php?slug=form-one-low` | `index.php?page=product&slug=form-one-low` |
| `templates.php` | `index.php?page=templates` |
| `customize.php?template=white-court` | `index.php?page=customize&template=white-court` |
| `saved-designs.php` | `index.php?page=saved-designs` |
| `cart.php` | `index.php?page=cart` |

`index.php` (or the directory root) still opens the landing page. Optional `page=home` also selects it. Slug, template, design, category, search and quantity parameters remain ordinary query parameters, separated with `&`.

The six old root wrappers are removed, not redirects or compatibility routes. Old bookmarks must use the new mapping. Unknown pages return a generic 404 with Shop/Home recovery links. Missing file URLs also return 404 when PHP's development server falls back to index.php. No rewriting rules, framework or new document root are required.

Existing authenticated `views/customer/*.php`, auth pages and controllers keep their existing URLs and guards. Public pages require only the path helper, never the database-connected `autoload.php`.

## Final root

```text
root/
  index.php             # public allowlist controller
  autoload.php          # existing authenticated/bootstrap dependency
  composer.json
  composer.lock
  README.md
  .env                  # existing local environment, untouched
  .gitignore
  views/storefront/     # page bodies and generic 404 view
  views/customer/, views/auth/, views/layouts/
  config/, controllers/, classes/
  src/, assets/, images/, database/, docs/, tests/, tools/, artifacts/, vendor/
```

There are seven root files, reduced from thirteen immediately before this routing migration. The previous folder reorganization remains intact.

## Dependency migration

- `config/paths.php` adds the database-free `storefront_url()` helper. It uses `app_url()`, reserves the `page` key, omits null parameters and encodes additional query values with RFC 3986 rules.
- Public PHP links use this helper. JavaScript-generated URLs use `URL` and `URLSearchParams`; authenticated destinations stay unchanged.
- Search and ready-pair forms submit GET requests to `index.php` with hidden `page` fields, so browser form submission cannot discard the route. Product forms retain slug/product ID/quantity. Search retains its category and query text. Category links preserve search terms.
- Shop filters update query values without dropping the route, so reloading/bookmarking a filtered page restores the same state. Existing customer Shop filtering also retains its own pathname.
- Browser tests, PHP-rendered DOM fixtures, the navigation smoke test, captures and current setup commands now use query routes. Historical migration records retain old filenames only as reviewed audit evidence.
- UI, stylesheet contents, models, textures, mappings, IDs, prices, persistence keys, saved configuration formats and cart snapshots are unchanged.

## Recovery and existing work

The earlier folder cleanup was uncommitted when this task started. Its existing modified/deleted/untracked files were preserved; no Git reset, restore or staging operation was used.

Before changes, 34 current files were copied and verified outside the application at `C:\Users\ADMINI~1\AppData\Local\Temp\soleform-routing-20261016-1792081968701`. The backup includes the six then-modified wrappers, index, path helper, untracked storefront bodies, affected JavaScript, tests, tools, README and current documentation. `manifest.json` records SHA-256 hashes and sizes; `initial-git-status.txt` captures the prior worktree state. Each wrapper was checked against its backup hash before deletion. No environment contents or persistent records were backed up or changed.

## Verification

Baseline: all 24 existing tests passed before routing changes. Six storefront pages were captured through PHP at desktop/mobile widths before migration.

Post-migration verification:

- `node --test --test-concurrency=1 tests/*.test.cjs`: **25/25 passed**, compared with 24/24 before changes. All current tests were run after deleting the wrappers.
- Actual PHP-served Edge checks cover all six public routes, default landing, matching shoe geometry, synchronized and independent component appearances, camera framing, all supported finish/pattern combinations, pricing, saved-design restoration/bookmarks, review, cart snapshots and responsive product/gallery behavior.
- New routing regression passed at root and subdirectory URLs: GET search/product forms without JavaScript, reserved characters in query values, category/search retention, JS filtering/reload, invalid and array-valued routes, traversal attempts, safe 404 recovery, retired URL rejection and default directory landing.
- Subdirectory regression passed with automatic base detection and explicit `APP_BASE_URL`, at desktop/mobile widths. Existing customer session-guard redirects and direct implementation access guards remain valid.
- `node tests/studio-smoke.cjs` passed. `tools/capture_surfaces.cjs after` completed with output under `%TEMP%/soleform-routing-capture`, preserving tracked review evidence.
- All **75 non-vendor PHP files** passed syntax checks. Changed JavaScript/test files passed syntax checks. `git diff --check` passed.
- Six storefront layouts match baseline dimensions at 1366x768 and 390x844, without horizontal overflow, missing local assets or page errors. Tablet/mobile and scrolled gallery behavior passed existing product/browser checks. The mobile pair screenshot was visually inspected. Comparison captures are under `%TEMP%/soleform-routing-visual`.
- A source audit checked **241 literal asset references** with no missing required assets or casing mismatches; all local documentation links resolve. No project-owned HTML/HTM files remain. The analysis script's absent diagnostic JSON remains an intentional output-only reference. Remaining old PHP names are fixed implementation files, unchanged authenticated routes, reviewed historical mappings or intentional absence/404 test inputs.

No new failures remain. Existing Node module-type warnings from vendored Three.js are unchanged. SQL checks used their own temporary MySQL instance; the application database and historical migrations were not modified.

Existing limits: logged-in account/order/admin/payment workflows are not bypassed or exercised by public mock tests. The pre-existing `/custom-request` link has no implementation; it now reaches the generic 404 when served through PHP's fallback. Database integration remains unchanged; migration tests use an isolated temporary database.
