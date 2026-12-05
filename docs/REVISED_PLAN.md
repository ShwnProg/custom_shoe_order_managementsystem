# VELTRA revised plan

Status: implemented in code with migrations 030 and 031; see DELIVERY_WORKFLOW.md for setup, verification and presentation instructions. New orders use the three-role delivery workflow. Pre-revision orders retain their original workflow and pickup history. Existing implementation documents describe current or historical behavior.

## Main goal

Keep the project understandable with exactly three roles: Customer, Admin and Staff. Use delivery for finished orders, with Card through Stripe or Cash on Delivery available for all four customer journeys (the two reference journeys share one order category). Admin assigns one Staff member per order; Staff works from a My Tasks queue. Separate order progress from payment status.

## Roles and responsibilities

| Role | Responsibilities | Restrictions |
| --- | --- | --- |
| Customer | Shop, customize, upload references, accept or decline quotes, choose Card/COD, provide an address, track own orders | Access only their own designs, orders and payments |
| Admin | Review reference requests, send quotes, confirm orders, assign/reassign Staff, manage products/prices and stock, review movement history, manage Staff accounts, review collections/refunds and reports | Financial corrections and account permissions stay with Admin; operational takeover uses audited backup actions |
| Staff | Work from My Tasks; receive/inspect customer shoes, produce custom shoes, record QC, pack, dispatch and record delivery updates for assigned orders; manage product details, colors/sizes/photos and stock; report COD collections | No pricing/publication changes, quotes, role management, settings, refunds or financial verification; only assigned-order operational customer/contact information |

Staff is one role covering production, fulfillment and catalog/inventory operations. Do not introduce separate cashier, warehouse, production or delivery roles. The courier is external; Staff records actual courier updates. No extra Admin approval is required for each valid production update.

## Audit corrections implemented

- Admin and Staff queues distinguish decisions from assigned operational work.
- Inspection issues pause production until Admin approval or cancellation with shoe-return arrangements.
- Failed/refused delivery and uncollected COD pause fulfillment for retry or physical return. Returned orders require receipt before Admin resolution.
- Full COD verification notifies the current active assignee when the delivered order is ready to complete.
- Consumed catalog stock is not reserved again during COD verification.
- Four Customer entry choices reuse the existing 3D, reference and shop pages.
- See DELIVERY_WORKFLOW.md for the exception actions, migration, tests and demo.

## Assignment and My Tasks

- Admin chooses one active Staff account in an Assigned Staff dropdown when confirming an eligible order. Confirmation and initial assignment are saved together. Reference quotes must first be accepted; Card payments must be verified. COD does not require prepayment.
- Before confirmation, an order stays in the Admin review queue. It does not appear as actionable production work for Staff. If no Staff is available, keep it awaiting confirmation with a clear message rather than marking it confirmed without an owner.
- The assigned order appears in that Staff member's My Tasks, with stage filters and the correct next action. Ready-to-wear skips custom production stages.
- Admin may reassign with a short reason. Record who changed the assignment and when; notify affected Staff. Preserve existing progress, due date, notes and payment records.
- Staff may access and update only their assigned orders. Check this on every page, action and protected order file, including after reassignment. Reject stale/concurrent changes instead of overwriting another update.
- An account with active assignments must be reassigned before deactivation of Staff access. Invalidate sessions when roles change.
- Admin sees all orders and may perform authorized operational actions if needed. Completing an order needs no separate assignment approval screen.
- Keep the interface to one dropdown in order details and a My Tasks list. No separate scheduling system, multiple assignees or mandatory task breakdown.

## Order workflows

### Ready-to-wear

Customer selects product, color, size and quantity -> confirms address, delivery charge and Card/COD -> submits order -> Admin confirms and assigns Staff -> assigned Staff packs -> dispatch -> delivery -> completion when payment is settled.

Reserve inventory atomically at order placement. Repeated checkout or payment requests must reuse the existing order. Release eligible reservations once on cancellation/expiry. Do not subtract stock again during packing or shipment.

### 3D custom design

Customer customizes -> reviews server-calculated price -> confirms address, delivery charge and Card/COD -> submits order -> Admin confirms and assigns Staff -> assigned Staff produces -> QC -> packing -> dispatch -> delivery -> completion when payment is settled.

No separate quote is needed for a calculated 3D design. Preserve its exact design snapshot, template, options, size, quantity and accepted price.

### Uploaded reference

Customer submits reference and shoe source -> Admin reviews and sends itemized quote including delivery -> Customer accepts and selects Card/COD -> Admin confirms and assigns Staff -> assigned Staff produces -> QC -> packing -> dispatch -> delivery -> completion when payment is settled.

If the customer supplies their own shoes, they send them to VELTRA. Staff records receipt and inspection before production. Shipping customer-owned shoes into the workshop is distinct from delivery of the finished shoes. Quote instructions must identify responsibility for the inbound shipment and disclose any additional charges before acceptance.

