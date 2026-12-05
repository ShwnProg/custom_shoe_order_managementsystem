# VELTRA card payments

Customer payment choices are **Credit or debit card** and **Cash on Delivery (COD)**. Selecting Card reveals Stripe's secure Payment Element inside checkout. The customer enters card details before choosing **Pay now**. COD uses **Place order** and is enabled for delivery when a delivery fee has been configured. No GCash option or proof-upload step is offered to customers.

The initial delivery fee is PHP 100, managed by the administrator in Shop Settings. It applies to new card and COD delivery orders. Pickup is free of delivery charges; changing the fee does not rewrite existing order totals.

Custom requests retain review and quotation before payment. After accepting a quote, the customer opens Payments, chooses **Pay by card**, and enters card details in the order page. Production still requires confirmed payment and any required shoe inspection.

## Configuration

Keep these values in the root `.env` and never commit that file:

```dotenv
STRIPE_SECRET_KEY=sk_test_replace_locally
STRIPE_PUBLISHABLE_KEY=pk_test_replace_locally
STRIPE_RETURN_BASE_URL=http://localhost:8000
STRIPE_WEBHOOK_SECRET=whsec_replace_when_configuring_webhooks
```

The public key is intentionally sent to Stripe.js. The secret key stays on PHP. Card numbers, expiry and CVC remain inside Stripe's iframe and are never submitted to VELTRA. Use the complete project root URL, including a subdirectory if applicable, for the return base.

PHP cURL must trust Stripe's HTTPS certificate. The integration uses STRIPE_CA_BUNDLE when configured, otherwise a configured cURL/environment CA bundle. On standalone Windows PHP without a CA path, it reuses Git's maintained Mozilla bundle at `C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt`. On other systems it falls back to cURL's normal trust configuration. SSL peer and hostname verification remain enabled. If Git is not installed, configure an absolute STRIPE_CA_BUNDLE path to a trusted, maintained CA bundle; do not disable certificate verification.

Apply migrations `021_stripe_demo.sql` and `022_stripe_card_fields.sql` after migrations 012-020. Both have already been applied to the local project database during implementation. They add payment-attempt tables without rewriting existing order records. Historical payment records remain readable.

The application continues to enforce Stripe **test keys** for the school project. Removing demonstration wording from customer screens does not turn on real charging. For a sandbox presentation, use Stripe's test card `4242 4242 4242 4242`, any future expiry and any three-digit CVC; never use real card details.

## Confirmation and recovery

The server calculates amounts from the saved order or accepted quote. Only a matching, server-retrieved Stripe PaymentIntent with `status=succeeded`, correct currency/amount/metadata and sandbox mode can credit the ledger. Browser redirects alone never prove payment. Duplicate returns and webhook deliveries cannot credit an order twice.

Declines and incomplete fields leave the order unpaid. Interrupted requests retain an idempotency key for safe retries. My Orders provides Continue card payment, Check payment status and Close card payment. A card payment must be closed with Stripe before cancellation or other collection. Late payments for changed/cancelled orders require reconciliation. Approved customer refund requests in Returns & Refunds call Stripe's refund API; historical manual refund entries only record externally completed payouts.

The return page confirms payment when the customer returns. Local background confirmation uses the official Stripe CLI. A verified copy is installed privately under `storage/stripe-cli`; on another computer install the [official Stripe CLI](https://docs.stripe.com/stripe-cli), place it on PATH, or set `STRIPE_CLI_BINARY` to its executable.

Run these from the project directory:

```powershell
npm run webhooks:start
npm run webhooks:status
# Only when intentionally stopping local background delivery:
npm run webhooks:stop
```

The start command uses the existing development/test key privately, obtains the actual listener signing secret from Stripe, and updates only `STRIPE_WEBHOOK_SECRET` in `.env`. It never prints credentials. It forwards payment, Checkout, and refund events to `http://localhost:8000/controllers/stripe_webhook.php` (or the loopback `STRIPE_RETURN_BASE_URL` including any project prefix). The background supervisor reconnects if the CLI exits and reports delivery status without saving raw provider payloads. Restart the PHP app and run `npm run webhooks:start` after restarting Windows. A local computer cannot receive Stripe events while powered off.

For hosted production, register the public HTTPS webhook URL in Stripe Workbench and use that endpoint's own signing secret. The local helper deliberately refuses live/production configuration and public forwarding destinations. The handler continues to verify signatures against the raw body, timestamp tolerance, and payment environment.

The listener includes `payment_intent.succeeded`, `payment_intent.payment_failed`, `payment_intent.canceled`, `payment_intent.processing`, `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.expired`, `refund.created`, `refund.updated`, and `refund.failed`.

## Verification

- `php tests/stripe-demo.php`: isolated Checkout and PaymentIntent tests with deterministic Stripe transports; ownership, amount/mode checks, success/decline/cancel, timeout recovery, duplicate webhooks and late-payment handling.
- `node --test tests/stripe-demo-browser.test.cjs`: stubbed Stripe SDK with real application pages and PHP order submission; inline fields, validation, Card/COD switching, COD creation, auth/CSRF and responsive layouts.
- `node --test tests/flow-architecture.test.cjs`: account/design/request/quote/payment/production/QC/completion regression with isolated provider transport.
- `node --test tests/stripe-webhook-tools.test.cjs`: safe private configuration updates and loopback-only event forwarding.
- `node tools/test-stripe-webhook.cjs --stripe-test`: explicit external acceptance check. Creates a PHP 100 test-card payment and full refund in a disposable database, deliberately interrupts the API response, and verifies that an actual Stripe webhook confirms the refund exactly once without an open customer browser. Never uses live money or real orders.

Windows PHP's missing CA configuration was fixed by selecting Git's trusted Mozilla bundle while retaining peer and hostname verification. Authenticated Stripe API access, sandbox creation/retrieval/expiration of Checkout Sessions, creation/retrieval/cancellation of unpaid PaymentIntents, and an actual test-card payment/full refund with external webhook confirmation have been verified. Run `php tests/stripe-demo.php --stripe-smoke` for API checks and `npm run test:webhooks:sandbox` for the explicit external webhook acceptance check. These checks do not authorize live charging.

Official documentation: https://docs.stripe.com/payments/accept-a-payment-deferred?platform=web&type=payment
