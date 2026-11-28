# Local verification — 28 November 2026

Status: suitable for local demo and staging acceptance. Production remains gated by deployment infrastructure and owner authorization.

## Implemented in this release

- Environment-only database configuration; ignored local settings retained privately.
- Database-backed login throttling, session expiry and encrypted administrator authenticators with replay protection and single-use recovery codes. Production requires MFA after password and Google sign-in.
- Shared customer/admin order filtering, aggregate counts and pagination in MySQL; payment categories also use database pagination.
- Explicit test/live payment configuration and stored attempt environment validation. Live mode requires a separate production authorization flag. No live processing was enabled.
- Fresh installation, tracked/checksummed migrations, concurrent migration locking, protected development-server paths, Apache restrictions, production HTTPS/error safeguards, readiness checks and deployment/recovery guidance.
- Existing category-specific Manage screens, variant photos, stock/payment/QC safeguards and notification styling retained and regression-tested.

## Checks that ran

- PHP syntax: 178 project PHP files passed; subsequent PHP changes also linted.
- Six isolated integration suites passed: operations, fixed-price 3D checkout, variant management, administrator security, database pagination and staff access.
- Stripe simulator: 61 checks passed, with no real-money operations.
- Fresh schema installation through migration 026, repeated migration no-op, migration checksum integrity, authenticator vectors/enrollment/replay/recovery, login limits and protected routes passed.
- Pagination equivalence covered 168 generated order records across reference sources, 3D, ready-to-wear, payment states and fulfillment states, with ownership isolation and empty searches.
- Actual in-app browser review: administrator sign-in, mobile sidebar, dashboard, desktop order list and next page, empty search, payment empty state, notifications panel and Escape dismissal, security navigation and authenticator setup. Desktop viewport 1440×900 and phone viewport 390×844 were exercised; the phone security screen had no horizontal overflow. No browser console errors were observed on the reviewed pages. Temporary browser fixtures were removed.
- Additional browser checks: product/variant confirmation dialogs, Tab/Shift+Tab focus loops, Escape and focus restoration, variant creation/removal, required-field errors, populated payment counts, COD Manage actions, customer-owned production prerequisites, reports, mobile Manage layout and inventory-role denial of direct Payments access. A dialog focus-boundary issue was fixed and retested in the browser.
- Staff route checks passed for four roles across 16 sections (64 combinations). Restricted screens retain a dashboard recovery link. Admin payment guidance now describes collection verification.
- Git whitespace check passed.

The complete legacy browser suite was not rerun; it depends on temporary Playwright packages absent from this workspace. The actual browser checks above are the scope verified in this release. Every real staff account, deployed infrastructure and real provider/mail integrations still require full staging acceptance.

## External production gates still open

The local readiness command correctly reports production_ready=false. Production deployment needs a restricted database account and credential rotation, real administrator authenticator enrollment, HTTPS/web-server restriction checks, verified scheduled backups and restore drill, delivered monitoring alerts, full staging acceptance and explicitly authorized provider configuration. The included server rules and operational procedures have not been deployed to a production host. No claim of production readiness or zero possible defects is made.

Follow [PRODUCTION_READINESS.md](PRODUCTION_READINESS.md) and retain independent acceptance evidence before release.
