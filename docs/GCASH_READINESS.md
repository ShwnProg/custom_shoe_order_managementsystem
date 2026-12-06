# GCash integration readiness

GCash is not enabled in the Stripe test account currently configured for VELTRA. This is a provider prerequisite; no GCash customer option has been enabled.

## Verified on December 6, 2026

- The configured Stripe account reports business country `US`.
- Its active payment-method configuration exposes no GCash settings or capability.
- Preparing an **unconfirmed** PHP-denominated PaymentIntent with `payment_method_types[]=gcash` returned HTTP 400 on both the application's API version (`2025-02-24.acacia`) and the account's default version.
- Stripe returned `payment_intent_invalid_parameter` for `payment_method_types`, explaining that the payment-method type is invalid and that Dashboard activation or preview access may be required.
- No money was charged and no application orders were created by these probes.

## Required before implementation

Confirm GCash availability with Stripe for the actual merchant account, business country and PHP currency, and obtain any required preview access. Check Stripe Dashboard → Settings → Payment methods. Do not change the business country to inaccurate information to obtain access.

Once access is available, verify Stripe's account-specific integration and refund requirements before enabling the method. The implementation must cover redirect/return handling, ownership and amount checks, asynchronous webhook confirmation, abandoned or failed payments, stock reservation recovery, payment switching, and refunds across all four VELTRA order journeys. Existing card-only records must retain their original meaning.

Current Card and COD checkout, existing orders, payment records, and refund processing remain unchanged. A public product announcement does not establish this merchant account's eligibility.

References:
- https://docs.stripe.com/payments/payment-methods/payment-method-support
- https://docs.stripe.com/api/payment_method_configurations/object
