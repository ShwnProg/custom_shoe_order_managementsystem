# Deployment and acceptance

This guide supersedes older manual migration and credential instructions. Local regression checks and browser checks do not establish production readiness. Keep payments in test mode until the owner separately authorizes live processing.

## Configuration and installation

Use PHP 8.2+ with PDO MySQL, OpenSSL, mbstring, fileinfo and cURL; MySQL 8 with InnoDB. Use the existing Composer lockfile for dependencies. Copy `.env.example` to private `.env`, or inject environment variables through the service manager. Existing environment variables take precedence. Never include credentials in commands, screenshots, tickets or source control.

Generate APP_KEY using `php -r "echo base64_encode(random_bytes(32));"` in a private terminal and place the result in secret storage. Back up this key separately: it encrypts administrator authenticator secrets. Rotating it requires an administrator authenticator recovery plan. Rotate any previously hardcoded database password on deployment.

Create an empty database and use a temporary deployment account for schema work:

```sh
php tools/install.php --apply
```

This command refuses any nonempty database. For an existing installation already containing migrations 001–024, first take and verify a backup, inspect the schema against those migration files, then initialize the ledger once:

```sh
php tools/migrate.php --baseline-through=024 --apply
```

The baseline records historical migrations without executing them and checks selected prerequisite columns. It is not proof of complete schema equivalence; inspect the full schema before using it. Earlier installations must first upgrade through 024 with their established migration procedure on a restored staging copy. Never load seed/schema files over existing records.

For subsequent releases:

```sh
php tools/migrate.php
php tools/migrate.php --apply
```

The runner locks concurrent migrations and verifies applied checksums. MySQL DDL can commit implicitly: if a migration fails, stop deployment, inspect partial schema changes and restore or repair on a staging copy before retrying. Do not edit an applied migration or assume it automatically rolls back.

## Database and administrator access

Use separate accounts for deployment, backups and runtime. The runtime account needs SELECT, INSERT, UPDATE and DELETE on this application's database only; it must not have CREATE, ALTER, DROP, FILE, PROCESS, GRANT OPTION or global privileges. Create/grant accounts through your DBA's secret-handling process. Verify runtime permissions with actual application operations and `SHOW GRANTS`; do not reuse the local root account. Production connections reject root and empty passwords.

Set APP_ENV=production and ADMIN_MFA_REQUIRED=true on the deployment host. Every administrator must enroll in Account security and store recovery codes offline. Codes are single-use; authenticators cannot reuse a previously accepted time step. Synchronize server clocks. Admin idle expiry is 30 minutes, customer expiry two hours, absolute session expiry eight hours. Password and Google sign-in both honor administrator MFA. Login limits use database-backed, hashed identities; configure a trusted reverse proxy's REMOTE_ADDR correctly. Do not trust arbitrary forwarded IP headers.

If an administrator loses all second factors, the system owner must verify identity outside the application. A DBA may remove only that user's admin_mfa row and increment that user's session_version, then supervise re-enrollment over HTTPS. Record this privileged recovery in the incident log. Do not disable production MFA globally. Expired auth_attempts rows can be removed daily where window_start is older than 24 hours.

## HTTPS and private paths

Never expose PHP's development server publicly. Locally run `php -S localhost:8080 -t . tools/dev-router.php`. For Apache 2.4 enable mod_rewrite and AllowOverride for the included `.htaccess`; test the resulting responses. PHP-FPM must receive HTTPS=on only from the trusted TLS terminator. The production runtime rejects insecure requests; the web server should redirect HTTP to HTTPS before invoking PHP.

For Nginx, integrate the following with your existing TLS and PHP-FPM configuration; adapt the exact document root, socket and subdirectory prefix. These are server configuration rules, not an `.htaccess` replacement automatically loaded by Nginx:

```nginx
location ~ (^|/)\.(?!well-known(?:/|$)) { deny all; }
location ~* ^/(config|classes|database|tests|tools|docs|vendor|artifacts|storage)(/|$) { deny all; }
location ~* \.(sql|log|ini|bak)$ { deny all; }
location ~* ^/(autoload\.php|composer\.(json|lock)|package(-lock)?\.json)$ { deny all; }
# The PHP location must use try_files $uri =404 and a trusted HTTPS parameter.
```

Deny uploaded script execution and keep uploaded design/payment content behind its existing authenticated handlers. Make source directories read-only to the web account. Store PHP sessions, logs, backups and acceptance evidence outside the public root. Test `.env`, `.git/config`, `/config/db.php`, `/database/accounts.sql`, `/tests/`, `/tools/`, `/storage/` and `/vendor/` return 403/404; also verify real storefront assets, login, checkout return and signed webhook routes still work. Subdirectory hosting needs the same restrictions under its prefix.

## Payment release gates

