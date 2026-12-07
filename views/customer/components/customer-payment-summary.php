<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var string $opAction
 * @var bool $opAdmin
 * @var int|false $opDue
 * @var Closure $opFields
 * @var string $opKind
 * @var array $opOrder
 * @var array $opPayments
 * @var int $opPending
 * @var array|null $opStripeActive
 * @var bool $opStripeCanPay
 * @var bool $opStripeReady
 * @var array $opTotals
 * @var array $opWork
 * @var array|null $quote
 */

$summaryLegacy=!empty($opWork['legacy_verified'])&&$opTotals['received']===0;
$summaryStudio=$opKind==='request'&&($opOrder['shoe_source']??'')==='studio';
$summaryPaid=$summaryLegacy||($opDue!==false&&(int)$opDue>0&&$opTotals['received']>=(int)$opDue);
$summaryCOD=($opOrder['payment_method']??'card')==='cod';
$summaryBalance=in_array($opOrder['status'],['cancelled','rejected'],true)?0:($opDue!==false?max(0,(int)$opDue-$opTotals['received']):null);
$summaryDueOnDelivery=$summaryCOD&&$summaryBalance>0&&!$summaryPaid&&$opPending===0
    &&!DeliveryWorkflow::paused($opWork)&&!in_array($opWork['fulfillment'],['delivered','completed','cancelled'],true);
$summaryShowSingleTotal=$summaryDueOnDelivery&&(int)$opTotals['received']===0;
[$summaryState,$summaryTone]=match(true){
 $opTotals['refunded']>0&&$opTotals['refunded']>=$opTotals['received']=>['Refunded','neutral'],
 $opTotals['refunded']>0=>['Partially refunded','neutral'],
 $opTotals['refund_pending']>0=>['Refund pending','pending'],
 $summaryPaid=>['Paid','paid'],
 $opPending>0=>['Under review','pending'],
 in_array($opOrder['status'],['cancelled','rejected'],true)=>[$opTotals['received']>0?'Payment recorded':'No payment collected','neutral'],
 $summaryCOD&&in_array($opWork['fulfillment'],['delivered','completed'],true)=>['COD collection pending','pending'],
 $summaryCOD=>['Pay on delivery','neutral'],
 $opStripeActive!==null=>['Payment in progress','pending'],
 $summaryBalance===0=>['No payment due','neutral'],
 default=>['Payment due','pending'],
};
$summaryLatest=null;foreach($opPayments as $summaryPayment)if($summaryPayment['entry_kind']==='payment'&&$summaryPayment['status']==='verified'){$summaryLatest=$summaryPayment;break;}
$summaryMethod=$summaryLatest['method']??($opOrder['payment_method']??'card');
if(!$summaryPaid&&!$summaryCOD&&$opStripeCanPay)$summaryMethod='card';
$summaryMethodLabel=['card'=>'Credit or debit card','cod'=>'Cash on Delivery','cash'=>'Cash','gcash'=>'GCash','bank'=>'Bank transfer'][$summaryMethod]??'Payment';
$summaryMessage=match(true){
 DeliveryWorkflow::paused($opWork)=>'This order is paused for review. Recorded payments are preserved; VELTRA will confirm the next step.',
 $summaryLegacy=>'Payment verified. Contact the shop for the original receipt.',
 $summaryPaid=>($summaryLatest&&$summaryLatest['verified_at']?'Confirmed on '.date('M j, Y',strtotime($summaryLatest['verified_at'])):'Payment confirmed'),
 $opPending>0=>'Your payment record is awaiting review.',
 in_array($opOrder['status'],['cancelled','rejected'],true)=>'No further payment is requested for this order.',
 $summaryDueOnDelivery=>'Pay in cash when your order arrives.',
 $summaryCOD&&in_array($opWork['fulfillment'],['delivered','completed'],true)=>'VELTRA will update this summary once the collection is verified.',
 $summaryBalance===0=>'No payment is due for this order.',
 default=>'Complete payment securely through Stripe.',
};
$summarySwitchMethods=ReadyPairOrders::checkoutMethods($conn);
$summaryFulfillment=$opKind==='ready'?($opOrder['fulfillment']??'delivery'):(json_decode($opOrder['shoe_snapshot']??'null',true)['request_details']['fulfillment']??'delivery');
if($summaryFulfillment==='pickup')unset($summarySwitchMethods['cod']);
$summaryCanSwitch=!$opAdmin&&!$summaryPaid&&!$summaryLegacy&&$opTotals['received']===0&&$opTotals['refund_pending']===0&&$opPending===0&&!$opStripeActive
    &&$opWork['fulfillment']==='unconfirmed'&&empty($opWork['confirmed_at'])&&!DeliveryWorkflow::paused($opWork)
    &&count($summarySwitchMethods)>1
    &&($opKind==='ready'?in_array($opOrder['status'],['awaiting_payment','cod_pending'],true):(DeliveryWorkflow::installed($conn)&&$opOrder['status']==='accepted'));
