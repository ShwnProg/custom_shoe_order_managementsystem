# VELTRA admin operations

The admin keeps the existing flat layout and expandable Manage Orders navigation. Submitted 3D designs, ready-made purchases and reference-based customization requests remain separate lists. Classification uses stored sources and relationships; saved designs and drafts are not orders. Mixed ready-made line items stay under their original parent transaction.

## Implemented workflows

- Dashboard: source queues, overdue workshop jobs, ready-made confirmations, oldest pending payment/refund entries, and recent custom and ready-made orders.
- Design revisions: a requested 3D revision reopens the submitted configuration in the existing editor. Submission archives the original and subsequent snapshots/previews without editing the saved design. Quantity and template stay fixed. Version and submission-key checks reject stale writes and duplicate submissions.
- Payments: protected proof images, partial collections, rejection and resubmission, actual review actors/dates, recorded refunds, reference deduplication, and integer-centavo totals. Full recorded payment is required before new prepaid work or ready-made confirmation. COD delivery can progress before collection; completion requires verified collection.
- Cancellation/rejection: reasons, preserved history and transactional stock restoration once. Dispatched or workshop-stage orders cannot use the early cancellation action. Refunds are separate pending records until staff confirm the actual external transaction, date, method and reference.
- Production: staff assignment, target date, private notes, received condition, printable job sheet, mandatory QC checks, failure and rework. These fields supplement existing valid status transitions.
- Templates/options: existing model pipeline and IDs retained; availability, authoritative prices, materials/pattern surcharges, starting part colors and existing Street themes. Old selections remain readable. New checkouts reject unavailable options. Presentation versions refresh previews after settings changes.
- Inventory: reasoned adjustments and reservation/restoration audit entries, existing optimistic checks and stock validation.
- Reports: submitted orders by source, payment/refund entries, balance reconciliation, inventory movements, actual verified collections/refunds, safe CSV export. Display is capped at 200 rows; export at 10,000 with an explicit error above that limit.
- Settings: delivery fee for new checkout, payment instructions, contact and pickup information. New quotes can start from these instructions; submitted quotes/totals stay unchanged.
- Real in-app notifications, read state, activity log and staff capabilities. Sensitive changes are authorized server-side. Last full administrator cannot remove their own final full-admin access.

## Compatibility and historical records

Migration `020_admin_operations.sql` adds seven tables. It does not update or delete existing records. Existing administrator accounts without a capability row keep full access. Existing order IDs, saved configurations, component IDs, model files, order snapshots and prices remain intact.

Older `payment_verified` or ready-made `paid` flags are preserved. They are not converted into invented ledger amounts, dates or transaction references. Balance reports identify unrecorded historical collections. Existing approval can continue through its original workflow, but a new cancellation or prepaid ready-made confirmation may require recording the actual collection first.

Historical paid ready-made stock reservations can be unknown. Staff must reconcile the original reservation before confirmation, explicitly acknowledging an existing reservation with a reason. Do not decrement stock a second time. If reconciliation reveals no reservation, adjust inventory with a reason first, then acknowledge the corrected reservation. New COD and prepaid reservations are tracked explicitly.

Previously accepted designs cannot be revised through the customer revision endpoint. Only `changes_requested` 3D submissions can return to review. Quote replacement requires withdrawing an unaccepted quote; the old quote is audited and the replacement requires customer acceptance. Submitted snapshots do not follow later changes to a customer's saved design.

## Permissions

| Capability | Main access |
| --- | --- |
| Administrator | All sections and actions |
| Design review | Order details, quotes, revision requests, early cancellation/rejection |
| Payments | Order details, proof review, payment/refund ledger, financial reports |
| Production and fulfillment | Order details, assignments, receipt/inspection, QC, delivery and job sheets |
| Inventory | Products and stock adjustments |

Dashboard and own notifications remain available to every admin. Individual actions enforce their own capability even if an admin submits a crafted form. Customer proof and revision previews require ownership or an appropriate staff capability. Images use private, no-store responses.

## Installation and recovery

1. Confirm existing migrations 012–018 are installed. Back up the complete MySQL database to a protected location outside the web root and verify restoration on a separate database.
2. Pause application writes while applying schema changes. Run `php tools/setup-admin-operations.php` to check installation, then `php tools/setup-admin-operations.php --apply`.
3. The setup checks all existing table row counts and SHA-256 fingerprints before and after the additive SQL. It reports whether historical data is unchanged and validates the seven new tables. MySQL DDL is not transactional; if setup is interrupted, fix the underlying error and rerun the idempotent migration.
4. Confirm admin access, source lists, a test order, payment review and customer access before reopening writes. No production deployment is performed by this implementation.
5. To roll back code, deploy the previous compatible code and retain the new tables. Do not drop them after real operational records have been written. Restore a full backup only through the normal controlled recovery procedure; restoring an old backup would discard newer transactions.

For overdue notifications schedule `php tools/notify-overdue.php` once daily through the existing host scheduler. It creates staff in-app alerts, deduplicated by order and target date. It does not send email or pretend to configure a scheduler.

## Verification

Relevant automated coverage lives in `tests/admin-operations.test.cjs`, `tests/admin-operations-browser.test.cjs`, `tests/admin-orders-browser.test.cjs`, `tests/custom-request-browser.test.cjs`, `tests/multi-template.test.cjs`, and `tests/street-upper.test.cjs`. Browser fixtures use isolated databases and temporary accounts, then remove them. Screenshots are in `artifacts/admin-operations` and `artifacts/admin-orders`.

Payment and refund records are manual operational records, not a payment-gateway integration. Staff must verify the actual external transfer; no online charge or refund is executed. Notifications are in-app; email and automatic scheduling require deployment configuration. Historical unknown values remain explicitly unknown. No claim of universal bug-free operation is made.
