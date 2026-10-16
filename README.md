# VELTRA

VELTRA: Custom Shoe Order Management System. See [rebranding and compatibility notes](docs/REBRAND.md) for the official logo assets and retained technical identifiers.

Custom Shoe Order Management System with a PHP storefront and interactive Three.js shoe customizer.

## Run

From the project root:

```sh
php -S localhost:8080 -t .
```

Open `http://localhost:8080/index.php?page=shop` or `http://localhost:8080/index.php?page=customize&template=white-court`. These public mock pages use browser persistence and do not require a database login. The landing page is `index.php`.

The six former root storefront wrappers have been removed; use the query routes above. Existing authenticated pages remain under `views/customer/`; login and registration remain under `views/auth/`. They use the existing database/session configuration and local environment settings. Public storefront entries do not load the database-connected `autoload.php`.

## Where files belong

| Location | Responsibility |
| --- | --- |
| Root `index.php` | Allowlisted public router; default landing page and `?page=...` routes |
| `views/storefront/` | Public page implementations, loaded by the index router |
| `views/customer/`, `views/auth/`, `views/layouts/` | Existing authenticated pages, components and shared layouts |
| `controllers/`, `classes/`, `config/` | Request handlers, application classes and configuration |
| `src/css/`, `src/js/` | Styles and browser code; `storefront.css` is public, `shop.css` is scoped to the customer layout |
| `assets/`, `images/`, `src/images/` | Existing model/material/product/brand assets; paths stay compatible with loaders and SQL records |
| `database/` | Proposed catalog schema and ordered migrations |
| `docs/` | Detailed setup and maintenance records |
| `tests/`, `tools/` | Regression checks, PHP test server, model/material preparation and capture tooling |
| `artifacts/` | Retained visual review evidence |
| `vendor/`, `src/vendor/` | Composer and local browser dependencies; preserve their original structure |

`autoload.php`, Composer manifests, `.gitignore`, and the local `.env` stay at the root. Keep environment values local. Do not apply the proposed `database/schema.sql` over an existing application database.

## Verify

```sh
node --test --test-concurrency=1 tests/*.test.cjs
node tests/studio-smoke.cjs
```

Browser tests use headless Microsoft Edge and temporary Playwright/linkedom packages described in the [studio guide](docs/STUDIO_SETUP.md). PHP must be installed; `PHP_BINARY` can select its executable. Tests use temporary loopback PHP servers; the SQL test creates its own isolated MySQL instance.

For subdirectory hosting, keep the project beneath the web document root and open its existing PHP URLs with that directory prefix. `config/paths.php` detects the prefix, or `APP_BASE_URL` can explicitly provide it. Root and subdirectory regression checks cover both automatic and configured paths.

See the [product guide](docs/PRODUCT_SETUP.md), [Google sign-in setup](docs/GOOGLE_AUTH_SETUP.md), [password reset setup](docs/PASSWORD_RESET_SETUP.md), [folder migration record](docs/STRUCTURE.md), and [public routing guide](docs/ROUTING.md). Earlier maintenance records: [source cleanup](docs/CLEANUP.md) and [PHP page migration](docs/PHP_MIGRATION.md).