$summaryCurrentChoice=$summaryCOD?'cod':'card';
?>
<div class="order-panel-heading"><h2 id="payment-records-title"><?= $opKind==='ready'?'Order summary':'Payment summary' ?></h2><span class="order-payment-badge" data-tone="<?= $summaryTone ?>"><?php if($summaryTone==='paid')echo customer_icon('check'); ?><?= request_escape($summaryState) ?></span></div>
<dl class="order-costs">
 <?php if($opKind==='ready'): ?>
 <div><dt>Subtotal</dt><dd><?= request_money((int)$opOrder['subtotal_centavos']) ?></dd></div>
 <div><dt><?= $opOrder['fulfillment']==='pickup'?'Store pickup':'Delivery' ?></dt><dd><?= (int)$opOrder['delivery_centavos']===0?'Free':request_money((int)$opOrder['delivery_centavos']) ?></dd></div>
 <?php elseif($summaryStudio&&!empty($fixedStudio)&&$quote): ?>
 <div><dt>Shoes &amp; customization</dt><dd><?= request_money((int)$quote['customization_centavos']) ?></dd></div>
 <div><dt><?= ($shoe['request_details']['fulfillment']??'')==='pickup'?'Store pickup':'Delivery' ?></dt><dd><?= (int)$quote['delivery_centavos']===0?'Free':request_money((int)$quote['delivery_centavos']) ?></dd></div>
 <?php endif; ?>
 <?php if($summaryShowSingleTotal): ?>
 <div class="order-cost-total order-cost-on-delivery"><dt>Due on delivery</dt><dd><?= request_money($summaryBalance) ?></dd></div>
 <?php else: ?>
 <div class="order-cost-total"><dt><?= in_array($opOrder['status'],['cancelled','rejected'],true)?'Original order total':($opKind==='ready'||$summaryStudio?'Order total':'Accepted quote') ?></dt><dd><?= $opDue!==false?request_money((int)$opDue):($summaryStudio?'Confirm at checkout':'Awaiting quote') ?></dd></div>
 <?php if(!$summaryLegacy): ?>
 <div><dt>Amount paid</dt><dd><?= request_money($opTotals['received']) ?></dd></div>
 <?php if($opTotals['refunded']): ?><div><dt>Refunded</dt><dd><?= request_money($opTotals['refunded']) ?></dd></div><?php endif; ?>
 <?php if($opTotals['refund_pending']): ?><div><dt>Refund awaiting confirmation</dt><dd><?= request_money($opTotals['refund_pending']) ?></dd></div><?php endif; ?>
 <div class="order-cost-balance<?= $summaryDueOnDelivery?' order-cost-on-delivery':'' ?>"><dt><?= $summaryDueOnDelivery?'Due on delivery':'Balance due' ?></dt><dd><?= $summaryBalance!==null?request_money($summaryBalance):($summaryStudio?'Confirm at checkout':'Awaiting quote') ?></dd></div>
 <?php endif; endif; ?>
