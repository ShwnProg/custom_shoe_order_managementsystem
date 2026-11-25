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

Declines and incomplete fields leave the order unpaid. Interrupted requests retain an idempotency key for safe retries. My Orders provides Continue card payment, Check payment status and Close card payment. A card payment must be closed with Stripe before cancellation or other collection. Late payments for changed/cancelled orders require reconciliation. Refund entries in the project do not call Stripe's refund API.

The return page confirms payment when the customer returns. For background confirmation, install the official Stripe CLI and run:

```powershell
stripe login
stripe listen --events payment_intent.succeeded,payment_intent.payment_failed,payment_intent.canceled,payment_intent.processing,checkout.session.completed,checkout.session.expired --forward-to http://localhost:8000/controllers/stripe_webhook.php
```

Save the listener's signing secret as STRIPE_WEBHOOK_SECRET and leave the listener running. For hosting, register the HTTPS webhook URL in Stripe Workbench and use that endpoint's signing secret. The webhook verifies Stripe signatures against the raw body.

## Verification

- `php tests/stripe-demo.php`: isolated Checkout and PaymentIntent tests with deterministic Stripe transports; ownership, amount/mode checks, success/decline/cancel, timeout recovery, duplicate webhooks and late-payment handling.
- `node --test tests/stripe-demo-browser.test.cjs`: stubbed Stripe SDK with real application pages and PHP order submission; inline fields, validation, Card/COD switching, COD creation, auth/CSRF and responsive layouts.
- `node --test tests/flow-architecture.test.cjs`: account/design/request/quote/payment/production/QC/completion regression with isolated provider transport.

Windows PHP's missing CA configuration was fixed by selecting Git's trusted Mozilla bundle while retaining peer and hostname verification. Authenticated Stripe API access and sandbox creation/retrieval/expiration of Checkout Sessions plus creation/retrieval/cancellation of unpaid PaymentIntents have been verified. Run `php tests/stripe-demo.php --stripe-smoke` to repeat these checks. A completed card payment and external webhook delivery still require end-to-end confirmation.

Official documentation: https://docs.stripe.com/payments/accept-a-payment-deferred?platform=web&type=payment
