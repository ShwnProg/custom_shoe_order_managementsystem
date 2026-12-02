> Historical workflow documentation. New orders use [the three-role delivery workflow](DELIVERY_WORKFLOW.md) and migration 030. The older rules below remain relevant only to preserved pre-revision records.

# VELTRA project flow

VELTRA runs as one PHP/MySQL application with a Three.js editor. Existing authentication, order tables, snapshots, payment records, inventory controls, and audit history remain in use. Apply migrations 021 and 022 after 012-020 for Stripe checkout and inline card fields.

## Customer journey

1. Open Customize and choose **Design in 3D** or **Upload a Design Reference**.
2. In 3D, choose a template, edit its appearance, then choose **Review Design**. Saving a draft is optional.
3. Confirm size, quantity, contact details, pickup/delivery, and notes. The displayed design price is an estimate. Submit directly for review; custom requests do not need a cart.
4. Reference requests use the same review/quote lifecycle. Customer-owned shoes also require receipt and condition inspection before production.
5. In My Orders, review the final quote and accept or decline. Changed design estimates require an explanation in the quote.
6. Open Payments and choose Pay by card. Enter card details in Stripe's secure fields and confirm payment. VELTRA verifies the payment with Stripe before updating the order; customers do not upload payment proof.
7. Track production, quality check, pickup/delivery, and completion. Failed quality checks can return an order for rework.

Guest 3D submissions are held in the PHP session for up to one hour. Sign-in returns the customer to a confirmation page; the system does not submit a paid order automatically. Their browser working draft remains recoverable.

## Ready-made shopping

Ready-made pairs keep a separate cart and checkout. Payment choices are credit/debit card and Cash on Delivery (COD). Selecting Card reveals Stripe's card fields on the checkout page; Pay now prepares the order and confirms the card payment. COD uses Place order and is available for configured delivery orders. Historical payment records remain readable; GCash is not offered for new customer payments.

Older custom designs already in the cart are retained. **Continue customization** opens a recoverable editor session. They are excluded from ready-made checkout and removed from the old cart only after successful authenticated request submission.

## Customer records

My Orders combines both order types, with stage/type/search filters and pagination. Payment, fulfillment, and request status remain distinct internally. **Paid** does not mean **Completed**.

Saved Designs contains actual account-owned designs and device-local legacy designs, labeled accordingly. Working drafts remain local to the browser. Delete removes the saved design, not submitted requests.

Profile saves names/contact details to MySQL. Password changes verify the current password and invalidate other sessions. Google-only accounts use email-verified password recovery to establish a password. Unimplemented preferences, delivery-address storage, two-factor setup, and security-monitoring claims are not displayed.

## Administrator journey

Main navigation: Dashboard, Orders, Payments, Production & Fulfillment, Catalog, and Reports. Activity Log, Settings, and Staff Permissions are under Administration. Existing permissions still apply.

- Orders lists all three submission types with links to the appropriate shared detail screen.
- Payments opens submitted entries requiring verification.
- Production & Fulfillment switches between work-in-progress and dispatch/pickup queues.
- The quote uses the full design estimate as its starting amount for all pairs, including base shoes and options. Pickup cannot have a delivery fee.
- Custom work requires payment verification; customer-owned shoes additionally require receipt/inspection. Fulfillment requires a passed quality check.
- Cancellation preserves history and releases reserved stock once. Refunds must be recorded separately; the system does not transfer money.
- 3D revisions and reference revisions retain prior snapshots and protected images.

## Configuration before actual use

In Administration > Settings, enter the shop contact, pickup location and delivery charge. Configure STRIPE_SECRET_KEY, STRIPE_PUBLISHABLE_KEY and STRIPE_RETURN_BASE_URL in .env. Historical manual-payment notes are retained for Admin but are not displayed to customers. Signed webhooks additionally confirm payments while the browser is closed. This school-project integration remains restricted to Stripe test keys. Configure Google sign-in and email separately.

Font Awesome is served from `src/vendor/fontawesome/` so navigation icons also work without a CDN connection.

## Verification

`node --test tests/flow-architecture.test.cjs` exercises account persistence, session invalidation, saved-design ownership/deletion, 3D submission, quotation acceptance, card settlement with an isolated provider transport, QC rework, pickup completion, reference revisions, guest sign-in recovery, duplicate submissions, and responsive layouts. `php tests/stripe-demo.php` covers payment states, amount/ownership checks, duplicate webhooks, and retry recovery. `node --test tests/stripe-demo-browser.test.cjs` uses a stubbed Stripe SDK to test immediate inline fields, validation, Card/COD switching and actual COD order creation. These do not replace an external Stripe sandbox transaction.

Existing `tests/admin-operations.test.cjs` covers stock, COD, partial payments, refunds, permissions, settings, and financial totals. Google tests validate tokens and local behavior but do not prove a live Google-account login. Email delivery requires its actual external service configuration.

## Presentation walkthrough

Use separate customer and admin browser sessions. Create a design, submit it, request one revision, resubmit, send and accept a quote, pay by card, start production after payment confirmation, complete QC, mark ready for pickup, and complete the order. Also demonstrate ready-made checkout: Card opens secure fields immediately, while delivery COD places an order without card details. Use Stripe test credentials for the school presentation; no live funds are processed by this integration.

## Simplified access model

See [Customer and Admin](TWO_ROLE_MODEL.md) for the current two-role model, navigation, migration and category-specific flows. Quotation and acceptance apply only to reference requests; 3D designs use fixed-price checkout.
