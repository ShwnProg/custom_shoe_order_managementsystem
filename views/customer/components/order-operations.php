<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 * @var array|null $order
 * @var array|null $readyOrder
 */

if(!AdminOperations::enabled($conn))return;
$ops=new AdminOperations($conn);$opKind=!empty($readyOrder)?'ready':'request';$opOrder=$ops->order($opKind,(int)(($readyOrder??null)?$readyOrder['id']:$order['id']));
$opId=(int)$opOrder['id'];$opWork=$ops->work($opKind,$opOrder);$opActor=(int)$currentUser['user_id'];$opAdmin=!empty($adminArea);
$opPayments=$ops->query('SELECT p.id,p.entry_kind,p.amount_centavos,p.method,p.reference,p.payment_date,p.status,p.reason,p.proof_mime,p.verified_at,u.firstname,u.lastname,v.firstname AS verifier_firstname,v.lastname AS verifier_lastname FROM admin_payments p JOIN users u ON u.user_id=p.submitted_by LEFT JOIN users v ON v.user_id=p.verified_by WHERE order_kind=? AND order_id=? ORDER BY p.id DESC',[$opKind,$opId])->fetchAll(PDO::FETCH_ASSOC);
$opTotals=$ops->totals($opKind,$opId);$opDue=$opOrder['due_centavos'];
$opRules=OrderManagement::rules($opKind,$opOrder,$opWork,$opTotals['received']);
$opPending = count(array_filter($opPayments, static fn($p) => $p['entry_kind']==='payment' && $p['status']==='pending'));
$opPaymentStage=$opDue!==false&&!in_array($opOrder['status'],['under_review','changes_requested','quoted','declined','rejected','cancelled'],true);
$opCanPay=$opPaymentStage&&!$opWork['legacy_verified']&&!$opPending&&$opTotals['received']<(int)$opDue;
$opRecordPayment=$opPaymentStage&&$opTotals['received']<(int)$opDue;
$opRefundable=max(0,$opTotals['received']-$opTotals['refunded']-$opTotals['refund_pending']);
$opRecordRefund=(in_array($opOrder['status'],['cancelled','rejected','completed'],true)||$opWork['fulfillment']==='completed')&&$opRefundable>0;
$opStripe=new StripePayments($conn);$opLegacyStripeActive=$opStripe->active($opKind,$opId);
$opCardActive=(new StripeCardPayments($conn))->active($opKind,$opId);
$opStripeActive=$opLegacyStripeActive?:$opCardActive;
$opStripeReady=StripeCardPayments::available($conn);
$opStripeCanPay=($opOrder['payment_method']??'card')!=='cod'&&$opCanPay&&($opKind==='request'?$opOrder['status']==='accepted':$opOrder['status']==='awaiting_payment');
$opContext=$context??[];
$opFields=static function()use($opKind,$opId,$opWork,$opAdmin,$opContext):void{ ?>
 <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="order_kind" value="<?= $opKind ?>"><input type="hidden" name="order_id" value="<?= $opId ?>"><input type="hidden" name="work_version" value="<?= (int)$opWork['version'] ?>">
 <?php if($opAdmin)foreach($opContext as $k=>$v): ?><input type="hidden" name="<?= request_escape($k) ?>" value="<?= request_escape($v) ?>"><?php endforeach;
};
$opAction=app_url('controllers/admin_operations.php');
?>
<?php if($opAdmin&&$opKind==='request'&&$opOrder['shoe_source']!=='studio'&&in_array($opOrder['status'],['quoted','declined'],true)&&$ops->can($opActor,'review')): ?>
<section class="request-panel"><details><summary>Revise an unaccepted quote</summary><p>Withdraw this quote before preparing a replacement. The previous amounts and instructions remain in the activity log. Accepted quotes cannot be changed here.</p><form method="post" action="<?= request_escape($opAction) ?>"><?php $opFields(); ?><div class="request-field"><label for="amend-reason">Reason for revising the quote</label><textarea id="amend-reason" name="reason" maxlength="1500" required></textarea></div><button class="request-secondary" name="action" value="quote_amend" data-admin-confirm disabled>Withdraw quote for revision</button></form></details></section>
<?php endif; ?>
<?php if(DeliveryWorkflow::managed($opOrder)&&$opAdmin&&in_array($opOrder['status'],['accepted','in_production','quality_check','shipped','completed','paid','cod_pending','awaiting_payment','cancelled'],true)){$wfKind=$opKind;$wfOrder=$opOrder;require __DIR__.'/delivery-workflow-panel.php';} ?>
<?php if(empty($opDeferWorkspace)) require __DIR__ . '/order-payment-records.php'; ?>
<?php if(!$opAdmin&&$opKind==='ready'&&!empty($customerReadyDetail)&&!empty($readyCodDetail))require __DIR__.'/customer-fulfillment.php'; ?>
<?php if(!$opAdmin&&$opKind==='request'&&($opPaymentStage||$opPayments)):require __DIR__.'/customer-fulfillment.php';endif; ?>
<?php if($opKind==='request' && $opOrder['shoe_source']!=='studio'):
$referenceRevisions=$ops->query('SELECT revision,configuration_snapshot,notes,created_at FROM admin_design_revisions WHERE request_id=? ORDER BY revision DESC',[$opId])->fetchAll(PDO::FETCH_ASSOC);
if($referenceRevisions): ?><details class="request-panel"><summary>Reference revision history</summary>
<?php foreach($referenceRevisions as $referenceRevision):$referenceSnapshot=json_decode($referenceRevision['configuration_snapshot'],true); ?>
<article><h3>Revision <?= (int)$referenceRevision['revision'] ?></h3><p><?= request_escape($referenceRevision['notes']) ?></p><div class="request-review-images">
<?php $revRefTotal=CustomDesignRequests::referenceCount(array_keys($referenceSnapshot['images']??[])); foreach($referenceSnapshot['images']??[] as $imageKind=>$image): $revImgLabel=CustomDesignRequests::imageLabel($imageKind,$revRefTotal); ?><a data-image-preview aria-haspopup="dialog" href="<?= request_escape(app_url('controllers/operation_image.php?id='.$opId.'&revision='.$referenceRevision['revision'].'&kind='.$imageKind)) ?>"><img width="180" height="135" alt="<?= request_escape($revImgLabel) ?>" src="<?= request_escape(app_url('controllers/operation_image.php?id='.$opId.'&revision='.$referenceRevision['revision'].'&kind='.$imageKind)) ?>"><span><?= request_escape($revImgLabel) ?></span></a><?php endforeach; ?></div></article>
<?php endforeach; ?></details><?php endif;endif; ?>
<?php if(empty($opDeferWorkspace)) require __DIR__ . '/order-workspace.php'; ?>
<?php if(empty($opDeferSecondary)) require __DIR__.'/delivery-cancellation.php'; ?>
<?php require __DIR__.'/refund-panel.php'; ?>