PAYMENTS_MODE=test requires test keys. PAYMENTS_MODE=live requires APP_ENV=production, matching live keys and PAYMENTS_LIVE_AUTHORIZED=true. Do not set that authorization during development. Configure the signed webhook endpoint with its own whsec secret and an HTTPS STRIPE_RETURN_BASE_URL. Attempts store their environment and reject reconciliation in the other environment. Keep existing pending test attempts readable in test mode; do not convert test records into real payments. Verify delayed delivery, retries, duplicate events, amount/currency mismatch and failed checkout recovery in a provider test account before release. No live charge was made by these local checks.

## Backup, restore and rollback

Schedule encrypted database backups and uploaded-file backups to private storage with access logging and retention approved by the owner. Back up APP_KEY and deployment configuration separately. Suggested starting targets: daily full backups, point-in-time binary logs if a 24-hour recovery point is unacceptable, and a monthly restore drill. Agree recovery-time and recovery-point targets before production.

Use a dedicated backup account and a private MySQL option file readable only by the backup service. A typical dump command is `mysqldump --defaults-extra-file=/private/backup.cnf --single-transaction --routines --triggers --events --hex-blob --no-tablespaces veltra`, redirected to a private file by the backup job. Never pass a password on the command line. Check the exit status, encrypt the result, record its checksum and confirm the remote copy exists. Avoid schema changes during a transactional backup.

For a drill, create an explicitly named isolated restore database, import using the MySQL client, and point a separate staging application at it with test payments and email delivery disabled. Verify table counts, migration checksums, sample order snapshots, saved configurations, image bytes, collection/refund totals and reserved inventory. Record duration and evidence. Never restore over the live database during a drill. Backup scheduling, remote retention and an actual deployed restore drill require infrastructure access and remain external release gates.

Before release preserve the prior application build and a verified pre-migration backup. Stop writes before rollback. If no schema changes occurred, restore the prior build; otherwise restore the matching database, files and application build together. Reconcile any provider events received after the recovery point before resuming payments. Do not automatically drop new columns or tables holding payment/order history.

## Monitoring and acceptance

Route PHP error logs to private rotating storage. Production responses hide traces and include X-Request-ID; unhandled exception logs include the same reference, class, file and line without exception messages. Alert on sustained 5xx responses, failed backups, disk exhaustion, database errors, delayed webhooks and payment reconciliation exceptions. Test actual alert delivery to the responsible operator. No error tracker or remote monitor is configured automatically.

Run `php tools/readiness.php`. Exit 1 means one or more release gates remain open. It checks configuration, migration integrity, administrator enrollment, shop information and deployment evidence. It does not perform a live payment or certify infrastructure.

After actual verification, an identified reviewer should store a private JSON file and set OPS_ACCEPTANCE_FILE to its absolute path. Do not prefill unverified results. Example structure (replace false only after evidence exists):

```json
{"host":"your-production-host","reviewer":"responsible operator","reviewed_at":"2026-11-28T12:00:00Z","https":false,"private_paths":false,"scheduled_backups":false,"restore_drill":false,"alerts":false,"browser_acceptance":false,"least_privilege":false}
```

The host must match the payment return host and the review must be within 30 days. Retain the supporting evidence outside the web root. This is an operator attestation, not an automated security audit.

## Workflow and local verification

3D designs use fixed server-calculated checkout prices without quotes. Uploaded references retain review/quote/acceptance; customer-owned pairs also require receipt and inspection. Ready-to-wear prepaid and COD have distinct collection and fulfillment gates. Existing Manage screens, shared rules and transaction suites cover payments, refunds, stock release, QC/rework and permissions. Closed records stay readable.

Run these isolated tests against a local MySQL account allowed to create/drop test databases, never production credentials:

```sh
node --test tests/release-security.test.cjs tests/staff-access.test.cjs tests/order-pagination.test.cjs tests/studio-fixed-checkout.test.cjs tests/variant-management.test.cjs tests/admin-operations.test.cjs
php tests/stripe-demo.php
```

Tests use generated test database names and remove their fixtures. Browser review uses `node tools/preview-admin.cjs` for a disposable local admin/customer dataset; type `close` in that process to remove it. Production review must additionally cover real mail/provider integration, realistic data volumes, both Customer and Admin roles, desktop/phone accessibility, destructive dialogs and error recovery. Do not mark unrun checks as passed.

## Reservation maintenance

Migration 029 adds unpaid reservation deadlines without expiring historical reservations. Run `php tools/expire-reservations.php` every five minutes using a scheduler on the application host. It reconciles/closes provider attempts before releasing stock; timeouts and processing payments retain their holds. Monitor retained holds and failed runs. See [Order workflow](ORDER_WORKFLOW.md). Local presentation setup can run the same command manually; do not present unattended expiry as configured until the scheduler is installed.
