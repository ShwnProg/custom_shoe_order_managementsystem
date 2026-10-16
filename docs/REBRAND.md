# VELTRA: Custom Shoe Order Management System

The active PHP storefront, authentication pages, customer layouts, customizer, emails, metadata and generated interface copy use VELTRA. The focused design workspace omits the navbar logo and keeps Back, template/price and editing actions. No separate admin, receipt or export implementation exists in this checkout. Existing routes, template IDs, product data and authentication behavior are preserved.

## Official artwork

`assets/brand/veltra-logo.png` is the attached transparent black artwork with excess padding trimmed; its horizontal composition is 2026 × 327. `veltra-logo-white.png` retains the same alpha and artwork for dark authentication panels and the footer. The symbol is extracted separately into `veltra-symbol.png` for favicons. No generated lettering, duplicate wordmark, CSS inversion or background box is used. Headers reserve the logo aspect ratio, with smaller widths on mobile.

The former shoe-mark assets remain as historical source assets; active application pages no longer reference them. Prior screenshots and maintenance records document earlier versions and may retain the old brand.

## Compatibility

Keep `soleformdb`, `SOLEFORM_PUBLIC_ENTRY`, `window.SoleformData`, `@soleform/studio`, `soleform_matching_pair`, the certificate-cache filename, existing `soleform_*` / `soleform-*` browser-storage keys, and `mock-customer-soleform-001`. These identifiers preserve accounts, drafts, saved designs, cart ownership, integrations and historical records. Existing order numbers and SKU prefixes remain unchanged. No database migration or data rewrite is required for the rebrand.

`SMTP_FROM_NAME` remains a deployment setting; its default and the password-reset email content now use VELTRA. A configured sender name continues to take precedence.

## Verification

`node --test tests/rebrand.test.cjs` checks public PHP pages, authentication branding, the real shared customer layout rendered with a fixture, desktop/mobile sizing, logo proportions, missing local assets, page errors, and the existing persistence keys. Evidence is saved under `artifacts/rebrand-review/`. Existing studio/product, pair, browser, route and subdirectory tests cover unchanged functionality. Authenticated layout fixtures do not bypass authentication or modify application accounts.
