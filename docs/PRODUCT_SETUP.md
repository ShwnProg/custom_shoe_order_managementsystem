# SOLEFORM product detail prototype

Paths and commands in this guide are relative to the project root unless stated otherwise.

From the project root, run the PHP development server:

    php -S localhost:8080 -t .

Open http://localhost:8080/index.php?page=shop or http://localhost:8080/index.php?page=product&slug=form-one-low . These public mock PHP pages need no database or login. A static-only server cannot execute their shared PHP includes. Missing or invalid slugs show a recovery page.

The authenticated shop at views/customer/collection.php now links to views/customer/product.php?slug=form-one-low . That entry reuses the customer layout, user profile and navigation, and retains the existing authentication requirements.

## Files and data

- index.php?page=product: public mock PHP route (implementation: views/storefront/product.php), reusing the Shop header and mobile navigation.
- views/customer/components/product-content.php: single PHP page body required by both public and authenticated entries; change this file once for both layouts.
- src/css/product.css: product-specific styling over the existing Shop styles.
- src/js/product-data.js: separate catalog and async repository functions; IDs match database/schema.sql.
- src/js/product.js: gallery, selection, stock validation, dialogs, cart and prototype summary.
- database/schema.sql: proposed MySQL 8 schema and matching sample records. Import only into a new empty database; existing application tables require a reviewed migration.

Form One Low uses the existing side photo plus AI-generated sample front and rear views for all three colorways. The page labels generated previews as sample imagery. The asset and exact built-in tool prompt are documented in images/products/GENERATION.md. Other real styles reuse their supplied photos with labeled toe and heel crops; their additional colorways show a labeled placeholder until matching photography is supplied. Styles 4-6 retain the Shop's placeholder names. All stock, materials and measurements are illustrative. Replace sample delivery and return wording with approved policy before launch.

## PHP/MySQL integration

Replace the async mock repository bodies with fetch calls to PHP JSON endpoints, returning the same product/color/image/size/variant shapes. Use prepared statements and server-side database credentials. Never send credentials to browser JavaScript.

The backend MUST verify variant ownership, current prices and stock, and validate positive integer quantities before accepting an order. Use a transaction with row locking or conditional stock updates to prevent overselling. Do not trust localStorage prices, availability or totals. Add authenticated cart persistence, CSRF protection and approved delivery, returns and payment flows before production.

Cart storage uses the existing soleform_cart key and saves productId, variantId, SKU, quantity and display fields. Repeated variant additions merge only within stock limits. Existing customer cart controls now distinguish variant IDs. Legacy product-only cart items remain separate; resolve them to explicit variants before backend checkout.

Buy Now opens an accessible, explicitly labeled prototype order summary. It neither charges a payment nor creates an order. This browser-persisted prototype is not connected to MySQL. PHP entry points do not change that persistence boundary.

## Verification

JavaScript syntax and PHP lint checks passed. Run the seven DOM interaction tests after installing linkedom into a temporary test directory: npm install --prefix "$env:TEMP/soleform-dom-check" --no-audit --no-fund --package-lock=false linkedom (PowerShell), then node --test tests/product.test.cjs from the project root. Tests cover catalog ownership, stock limits, variant merging, selections, dialogs, summaries, storage failures, and Shop link resolution. Browser layout and interaction checks also pass in headless Microsoft Edge at 1440x900, 1280x800, 1024x768, 820x1000, 390x844, 320x740, and 1440x620. Top-of-page and scrolled screenshots were reviewed. These checks cover conditional gallery stickiness, its product-section boundary, stacking, tap targets, overflow, image dimensions, dialogs, and variant/cart behavior. The SQL was checked against sample data but was not imported into a MySQL server.

## Product layout refinement

Customer-facing sizes are numeric everywhere; internal size values, variant IDs, and database sample records are unchanged. The full-width information accordions sit between the product layout and recommendations. Narrow tablets (900px and below) and phones stack the gallery before shopping controls. Desktop gallery stickiness starts at 1024px only when its measured height fits beneath the measured header with 20px clearance; ResizeObserver and viewport resize events keep this current. The grid contains the sticky element so it stops before product information. The product container uses visible overflow to avoid creating an intervening scroll container.

To run browser regression checks, install playwright alongside linkedom in the same temporary directory, then run node --test tests/product-layout.test.cjs. The test uses the installed Microsoft Edge in headless mode, starts PHP on a temporary 127.0.0.1 port, and writes screenshots under the temporary soleform-dom-check/screenshots directory. It does not change user browser data.


PHP preview/test server selection: `tools/php-server.cjs` uses `PHP_BINARY` when set, the installed Windows PHP executable when available, or `php` on PATH. Browser tests and `tools/capture_surfaces.cjs` use this helper; they execute PHP pages rather than serving PHP source as static text.
