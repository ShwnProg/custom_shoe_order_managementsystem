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

## Workflow correction release — 2026-12-04

Migration 031 adds nullable exception metadata to admin_order_work. It was applied locally after backup storage/backups/before-workflow-2026-12-04T03-37-16-109Z.sql (4,044,364 bytes). Original-column hashes and row counts remained unchanged across all 31 application tables. Existing orders were not converted, and historical stock was not automatically adjusted.

On another checkout, back up first and run php tools/migrate.php --apply. Do not edit previously applied migrations.

The four entry choices are Design in 3D, Customize a VELTRA pair, Customize my own shoes and Shop ready-to-wear. The reference links preselect the appropriate source; product/color/size handoff remains supported. New 3D review uses a hidden delivery value instead of a pickup/delivery selector.

### Inspection issues

After receiving customer-owned shoes, assigned Staff can report an inspection issue with internal findings. Production and normal progress pause. Admin reviews and either approves continuation (Staff must then pass inspection) or uses the existing cancellation form with return arrangements. The accepted snapshot, price, payment and assignment stay intact. The latest Admin resolution is visible to assigned Staff; customer-facing status uses generic text instead of internal findings.

### Delivery issues and returns

While shipped, Staff can report failed delivery or customer refusal. For delivered COD with an unpaid balance and no collection awaiting review, Staff can separately report money not collected. This is distinct from successfully collected money awaiting remittance verification.

Admin can approve retry while the courier still holds an undelivered shipment, or arrange return. Staff records physical receipt and condition. Only then may Admin prepare a fresh shipment or cancel a returned order. Retrying a physically returned shipment starts at packing and clears the old delivery timestamp; fresh shipment/delivery are required. A delivered-but-uncollected order requires physical return before reshipment.

No returned pair is automatically made sellable, and no return action credits money or sends a refund. Inventory adjustments and actual external refunds remain separate Admin-controlled operations. Cancellation of customer-owned shoes still requires return arrangements.

Exception metadata describes the current incident; every report, receipt and decision is recorded in the existing audit history. Repeated submissions/stale versions, unauthorized decisions and normal progress during an unresolved incident are rejected. Reassignment preserves the incident and revokes previous-assignee access.

### Handoffs and dashboard

A committed full COD verification on a delivered, unpaused order notifies its current active Staff assignee once with a task link. Partial verification produces no completion-ready notification. Notification insertion shares the payment transaction, so rollback cannot leave a false success message.

Admin Needs your action contains reference review, eligible confirmation, pending financial review and unresolved decisions. Staff working contains assigned operational work; Customer waiting remains separate. Staff Awaiting Admin filters both payment review and pending/returned exceptions. Legacy orders retain their original processing rules.

Consumed catalog shoes are no longer reserved a second time when COD is verified. New stock deductions remain once per order/accepted catalog reference.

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

`node --test tests/delivery-workflow.test.cjs` covers all eight journey/payment combinations, Stripe settlement with an injected test transport, duplicate attempts, unpaid Card confirmation rejection, COD production, assignment/reassignment, stale forms, customer-shoe receipt, failed QC/rework, shipment, delivery, COD reporting/verification and completion. Additional cases cover consumed catalog stock, cancellation, late Card results, protected images, role restrictions, CSRF and Staff profile/inventory routes.

Historical regression fixtures explicitly seed workflow_version=0 where they test pre-revision behavior. They do not relax the new-order rules.

Verification on 2026-12-04: npm run test:core passed all 13 tests, including all eight journey/payment combinations and exception regressions. A separate product/handoff/3D geometry, appearance and saved-design run passed all 22 tests. The earlier UI wording assertions were updated to current behavior without removing financial, stock or access checks.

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

For a prepared exception walkthrough, run node tools/demo-workflow.cjs --exceptions. The isolated demo includes all four journeys, an assigned own-shoe inspection issue and a failed ready-to-wear delivery. Admin opens Needs your action to resolve them. Staff records return receipt, then Admin retries or cancels. Stop with close to delete the temporary database.

Browser review also verified the four Customer entry links, preselected customer-owned source and delivery-only 3D review. Browser review exercised Admin inspection approval and its confirmation modal, the requirement to inspect again, Admin return arrangement, Staff physical return receipt and a mobile task view with no horizontal overflow or captured console errors.

## Boundaries

Courier updates are recorded manually; there is no automated courier integration or courier account. Refund controls record an externally completed refund and do not send funds. Pre-revision orders are preserved rather than forcibly converted. Deployment-specific Stripe delivery/webhook and real courier operations still require their own acceptance checks.
