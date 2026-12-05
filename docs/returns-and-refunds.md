# Returns and refunds

Apply the additive `033_return_refund_requests.sql` migration using the normal migration tool. Back up the database first. Existing orders and historical payment/refund entries remain intact.

Customers request cancellation/refund for a paid card order before shipment. Requests made after confirmation or during production still require Admin approval. Delivered paid card and COD orders have a standard seven-day online request window, measured from the recorded delivery timestamp. There is no automatic approval. Defect/warranty support remains available after that window; this is a store workflow, not a statutory deadline.

Admin uses **Orders → Returns & Refunds** to review, reject, approve a refund without return (with an explanation), or assign a return to active Staff. Assigned Staff records physical receipt and uploads inspection findings. Admin makes the financial decision. No returned shoes are automatically added to sellable stock.

Approval reserves a positive amount within verified collections minus completed and pending refunds. Card payouts use the original linked Stripe PaymentIntent, the configured payment environment, and a durable idempotency key per payment allocation. They are marked refunded only after all Stripe allocations succeed. Original order totals, designs and history remain unchanged. Cancellation approval closes the order using the existing reservation logic.

Enable **refund.created**, **refund.updated**, and **refund.failed** on the existing signed Stripe webhook endpoint (`controllers/stripe_webhook.php`). Admin can also check a processing refund from its detail page. Optionally schedule `php tools/reconcile-refunds.php` every five minutes to reconcile processing payouts when webhook delivery is interrupted. The command does not start newly approved refunds.

For localhost development, `npm run webhooks:start` obtains the real Stripe CLI signing secret privately and starts the background event listener, including all three refund events. `npm run webhooks:status` shows its connection and last HTTP delivery status. Restart it after restarting Windows. See `docs/STRIPE_SETUP.md`; hosted endpoints use their own signing secret and HTTPS URL.

Unknown network outcomes reuse the same key. After 23 hours without a stored Stripe refund ID, automatic retries stop and require provider reconciliation because provider idempotency retention is limited. A new attempt is permitted only after a linked provider refund has explicitly failed or been canceled. Do not manually issue another Stripe refund while a request is unresolved.

For an interrupted response, Admin can open **Reconcile an existing Stripe refund**, enter its `re_...` ID from Stripe, and check its status. The application verifies the saved allocation, original PaymentIntent, amount, currency and metadata before crediting it. This action never creates another payout.

COD refunds are paid externally by Admin through the agreed payout method. Admin records the actual date and unique reference/receipt and confirms the customer has received the money. Historical manual refund forms cannot alter payouts reserved by a customer request.

Run `node --test tests/refund-workflow.test.cjs` and `npm run test:core`. Financial tests use disposable databases and a simulated Stripe transport; they do not transfer real money.
