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
 * @var bool $opPaymentStage
 * @var array $opPayments
 * @var int $opPending
 * @var bool $opRecordPayment
 * @var bool $opRecordRefund
 * @var int $opRefundable
 * @var array|null $opStripeActive
 * @var array $opTotals
 * @var array $opWork
 */
 require_once __DIR__.'/icon.php'; if($opAdmin || $opPaymentStage || $opPayments || $opKind==='ready'): ?>
<section class="request-panel ops-panel order-payment-card" aria-labelledby="payment-records-title">
 <?php if(!$opAdmin):require __DIR__.'/customer-payment-summary.php';else:
 $opClosedOrder = in_array($opOrder['status'], ['cancelled', 'rejected'], true);
 $opBalanceCentavos = $opDue !== false ? max(0, (int) $opDue - $opTotals['received']) : null;
 $opSettled = !$opClosedOrder && $opDue !== false && $opBalanceCentavos === 0 && (int) $opDue > 0;
 ?>
 <div class="order-payment-head">
  <div>
   <h2 id="payment-records-title">Payments</h2>
   <p>Card payments are confirmed by Stripe. Review collections and refunds below.</p>
  </div>
  <?php if ($opSettled): ?>
   <span class="ui-badge ui-badge--success">Paid in full</span>
  <?php elseif ($opClosedOrder): ?>
   <span class="ui-badge ui-badge--neutral">Closed</span>
  <?php elseif ($opDue !== false): ?>
   <span class="ui-badge ui-badge--warning">Balance due</span>
  <?php endif; ?>
 </div>
 <?php if(!$opSettled&&!empty($opWork['reservation_expires_at'])&&$opWork['stock_state']==='reserved'): ?><p class="ready-payment-note">These shoes are temporarily reserved. Complete payment within one hour of checkout or quote acceptance. An unfinished payment is checked before stock is released.</p><?php elseif($opWork['stock_state']==='released'&&!in_array($opOrder['status'],['cancelled','rejected','completed'],true)&&($opKind==='ready'||($opOrder['shoe_source']??'')==='catalog')): ?><p class="ready-payment-note">The unpaid reservation was released. Stock will be checked again when payment is retried.</p><?php endif; ?>
 <?php if($opStripeActive): ?><p class="request-notice">The customer has an open card payment. Ask them to check or close it before recording another payment or cancellation.</p><?php endif; ?>
 <?php $opShop=(new AdminSettings($ops))->get('shop',[]);if(!$opAdmin)foreach(['pickup'=>'Pickup information','contact'=>'Shop contact'] as $settingKey=>$settingLabel):if(empty($opShop[$settingKey])||($settingKey==='pickup'&&!$opPaymentStage))continue; ?><p><strong><?= $settingLabel ?></strong><br><?= nl2br(request_escape($opShop[$settingKey])) ?></p><?php endforeach; ?>
 <?php if($opWork['legacy_verified'] && $opAdmin): ?><p class="request-notice">This order has a historical verified-payment flag. Its original received amount and reference were not recorded. Existing approval is preserved; the ledger below shows only recorded entries.</p><?php endif; ?>
 <dl class="request-pricing order-payment-metrics">
  <div><dt><?= $opClosedOrder?'Original total':'Order total' ?></dt><dd><?= $opDue!==false?request_money((int)$opDue):'Awaiting quote' ?></dd></div>
  <div><dt>Received</dt><dd><?= request_money($opTotals['received']) ?></dd></div>
  <?php if($opTotals['refunded'] > 0): ?><div><dt>Refunded</dt><dd><?= request_money($opTotals['refunded']) ?></dd></div><?php endif; ?>
  <?php if($opTotals['refund_pending'] > 0): ?><div><dt>Pending refunds</dt><dd><?= request_money($opTotals['refund_pending']) ?></dd></div><?php endif; ?>
  <div class="<?= $opSettled ? 'is-settled' : '' ?>"><dt>Balance due</dt><dd><?= $opClosedOrder?'₱0.00':($opDue!==false?request_money((int)$opBalanceCentavos):'Awaiting quote') ?></dd></div>
 </dl>
 <?php if ($opPayments): ?><details class="order-inline-disclosure" <?= $opAdmin&&$opPending?'open':'' ?>><summary><span>Payment history (<?= count($opPayments) ?>)</span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary><?php endif; ?>
 <?php $linkedRefundPayments=[];if(RefundRequests::installed($conn))$linkedRefundPayments=array_column($ops->query('SELECT id,payment_id FROM refund_requests WHERE order_kind=? AND order_id=? AND payment_id IS NOT NULL',[$opKind,$opOrder['id']])->fetchAll(PDO::FETCH_ASSOC),'id','payment_id'); ?>
 <?php foreach($opPayments as $payment): ?>
 <article class="ops-entry"><h3><?= ucfirst($payment['entry_kind']) ?> #<?= (int)$payment['id'] ?> &middot; <?= request_money((int)$payment['amount_centavos']) ?></h3>
 <p><?= request_escape(ucfirst($payment['status']).' / '.strtoupper($payment['method'])) ?> &middot; <?= request_escape($payment['payment_date']??'Date awaiting confirmation') ?><br>Reference: <?= request_escape($payment['reference']?:'Cash / not supplied') ?></p>
 <?php if($payment['reason']): ?><p><?= request_escape($payment['reason']) ?></p><?php endif; ?>
 <?php if($opAdmin): ?><p><small>Submitted by <?= request_escape($payment['firstname'].' '.$payment['lastname']) ?><?php if($payment['verified_at']): ?> &middot; <?= $payment['method']==='card'&&!$payment['verifier_firstname']?'Confirmed automatically by Stripe':'Reviewed by '.request_escape($payment['verifier_firstname'].' '.$payment['verifier_lastname']) ?> on <?= request_escape($payment['verified_at']) ?><?php endif; ?></small></p><?php endif; ?>
 <?php if($payment['proof_mime']&&(!$opAdmin||$ops->can($opActor,'payments'))): ?><a class="request-link" data-image-preview aria-haspopup="dialog" href="<?= request_escape(app_url('controllers/operation_image.php?id='.$payment['id'])) ?>">View payment proof</a><?php endif; ?>
 <?php if($opAdmin&&isset($linkedRefundPayments[$payment['id']])): ?><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'returns']).'&refund='.$linkedRefundPayments[$payment['id']]) ?>">View return/refund request</a><?php endif; ?>
 <?php if($opAdmin&&$payment['status']==='pending'&&!isset($linkedRefundPayments[$payment['id']])&&$ops->can($opActor,'payments')): ?>
 <?php if($payment['method']==='card'&&$payment['entry_kind']==='payment'): ?><p class="request-notice">This payment needs reconciliation. Check the provider reference and stock. If this order cannot be fulfilled, cancel it, reconcile the actual collection, then record the completed external refund. Do not reject money actually received.</p><?php endif; ?>
 <form action="<?= request_escape($opAction) ?>" method="post"><?php $opFields(); ?><input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
 <?php if($payment['entry_kind']==='refund'): ?><div class="request-field"><label for="refund-date-<?= (int)$payment['id'] ?>">Actual refund completion date</label><input id="refund-date-<?= (int)$payment['id'] ?>" type="date" name="refund_date" max="<?= date('Y-m-d') ?>"></div><div class="request-field"><label for="refund-method-<?= (int)$payment['id'] ?>">Actual refund method</label><select id="refund-method-<?= (int)$payment['id'] ?>" name="refund_method"><option value="bank">Bank transfer</option><option value="gcash">GCash</option><option value="cash">Cash</option><option value="card">Card refund recorded externally</option></select></div><div class="request-field"><label for="refund-ref-<?= (int)$payment['id'] ?>">Completed refund reference (except cash)</label><input id="refund-ref-<?= (int)$payment['id'] ?>" name="refund_reference" maxlength="120"></div><?php endif; ?>
 <div class="request-field"><label for="payment-reason-<?= (int)$payment['id'] ?>">Review notes / rejection reason</label><textarea id="payment-reason-<?= (int)$payment['id'] ?>" name="reason" maxlength="1500"></textarea></div>
 <div class="request-actions"><button class="request-primary" name="action" value="payment_verify" data-admin-confirm disabled><?= $payment['entry_kind']==='refund'?'Confirm historical refund completed':($payment['method']==='card'?'Reconcile confirmed Stripe payment':(DeliveryWorkflow::managed($opOrder)&&$payment['method']==='cod'?'Verify COD remittance':'Verify historical collection')) ?></button><button class="request-secondary" name="action" value="payment_reject" data-admin-confirm disabled>Reject entry</button></div>
 </form><?php endif; ?></article>
 <?php endforeach; ?>
 <?php if ($opPayments): ?></details><?php endif; ?>
 <?php if($opAdmin&&!$opStripeActive&&$ops->can($opActor,'payments')):
 $paymentModes=[];
 if($opRecordPayment&&$opKind==='ready'&&$opOrder['payment_method']==='cod'&&$opWork['fulfillment']==='shipped'&&!DeliveryWorkflow::managed($opOrder))$paymentModes['cod_collect']='Record COD collection';
 if($opRecordRefund&&!RefundRequests::blocked($conn,$opKind,(int)$opOrder['id']))$paymentModes['refund_record']='Record completed refund';
 if($opRecordPayment&&!DeliveryWorkflow::managed($opOrder))$paymentModes['payment_reconcile']='Reconcile an external payment';
 foreach($paymentModes as $entryAction=>$entryTitle):$isRefund=$entryAction==='refund_record';$isCOD=$entryAction==='cod_collect';$entryPrefix=str_replace('_','-',$entryAction);
 ?>
 <details class="request-admin-form order-inline-disclosure"><summary><span><?= request_escape($entryTitle) ?></span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary>
 <p><?= $isRefund?'Record a refund already completed through Stripe or another payment service. This does not send money or return shoes to stock.':($isCOD?'Record cash actually collected for this delivery.':'For exceptional or historical payments only. Stripe card payments are confirmed automatically; do not enter them again.') ?></p>
 <form action="<?= request_escape($opAction) ?>" method="post" enctype="multipart/form-data"><?php $opFields(); ?><input type="hidden" name="submission_key" value="<?= bin2hex(random_bytes(16)) ?>">
 <div class="request-two-columns"><div class="request-field"><label for="<?= $entryPrefix ?>-amount">Amount (PHP)</label><input id="<?= $entryPrefix ?>-amount" name="amount" type="number" min=".01" max="<?= request_escape(number_format(($isRefund?$opRefundable:max(0,(int)$opDue-$opTotals['received']))/100,2,'.','')) ?>" step=".01" value="<?= request_escape(number_format(($isRefund?$opRefundable:max(0,(int)$opDue-$opTotals['received']))/100,2,'.','')) ?>" required></div>
 <div class="request-field"><label for="<?= $entryPrefix ?>-date"><?= $isRefund?'Date refunded':'Date collected' ?></label><input id="<?= $entryPrefix ?>-date" name="payment_date" type="date" max="<?= date('Y-m-d') ?>" required></div></div>
 <?php if($isCOD): ?><input type="hidden" name="method" value="cod"><?php else: ?>
 <div class="request-two-columns"><div class="request-field"><label for="<?= $entryPrefix ?>-method"><?= $isRefund?'Refund method':'Payment method' ?></label><select id="<?= $entryPrefix ?>-method" name="method"><option value="card">Card — recorded externally</option><option value="bank">Bank transfer</option><option value="gcash">GCash — recorded externally</option><option value="cash">Cash</option></select></div>
 <div class="request-field"><label for="<?= $entryPrefix ?>-reference"><?= $isRefund?'Completed refund reference':'External payment reference' ?></label><input id="<?= $entryPrefix ?>-reference" name="reference" maxlength="120" required></div></div>
 <?php endif; ?>
 <div class="request-field"><label for="<?= $entryPrefix ?>-reason"><?= $isRefund?'Reason for refund':($isCOD?'Collection notes':'Reason for manual reconciliation') ?></label><textarea id="<?= $entryPrefix ?>-reason" name="reason" maxlength="1500" rows="2" required></textarea></div>
 <p><label><input type="checkbox" name="external_completed" value="1" required> <?= $isRefund?'I confirmed the money has already been returned.':'I confirmed this money was received and is not already recorded.' ?></label></p>
 <button class="request-primary" name="action" value="<?= $entryAction ?>" data-admin-confirm disabled><?= request_escape($entryTitle) ?></button>
 </form></details>
 <?php endforeach;endif; ?>
 <?php endif; ?>
</section>
<?php endif; ?>
