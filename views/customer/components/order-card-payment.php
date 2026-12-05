<?php
/**
 * View context supplied by the including page/controller.
 * @var array|null $opCardActive
 * @var int|false $opDue
 * @var Closure $opFields
 * @var array|null $opLegacyStripeActive
 * @var array $opTotals
 */
 if($opLegacyStripeActive): ?>
<form method="post" action="<?= request_escape(app_url('controllers/stripe_payment.php')) ?>"><?php $opFields(); ?><input type="hidden" name="attempt" value="<?= request_escape($opLegacyStripeActive['id']) ?>">
<div class="request-actions"><button class="request-primary" name="action" value="start">Continue checkout</button><button class="request-secondary" name="action" value="check">Check payment status</button><button class="request-secondary" name="action" value="close">Close checkout</button></div></form>
<?php else: ?>
<?php if(!in_array($opCardActive['state']??'',['processing','requires_capture'],true)): ?>
<form data-order-card-form data-stripe-key="<?= request_escape(StripeCardPayments::publishableKey()) ?>" data-amount="<?= max(0,(int)$opDue-$opTotals['received']) ?>" method="post" action="<?= request_escape(app_url('controllers/card_payment.php')) ?>">
<?php $opFields(); ?><input type="hidden" name="action" value="prepare">
<button type="button" class="request-primary" data-open-card><?= $opCardActive?'Continue card payment':'Pay by card' ?></button>
<div data-card-fields class="ready-card-fields" hidden><h3>Card details</h3><div data-card-element></div><p>Your card details are handled securely by Stripe.</p></div>
<p data-card-error class="request-error" role="alert" hidden></p>
<button type="submit" class="request-primary" hidden>Pay <?= request_money(max(0,(int)$opDue-$opTotals['received'])) ?></button>
</form>
<script src="<?= request_escape(app_url('src/js/card-payment.js?v=payment-response-3')) ?>" defer></script>
<?php endif; ?>
<?php if($opCardActive): ?>
<form method="post" action="<?= request_escape(app_url('controllers/card_payment.php')) ?>"><?php $opFields(); ?><input type="hidden" name="attempt" value="<?= request_escape($opCardActive['id']) ?>">
<div class="request-actions"><button class="request-secondary" name="action" value="check">Check payment status</button><button class="request-secondary" name="action" value="close">Close card payment</button></div></form>
<?php endif; ?>
<?php endif; ?>