</dl>
<?php if($summaryStudio&&!empty($fixedStudio)&&!empty($quote['message'])&&$quote['message']!=='Fixed 3D catalog price confirmed at checkout.'): ?><p class="flow-quote-note"><strong>Message from VELTRA</strong><br><?= request_escape($quote['message']) ?></p><?php endif; ?>
<div class="order-payment-method-block<?= $summaryCOD?' order-payment-method-block--cod':'' ?>">
 <div class="order-payment-method"><?= customer_icon($summaryCOD?'fulfillment':'payments') ?><div class="order-payment-method__copy"><strong><?= request_escape($summaryMethodLabel) ?></strong><p><?= request_escape($summaryMessage) ?></p></div></div>
 <?php if($summaryCanSwitch): ?>
 <details class="payment-method-switch">
  <summary class="payment-method-switch__trigger"><span>Change payment option</span><?= customer_icon('chevron', 'payment-method-switch__chevron') ?></summary>
  <form class="payment-method-switch__form" method="post" action="<?= request_escape($opAction) ?>">
   <?php $opFields(); ?>
   <fieldset class="payment-method-switch__options">
    <legend class="sr-only">Choose a payment option</legend>
    <?php foreach($summarySwitchMethods as $methodKey=>$methodLabel):
     $methodHint=$methodKey==='cod'?'Pay in cash when your order is delivered.':'Pay securely online by card through Stripe.';
    ?>
    <label class="payment-method-option">
     <input type="radio" name="payment_method" value="<?= request_escape($methodKey) ?>" <?= $summaryCurrentChoice===$methodKey?'checked':'' ?> required>
     <span><strong><?= request_escape($methodLabel) ?></strong><small><?= request_escape($methodHint) ?></small></span>
    </label>
    <?php endforeach; ?>
   </fieldset>
   <p class="order-muted payment-method-switch__hint">Your total stays the same. You can change this before VELTRA confirms your order.</p>
   <button type="submit" name="action" value="switch_payment_method" class="request-secondary payment-method-switch__submit">Save payment option</button>
  </form>
 </details>
 <?php endif; ?>
</div>
<?php if(!empty($opWork['reservation_expires_at'])&&$opWork['stock_state']==='reserved'): ?><p class="ready-payment-note">These shoes are temporarily reserved. Complete payment within one hour of checkout or quote acceptance. An unfinished payment is checked before stock is released.</p><?php elseif($opWork['stock_state']==='released'&&!in_array($opOrder['status'],['cancelled','rejected','completed'],true)&&($opKind==='ready'||($opOrder['shoe_source']??'')==='catalog')): ?><p class="ready-payment-note">The unpaid reservation was released. Stock will be checked again when payment is retried.</p><?php endif; ?>
<?php if($opStripeReady&&($opStripeCanPay||$opStripeActive)):require __DIR__.'/order-card-payment.php';elseif(!$summaryPaid&&!$summaryCOD&&$opStripeCanPay): ?><p class="request-notice" role="status">Card payments are temporarily unavailable. Please try again later or contact VELTRA for help.</p><?php endif; ?>
<?php if($opStripeActive): ?><p class="order-muted order-payment-help">You can check payment status or close an unfinished payment before trying another method.</p><?php endif; ?>
<?php if($opPayments): ?>
<details class="order-receipt"><summary>Payment history <span><?= count($opPayments) ?></span><?= customer_icon('chevron') ?></summary>
 <?php foreach($opPayments as $payment):$receiptStatus=$payment['status']==='verified'?'Confirmed':ucfirst($payment['status']); ?>
 <article class="order-receipt-entry"><div><strong><?= $payment['entry_kind']==='refund'?'Refund':'Payment' ?></strong><strong><?= request_money((int)$payment['amount_centavos']) ?></strong></div>
 <p><?= request_escape($receiptStatus.' / '.(['card'=>'Card','cod'=>'Cash on Delivery','gcash'=>'GCash','cash'=>'Cash','bank'=>'Bank transfer'][$payment['method']]??$payment['method'])) ?><?php if($payment['payment_date']): ?> &middot; <?= date('M j, Y',strtotime($payment['payment_date'])) ?><?php endif; ?></p>
 <?php if($payment['reference']): ?><dl><dt>Reference</dt><dd class="order-reference"><?= request_escape($payment['reference']) ?></dd></dl><?php endif; ?>
 <?php if($payment['reason']&&$payment['status']!=='verified'): ?><p><?= request_escape($payment['reason']) ?></p><?php endif; ?>
 <?php if($payment['proof_mime']): ?><a data-image-preview aria-haspopup="dialog" href="<?= request_escape(app_url('controllers/operation_image.php?id='.$payment['id'])) ?>">View payment attachment</a><?php endif; ?>
 </article>
 <?php endforeach; ?>
</details>
<?php endif; ?>