## Payment rules

- Card: only a verified Stripe result marks payment paid. Confirmed payment is required before packing/production. Failed or abandoned payment remains retryable without duplicate orders.
- COD: Admin confirmation permits packing/production without prepaid payment. The order stays COD unpaid until actual collection is confirmed; never set it paid just to unlock production.
- Staff records a reported COD collection with reference/date and evidence or notes. Admin verifies receipt or courier remittance before marking the payment settled. Prevent duplicate collections and over-collection.
- A delivered COD order with unconfirmed collection remains delivered with collection pending; it must not silently become paid or completed.
- Refund handling applies only to money actually received. Cancelling an unpaid COD order must not create a refund. Staff cannot issue or verify refunds.
- Delivery fees and payable totals are validated on the server and confirmed before order placement or quote acceptance. Existing accepted totals are not silently changed.

## Progress and navigation

Ready-to-wear progress: awaiting confirmation -> preparing -> shipped -> delivered -> completed.

Custom progress: awaiting confirmation -> production -> quality check -> preparing shipment -> shipped -> delivered -> completed. Reference review/quote and customer-shoe receipt are prerequisites where applicable. Failed QC returns to production/rework.

Payment remains a separate label: awaiting card payment, paid, COD unpaid, COD collection pending, refunded or partially refunded where applicable.

Customer navigation: Customize/Shop, My Orders, Saved Designs, Profile.

Admin navigation: Dashboard, Orders, Payments, Products, Inventory, Reports, Settings. Operational progress remains visible in order details; avoid duplicating the Staff workspace as another required Admin task.

Staff navigation: Dashboard, My Tasks, Products, Inventory, Profile. My Tasks contains only assigned orders, with production and delivery stage filters. Ready-to-wear skips production/QC gates intended for custom work.

Remove Store pickup from new checkout forms, quote forms, transitions, customer instructions and Settings. Preserve historical pickup orders as historical records with their original details.

## Inventory, cancellation and records

Product setup retains color photos, dynamic sizes, initial quantities and optional variant prices. Later Stock In/Stock Out uses shared Admin/Staff Inventory modals with reasons and movement history. Staff manages product details, photos, colors/sizes and initial quantities; new products are unpriced drafts. Only Admin changes prices, publishes products, manages categories or restores archived records. Archiving preserves orders, reservations and stock history. Automatic order reservations continue to use the existing transaction rules.

Ready-to-wear reserves stock once at checkout. Define and validate the stock source for custom orders separately: catalog shoes reserve the selected variant at the applicable checkout/quote acceptance step; customer-owned shoes never subtract catalog stock. Do not treat ready-to-wear inventory and custom production capacity as interchangeable.

Define cancellation eligibility by stage. Customer cancellation is available before Admin confirmation; later cancellation requires Admin review. Cancellation, payment refunds and inventory release are separate, auditable actions. Refunds require actual prior collection, and shipped/produced goods must not automatically return to sellable stock.

## UI and system consistency

Use existing VELTRA components: one page title, readable spacing/typography, clear next actions, consistent payment and order badges, responsive tables/cards, accessible controls, confirmation modals and bottom-right feedback toasts. Include empty/loading/error states. Remove duplicate menus and conflicting payment instructions.

Retain password protection, login throttling, CSRF protection, session expiry, server-calculated totals and historical design snapshots. New roles and assignment checks must be enforced in the backend, not only hidden in menus. Notifications go to the Customer for customer-visible changes and to the relevant Staff for assignments; avoid duplicate notifications on retries.

## Implementation and acceptance

1. Inspect existing routes, schema, payment states, inventory reservations and legacy records; define compatible migrations without rewriting history.
2. Add the Staff role, single-order assignment and server-side route/action permissions. Admin creates dedicated Staff accounts; never automatically restore retired legacy privileges. Invalidate sessions when access changes.
3. Apply delivery-only checkout and Card/COD eligibility consistently in the UI and backend for all three order categories.
4. Update production prerequisites, COD collection handling, courier details and completion rules. Preserve existing order/payment history and idempotency controls.
5. Build a compact Staff Dashboard and My Tasks workspace using existing VELTRA components, typography, spacing, notifications and responsive behavior. Update Admin confirmation/assignment and remove pickup controls from new-order flows.
6. Test all six category/payment combinations, own-shoe receipt, failed payments, repeated submissions, cancellation, stock release, failed QC/rework, delivery and COD remittance. Test assignment/reassignment, inactive Staff, stale updates and Customer/Admin/Staff access boundaries, including direct URLs and protected files.
7. Verify existing records still open; inspect desktop/mobile layouts and keyboard controls. Prepare Customer/Admin/Staff demo accounts and presentation scenarios using test payments and disposable records.

No authenticator setup, complex scheduling/assignment subsystem, courier account, automated courier integration or additional user roles are required for this revision. Report actual verification results and remaining limitations rather than claiming a guaranteed error-free system.
