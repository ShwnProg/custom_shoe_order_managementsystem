# VELTRA order workflow

Customer and Admin are the only active roles. Existing order snapshots and audit records remain authoritative; no historical record is deleted by this update.

## Categories

- **3D:** configure → save/cart → one design per checkout (quantity can include multiple identical pairs) → server-calculated price → Stripe card payment → production → QC → pickup/delivery → complete. It is made to order and does not reserve ready-to-wear inventory. Other cart designs remain unpurchased.
- **Reference / customer-owned shoes:** submit → review/quote → accept → payment → receive/inspect → production → QC → fulfillment. Production requires verified payment and completed inspection. When cancelling after receipt, Admin records return arrangements visible in the customer history.
- **Reference / VELTRA shoes:** choose product/color/size → submit → quote → accept and reserve the pair → payment → production → QC → fulfillment.
- **Ready-to-wear card:** checkout and reserve exact variants → Stripe payment → Admin confirmation → packing → pickup/shipping → complete.
- **Ready-to-wear COD:** delivery checkout and reserve → confirm → pack → ship → record actual COD collection → complete. No COD for 3D or pickup.

## Stock lifecycle

Card and COD orders deduct available quantities in the checkout transaction. Stock cannot become negative. Retries reuse the order key; Admin confirmation never deducts a reserved pair again. Legacy unpaid card orders acquire a reservation before a payment attempt can be created. Catalog-reference acceptance reserves one pair. Existing accepted catalog reservations are recognized without a second deduction.

New unpaid card/catalog reservations have a 60-minute deadline. COD and paid reservations have no automatic expiry. Historical reservations are not assigned artificial deadlines by migration 029.

Run **php tools/expire-reservations.php** every five minutes. The worker closes/reconciles active Stripe attempts first, then rechecks the order under a lock. An unattempted expired order is cancelled with history. A provider-confirmed closed attempt releases its unpaid reservation; the order can retry payment if stock can be acquired again. A declined card that remains retryable retains its hold until the attempt is closed/reconciled. An API timeout or processing payment never releases stock on a guess. Partially collected or reconciliation-pending orders remain for Admin review.

Successful settlement clears the deadline. Provider callbacks are idempotent. A paid callback without fulfillable stock becomes a visible pending reconciliation, rather than automatically marking an impossible order paid. Admin can fix availability or cancel, reconcile the actual provider collection, and record its completed external refund. Confirmed provider money cannot be rejected as though it was never received.

Cancellation returns only eligible, previously reserved stock once. Production/shipped/completed orders cannot use the ordinary cancellation action. Refunds never automatically restock goods. Physical returns after delivery are outside this simple project's scope; stock must not be added until Admin has inspected and deliberately recorded an appropriate adjustment.

## Payments and refunds

Stripe confirms normal card payments automatically. Card fields remain inside Stripe. **Record COD collection** records money actually collected for a shipped COD delivery in one transaction.

**Reconcile an external payment** is a secondary exception for historical/external collections, with an external reference, reason, date and explicit confirmation. Do not duplicate a Stripe entry. Old pending entries remain reviewable.

**Record completed refund** records a refund already performed through Stripe Dashboard or another payment service. It does not call Stripe's Refund API, initiate a transfer, or claim provider verification. Admin must supply a real completion reference, date, method, reason and explicit confirmation. The amount cannot exceed verified collections minus completed and historical pending refunds. New records are completed in one transaction; old pending refund requests remain preserved for review. Refunds are allowed only on closed/completed orders, not as a substitute for cancellation.

Cancelled/rejected orders retain original totals and payment history but request no further payment. Collection, refund and fulfillment states remain separate. Reports count verified collections and completed refunds using their documented verification dates; net collections are not profit.

## Installation and verification

Back up the existing database and run **php tools/migrate.php --apply**. Migration 029 is additive. Never edit an already applied migration. Configure the reservation maintenance schedule separately on each deployed host; the repository does not silently install a system scheduler.

Run **npm ci**, **npm run test:core**, and **php tests/stripe-demo.php**. The core suite uses disposable databases and simulated payment responses, including a concurrent last-pair checkout. Browser suites load project-local dependencies rather than temporary package folders. Review Customer/Admin desktop/mobile screens and real provider test-mode callback delivery before release. Keep live-payment authorization disabled during development and presentation.
