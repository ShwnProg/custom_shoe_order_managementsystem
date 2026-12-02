# Customer, Admin and Staff delivery workflow

## What is implemented

New orders use delivery only. Ready-to-wear, fixed-price 3D designs and accepted reference quotes support Card through the existing Stripe integration or COD. Order progress and payment status remain separate.

Admin confirms an eligible order and assigns one active Staff member in the same transaction. Card requires verified payment; COD does not. Staff sees only assigned orders in Dashboard/My Tasks and cannot verify payments, send quotes, change prices, grant roles or record refunds. Admin can monitor every order and perform authorized operational actions.

Ready-to-wear: confirmation/assignment -> packing -> shipped -> delivered -> completed.

Custom: confirmation/assignment -> receipt/inspection when customer shoes are required -> production -> QC -> packing -> shipped -> delivered -> completed. Failed QC returns to production. Fixed 3D designs never require a separate quote.

After delivery, Staff reports actual COD collection using amount, date, courier reference and notes. The entry remains pending until Admin verifies receipt/remittance in Payments or order details. A reported collection does not mark the order paid. Completion requires delivered and settled payment.

## Setup and first use

1. Back up the database, then run the tracked migration runner: `php tools/migrate.php --apply`. Do not edit historical migrations. Migration 030 adds Staff, account activation, confirmation/delivery metadata and workflow markers without promoting users or rewriting existing orders.
2. Sign in as Admin. In Settings -> Staff accounts, create a dedicated Staff login with a name, unique email and initial password. Customer accounts remain separate. No public registration field grants privileged access.
3. In Settings -> General, configure the delivery fee and shop contact information. Historical pickup settings remain stored but are not offered for new checkout.
4. Keep Stripe test mode for demonstrations. Card requires the existing valid Stripe keys and payment return/webhook configuration. COD does not call Stripe.
5. Place a new order. In Admin order details, choose Assigned Staff and Confirm and assign. With no active Staff, the order stays awaiting confirmation.

Migration 030 was applied to the local development database on 2026-12-02 after a private MySQL backup. Original-column hashes and row counts were verified unchanged across 31 application tables. The SQL backup is inside ignored, web-denied `storage/backups`. No real account was automatically granted Staff access.

## Access and navigation

Customer: Customize/Shop, My Orders, Saved Designs, Profile.

Admin: Dashboard, Orders, Payments, Products, Inventory, Reports, Settings. Settings contains Staff accounts, where Admin creates dedicated Staff logins and activates/deactivates access. Historical operational URLs remain available under Admin authorization even though duplicate Production/Fulfillment sidebar destinations are removed.

Staff: Dashboard, My Tasks, Inventory, Profile. Profile reuses the shared account/password service and profile components within the Staff layout. Inventory reuses the existing Stock In/Stock Out modal, validation and movement history. Product creation, deletion and pricing remain Admin-only.

Reassignment requires a reason and preserves existing progress. Previous Staff loses order and protected-image access. Active assignments must be reassigned before deactivation of Staff access. Account changes invalidate sessions. Stale order/account forms are rejected.

## Order-screen guidance

Admin and Staff order screens identify the next action and responsible role. Staff sees the action panel before recipient/design details, and My Tasks includes a Next step column. Reassignment stays under Change assigned Staff.

Complete order remains visible but disabled until delivery and full payment are verified. The completion checklist explains each blocker. Delivered COD orders expose the collection form immediately; pending reports show Staff that Admin verification is required. Admin gets a payment-review link and pending payment history opens automatically. Existing server-side stage and payment restrictions remain unchanged.

COD collection errors retain the entered amount, date, reference and notes for the same signed-in account and order. A reused courier collection reference produces an actionable validation message instead of a generic database failure. A successful retry clears the saved form. The collection date defaults to today and remains editable. Regression coverage checks duplicate-reference rollback, preserved form values, corrected submission, Admin verification and completion with one payment record.

## Historical records and stock

Pre-revision orders have workflow_version=0 and retain their original processing/pickup behavior. New orders have workflow_version=1 and use DeliveryWorkflow. These are compatibility markers, never client-selected permissions. Existing snapshots and accepted prices remain intact.

Ready-to-wear stock reserves once at checkout. Catalog reference shoes reserve once on quote acceptance. Customer-owned shoes and 3D production capacity do not subtract ready-to-wear catalog stock. COD catalog reservations do not expire waiting for prepayment.

Eligible cancellation/expiry releases reserved stock once. Catalog shoes entering production are marked consumed: later Admin-approved cancellation does not make them sellable again. Refunds do not restock shoes or transfer money automatically. Unpaid COD cancellation creates no refund. Confirmed orders require Admin review for cancellation; dispatched orders cannot be silently cancelled/restocked through these controls.

Existing Stripe settlement guards retain late payments for reconciliation without reviving cancelled orders or reserving stock again. Manual payment reconciliation is not a substitute for Stripe authentication on new Card orders.

## Verification

`npm run test:core` includes the delivery workflow suite alongside payment/reservation, inventory, quotation, navigation, security, variant and historical compatibility regressions.

`node --test tests/delivery-workflow.test.cjs` covers all six category/payment combinations, Stripe settlement with an injected test transport, duplicate attempts, unpaid Card confirmation rejection, COD production, assignment/reassignment, stale forms, customer-shoe receipt, failed QC/rework, shipment, delivery, COD reporting/verification and completion. Additional cases cover consumed catalog stock, cancellation, late Card results, protected images, role restrictions, CSRF and Staff profile/inventory routes.

Historical regression fixtures explicitly seed workflow_version=0 where they test pre-revision behavior. They do not relax the new-order rules.

Verification on 2026-12-02: all 11 core test suites passed. Three targeted suites (delivery workflow, quotation and order screens) also passed after the final interface fixes.

Browser review exercised Admin confirmation/assignment, Staff sign-in/task visibility, packing, shipping, delivery, COD reporting, Admin remittance verification and completion. Customer checks covered delivery checkout, COD reference-quote acceptance, inbound shipping instructions and cancellation through a single confirmation modal. A mobile viewport had no horizontal overflow. No browser console errors were observed in the reviewed Staff and final cancellation sequences. Provider settlement tests used simulated Stripe responses; they are not a claim of live-money or courier acceptance testing.

## Disposable presentation demo

Run `node tools/demo-workflow.cjs`. It creates a separate temporary database and local server, then prints its URL and test credentials. It does not populate the application database.

- Admin: admin@example.test
- Customer: customer@example.test
- Staff: staff@example.test
- Test password: Release-test-password-47

Presentation sequence:

1. Customer opens My Orders and reviews a reference quote, selecting Card/COD on acceptance. A ready-to-wear COD order and a fixed-price 3D COD order are also prepared.
2. Admin confirms an eligible order and assigns Demo Staff.
3. Staff signs in, opens My Tasks and processes the assigned category through its valid stages.
4. Staff enters courier/tracking information and actual delivery confirmation, then reports COD collection.
5. Admin verifies the reported remittance. Staff completes the delivered, settled order.
6. Customer sees the resulting progress, payment and delivery information.

Type `close` in the demo process to remove its temporary database. Use valid Stripe test credentials when demonstrating interactive Card fields; never use real money for this demo.

## Boundaries

Courier updates are recorded manually; there is no automated courier integration or courier account. Refund controls record an externally completed refund and do not send funds. Pre-revision orders are preserved rather than forcibly converted. Deployment-specific Stripe delivery/webhook and real courier operations still require their own acceptance checks.
