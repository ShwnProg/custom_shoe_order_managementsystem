> Historical workflow documentation. New orders use [the three-role delivery workflow](DELIVERY_WORKFLOW.md) and migration 030. The older rules below remain relevant only to preserved pre-revision records.

# Customer and Admin

VELTRA has two active roles. Payment verification, production, QC, inventory and fulfillment are Admin responsibilities.

## Navigation and responsibilities

Admin: Dashboard, Orders, Products, Inventory, Reports, Settings. Products handles setup and initial quantities; Inventory handles later Stock In/Stock Out and movement history. See [Inventory workflow](INVENTORY_WORKFLOW.md). Open Orders → Manage for payments, inspection, due dates, internal notes, QC and fulfillment. Filtered queues remain under Orders. Settings links to templates and activity history; notifications remain in the header.

Customer: design or shop, save designs, checkout, accept/decline reference quotes, pay and track their own orders. Customer navigation and ownership protections remain unchanged.

## Order flows

- 3D: design → checkout at server-calculated price → verified payment → production → QC → delivery/pickup → completed. No quotation.
- Reference: submit → Admin review/quote → Customer acceptance → verified payment → production → QC → delivery/pickup → completed. Customer-owned shoes require receipt and inspection; catalog shoes retain variant and inventory validation.
- Ready-to-wear prepaid: checkout and stock reservation → verified payment → confirmation → packing → delivery/pickup → completed.
- Ready-to-wear COD: delivery checkout/stock reservation → confirmation → packing → shipping → verified collection → completed.

Assignments are never required. Cancellation and refund processing remain separate. Repeated submissions must not duplicate orders, collections or stock movements.

New reference quotes use Stripe card payment guidance supplied by the server. Admin no longer enters transfer instructions in quotes or Settings. Customers pay the calculated outstanding balance in My Orders; successful Stripe settlement updates the payment ledger automatically. No customer transfer-reference or screenshot submission is accepted. Historical instructions and payment records stay stored, and Admin retains reconciliation/COD/refund controls. If Stripe is unavailable, the order shows a retry/contact message without requesting a manual transfer.

## Upgrade and legacy accounts

Back up the database, then run `php tools/migrate.php --apply`. Migration 027 converts restricted legacy Admin accounts (review, payments, production, inventory) to Customer and increments their session versions. It never promotes accounts. Full Admin accounts remain Admin. Runtime authorization also rejects restricted legacy Admin accounts before migration, including pending MFA and old sessions.

Legacy permission and assignment rows remain as history. Active forms cannot edit them. Due dates and internal notes remain editable without an assignee. The retired Staff Permissions page/action returns 410 for Admin; Customers cannot access Admin pages or grant account roles.

The owner can review affected account IDs in the audit action “Legacy staff access changed to Customer.” A later Admin grant requires a deliberate trusted owner process: review the account, set users.role to admin, explicitly set its legacy permission to full or remove that restriction, increment session_version, and record the change. There is no public role-granting form.

Migration 027 was applied locally on 2026-11-29 after a verified private snapshot of all 30 database tables. There was one full Admin and no restricted legacy accounts. No customer orders were changed.

## Checks completed

- PHP syntax: 183 files passed.
- Ten targeted tests passed: role migration/access, journey rendering, operations, fixed-price checkout, quote delivery, pagination, variants, administrator security, progress presentation and card-field feedback. Role/journey tests passed again after the final changes, including rejection of an already authenticated legacy session.
- 61 simulated Stripe payment checks passed.
- Actual desktop/mobile dashboard and navigation reviewed; workshop notes saved without assignments; mobile Settings had no horizontal overflow.

## Verification limits

Automated tests use isolated databases and simulated payment providers. External Stripe, Google and email delivery require separate configuration and external testing. This change does not enable live payments.

The current single-Admin collection and refund actions are documented in [Order workflow](ORDER_WORKFLOW.md). Old pending ledger entries remain reviewable; new completed external refunds do not require a separate self-approval step.
