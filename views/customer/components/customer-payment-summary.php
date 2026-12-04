<?php
$summaryLegacy=!empty($opWork['legacy_verified'])&&$opTotals['received']===0;
$summaryStudio=$opKind==='request'&&($opOrder['shoe_source']??'')==='studio';
$summaryPaid=$summaryLegacy||($opDue!==false&&(int)$opDue>0&&$opTotals['received']>=(int)$opDue);
$summaryCOD=($opOrder['payment_method']??'card')==='cod';
$summaryBalance=in_array($opOrder['status'],['cancelled','rejected'],true)?0:($opDue!==false?max(0,(int)$opDue-$opTotals['received']):null);
[$summaryState,$summaryTone]=match(true){
 $opTotals['refunded']>0&&$opTotals['refunded']>=$opTotals['received']=>['Refunded','neutral'],
 $opTotals['refunded']>0=>['Partially refunded','neutral'],
 $opTotals['refund_pending']>0=>['Refund pending','pending'],
 $summaryPaid=>['Paid','paid'],
 $opPending>0=>['Under review','pending'],
 in_array($opOrder['status'],['cancelled','rejected'],true)=>[$opTotals['received']>0?'Payment recorded':'No payment collected','neutral'],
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
 $summaryCOD=>'Pay when your order is delivered.',
 $summaryBalance===0=>'No payment is due for this order.',
 default=>'Complete payment securely through Stripe.',
};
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
 <div class="order-cost-total"><dt><?= in_array($opOrder['status'],['cancelled','rejected'],true)?'Original order total':($opKind==='ready'||$summaryStudio?'Order total':'Accepted quote') ?></dt><dd><?= $opDue!==false?request_money((int)$opDue):($summaryStudio?'Confirm at checkout':'Awaiting quote') ?></dd></div>
 <?php if(!$summaryLegacy): ?>
 <div><dt>Amount paid</dt><dd><?= request_money($opTotals['received']) ?></dd></div>
 <?php if($opTotals['refunded']): ?><div><dt>Refunded</dt><dd><?= request_money($opTotals['refunded']) ?></dd></div><?php endif; ?>
 <?php if($opTotals['refund_pending']): ?><div><dt>Refund awaiting confirmation</dt><dd><?= request_money($opTotals['refund_pending']) ?></dd></div><?php endif; ?>
 <div class="order-cost-balance"><dt>Balance due</dt><dd><?= $summaryBalance!==null?request_money($summaryBalance):($summaryStudio?'Confirm at checkout':'Awaiting quote') ?></dd></div>
 <?php endif; ?>
</dl>
<?php if($summaryStudio&&!empty($fixedStudio)&&!empty($quote['message'])&&$quote['message']!=='Fixed 3D catalog price confirmed at checkout.'): ?><p class="flow-quote-note"><strong>Message from VELTRA</strong><br><?= request_escape($quote['message']) ?></p><?php endif; ?>
<div class="order-payment-method"><?= customer_icon($summaryCOD?'fulfillment':'payments') ?><div><strong><?= request_escape($summaryMethodLabel) ?></strong>
 <p><?= request_escape($summaryMessage) ?></p></div></div>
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
 <?php if($payment['proof_mime']): ?><a href="<?= request_escape(app_url('controllers/operation_image.php?id='.$payment['id'])) ?>">View payment attachment</a><?php endif; ?>
 </article>
 <?php endforeach; ?>
</details>
<?php endif; ?>
