# VELTRA

VELTRA: Custom Shoe Order Management System. See [rebranding and compatibility notes](docs/REBRAND.md) for the official logo assets and retained technical identifiers.

Custom Shoe Order Management System with a PHP storefront and interactive Three.js shoe customizer.

## Run

From the project root:

```sh
php -S localhost:8080 -t . tools/dev-router.php
```

Open `http://localhost:8080/index.php?page=shop` for the MySQL-backed shop or `http://localhost:8080/index.php?page=customize&template=white-court` for the browser-based 3D studio. The landing page is `index.php`.

Start with the [current installation, migration, security and production acceptance guide](docs/PRODUCTION_READINESS.md). It supersedes older manual migration instructions below. Database credentials and APP_KEY must be configured privately; there are no hardcoded credential fallbacks.

The six former root storefront wrappers have been removed; use the query routes above. Existing authenticated pages remain under `views/customer/`; login and registration remain under `views/auth/`. The shop and product pages use the configured MySQL catalog for both public and signed-in views.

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

Run `npm ci` to install the locked test dependencies. `npm run test:core` runs the server workflow checks without browser automation. Browser tests use headless Microsoft Edge with the project-local Playwright package described in the [studio guide](docs/STUDIO_SETUP.md). PHP must be installed; `PHP_BINARY` can select its executable. Tests use temporary loopback PHP servers; the SQL test creates its own isolated MySQL instance.

For subdirectory hosting, keep the project beneath the web document root and open its existing PHP URLs with that directory prefix. `config/paths.php` detects the prefix, or `APP_BASE_URL` can explicitly provide it. Root and subdirectory regression checks cover both automatic and configured paths.

See the [product guide](docs/PRODUCT_SETUP.md), [Google sign-in setup](docs/GOOGLE_AUTH_SETUP.md), [password reset setup](docs/PASSWORD_RESET_SETUP.md), [folder migration record](docs/STRUCTURE.md), and [public routing guide](docs/ROUTING.md). Earlier maintenance records: [source cleanup](docs/CLEANUP.md) and [PHP page migration](docs/PHP_MIGRATION.md).

## Customize Your Pair

Open Shop → **Customize your pair**, or choose **Customize This Pair** from a product page. Requests, attachments, quotes, and status history are stored in MySQL. The optional 3D editor keeps its existing workflow.

For a local database that already has the account tables, load `database/schema.sql` only if it has none of the five catalog tables (`products`, `product_colors`, `sizes`, `product_variants`, and `product_images`). Then apply `database/migrations/012_custom_design_requests.sql` and `database/migrations/013_user_roles.sql` in that order. Migration 012 expects signed `INT` account IDs. Migration 013 copies existing admin assignments into `users.role` and defaults other accounts to `customer`. Database connection overrides are `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`.

Grant access to a designated existing VELTRA account in MySQL using its account email.

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'designated-admin@example.com';
```

Sign in to that account to open the [admin dashboard](views/admin/customization-requests.php?view=dashboard). The sidebar includes Customization Requests, Payment Verification, Production, and Fulfillment. Each list opens the same request detail with the actions available for its current status. Stripe payment guidance is supplied automatically. For customer-owned pairs, enter shipping or drop-off instructions when sending a quote. Confirm receipt and inspection before starting work on a customer-owned pair.

## Shop catalog

Apply `database/migrations/014_manage_catalog.sql` after the earlier migrations to enable product management. It publishes Form One Low, Studio High, and Ease Slip from the existing seed and hides the sample placeholder styles. The **Products** item in the admin sidebar manages descriptions, prices, badges, cover photos, visibility, and inventory by color and size. Add colors, sizes, photos and their initial quantities during product setup; use Inventory for subsequent Stock In/Stock Out. The custom design request selector uses published products with available sizes.

## Ready-to-wear checkout

Install or upgrade using the tracked migration commands in the production guide. Customer payment choices are credit/debit card and delivery COD. Selecting Card opens Stripe's secure fields inside checkout; Pay now prepares and pays the order. COD uses Place order and requires configured delivery. Configure both Stripe test keys in .env; see the [Stripe setup guide](docs/STRIPE_SETUP.md). GCash and customer proof uploads are not offered. Historical records remain readable. Pending card payments must be closed before cancellation; cancelling a COD order releases reserved stock.

Run `node --test tests/custom-request-browser.test.cjs` with the browser test dependencies described above. The test copies the account table definition into a temporary MySQL database, exercises both request paths, and removes that database afterward. The test connection needs permission to create and drop that temporary database.

## Design It Yourself templates

VELTRA Court and VELTRA Street share a template-aware editor and the catalog in `assets/models/studio-catalog.json`. Tracked migrations include complete studio snapshots and account-owned saved designs. Street's configurable PHP 2,400 base price is provisional. See the [Street template handover](docs/STREET_TEMPLATE.md) for model provenance, geometry limitations, maintenance and verification.

## Simplified project workflow

3D designs use server-calculated fixed checkout totals, payment, production, QC and fulfillment; they do not use quotes. Reference uploads retain admin review, quote and customer acceptance. Customer-owned shoes additionally require receipt and inspection before production. Ready-to-wear prepaid and COD orders retain their separate payment and stock rules. Older unpaid studio submissions remain recoverable through checkout; accepted and paid historical records keep their snapshots. See the [current deployment and verification guide](docs/PRODUCTION_READINESS.md) for release checks.

Current roles and workflows: [Customer and Admin](docs/TWO_ROLE_MODEL.md). Apply tracked migration 027 when upgrading; restricted legacy staff become Customers, with historical records preserved.

Current order, reservation, collection and external-refund rules: [Order workflow](docs/ORDER_WORKFLOW.md). Apply tracked migration 029 when upgrading.
