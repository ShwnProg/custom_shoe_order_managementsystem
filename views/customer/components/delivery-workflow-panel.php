<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $currentUser
 * @var string $wfKind
 * @var array $wfOrder
 */

require_once __DIR__.'/icon.php';
$wfOps=new AdminOperations($conn);$wfId=(int)$wfOrder['id'];$wfWork=$wfOps->work($wfKind,$wfOrder);
if(RefundRequests::blocked($conn,$wfKind,$wfId)){
    $pausedRefund=(new RefundRequests($conn))->latest($wfKind,$wfId);
    $canReviewRefund=AdminAccess::allowed($conn,(int)$currentUser['user_id'])||(int)($pausedRefund['assignee']?:$wfWork['assignee'])===(int)$currentUser['user_id'];
    $reviewRefundUrl=AdminAccess::allowed($conn,(int)$currentUser['user_id'])?admin_request_url(['view'=>'returns']):app_url('views/staff/workspace.php?view=returns');
    ?><section class="request-panel"><h2>Return/refund in progress</h2><p>Order actions are paused while this request is resolved.</p><?php if($canReviewRefund): ?><a class="request-secondary" href="<?= request_escape($reviewRefundUrl.'&refund='.$pausedRefund['id']) ?>">View request</a><?php else: ?><p class="order-muted">Admin is reviewing the next step.</p><?php endif; ?></section><?php return;
}
$wfAdmin=AdminAccess::allowed($conn,(int)$currentUser['user_id']);$wfStage=$wfWork['fulfillment'];
$wfClosed=in_array($wfOrder['status'],['cancelled','rejected','completed'],true)||in_array($wfStage,['cancelled','completed'],true);
$wfStaff=$wfAdmin&&!$wfClosed?(new DeliveryWorkflow($conn))->staffAssignmentOptions():[];
$wfAssigned = !empty($wfWork['assignee']);
$wfName=$wfAssigned?$wfOps->query("SELECT CONCAT_WS(' ',firstname,lastname) FROM users WHERE user_id=?",[$wfWork['assignee']])->fetchColumn():($wfWork['confirmed_at']?'Admin':'Not assigned');
$wfFields=static function()use($wfKind,$wfId,$wfWork):void{ ?>
<input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="order_kind" value="<?= request_escape($wfKind) ?>"><input type="hidden" name="order_id" value="<?= $wfId ?>"><input type="hidden" name="work_version" value="<?= (int)$wfWork['version'] ?>">
<?php };
$wfEligible=($wfKind==='ready'||$wfOrder['status']==='accepted')&&(($wfOrder['payment_method']??'card')==='cod'||$wfOps->totals($wfKind,$wfId)['received']>=(int)$wfOrder['due_centavos']);
$wfPaidAmount=$wfOps->totals($wfKind,$wfId)['received'];
$wfPaid=(int)$wfOrder['due_centavos']>0&&$wfPaidAmount>=(int)$wfOrder['due_centavos'];
$wfDelivered=!empty($wfWork['delivered_at']);
$wfCancelled=in_array($wfOrder['status'],['cancelled','rejected'],true)||$wfStage==='cancelled';
$wfPending=(bool)$wfOps->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending' AND entry_kind='payment'",[$wfKind,$wfId])->fetchColumn();
$wfRetryKey=(int)$currentUser['user_id'].':'.$wfKind.':'.$wfId;
$wfRetry=$_SESSION['cod_collection_retry'][$wfRetryKey]??[];
unset($_SESSION['cod_collection_retry'][$wfRetryKey]);
$wfCollection=$wfRetry['values']??[];
$wfCollectionAmount=$wfCollection['amount']??number_format(((int)$wfOrder['due_centavos']-$wfPaidAmount)/100,2,'.','');
$wfButtons=[];
if($wfWork['confirmed_at']&&!$wfClosed){
    if($wfKind==='ready'&&$wfStage==='confirmed')$wfButtons['pack']='Start packing';
    if($wfKind==='request'&&$wfStage==='confirmed'){
        if($wfOrder['shoe_source']==='own'&&!$wfOrder['shoes_received'])$wfButtons['receive_shoes']='Record shoes received';
        elseif($wfOrder['shoe_source']==='own'&&!$wfOrder['shoes_inspected'])$wfButtons['inspect_shoes']='Confirm shoes inspected';
        else $wfButtons['start_production']='Start production';
    }
    if($wfStage==='production')$wfButtons['quality_check']='Move to quality check';
    if($wfStage==='quality_check')$wfButtons=['qc_pass'=>'Pass QC and prepare shipment','qc_fail'=>'Return for rework'];
    if($wfStage==='packing')$wfButtons['ship']='Mark shipped';
    if($wfStage==='shipped')$wfButtons['deliver']='Mark as delivered';
    if($wfStage==='delivered'&&$wfOps->totals($wfKind,$wfId)['received']>=(int)$wfOrder['due_centavos'])$wfButtons['complete']='Complete order';
}
$wfNext='Confirm order';$wfOwner='Admin';$wfHelp='Choose who will handle fulfillment.';
if($wfClosed){$wfNext=$wfCancelled?'Order closed':'Order completed';$wfHelp=$wfCancelled?'No further fulfillment actions are available.':'Delivery and payment are complete. No further action is needed.';}
elseif(!$wfWork['confirmed_at']&&!$wfEligible){$wfOwner='Customer';$wfNext='Waiting for customer';$wfHelp=($wfKind==='request'&&$wfOrder['status']!=='accepted')?'The customer must accept the quote before Admin can confirm the order.':'The customer must finish Card payment before Admin can confirm the order.';}
elseif($wfWork['confirmed_at']){
    $wfOwner=$wfAssigned?'Assigned Staff':'Admin';$wfNext=reset($wfButtons)?:'Review order progress';
    $wfHelp='Record the next completed step below.';
    if($wfStage==='shipped')$wfHelp='Choose Mark as delivered once the courier confirms the customer has received this order.';
    if($wfStage==='delivered'){
        if($wfPaid){$wfNext='Complete order';$wfHelp='Delivery is recorded and payment is settled. Complete this order below.';}
        elseif(($wfOrder['payment_method']??'card')==='cod'){
            $wfNext=$wfPending?'Verify COD receipt':'Report COD collection';
            $wfHelp=$wfPending?'Check the collection record below. Verify it only after the money has been received, then complete the order.':'Record the actual COD collection below. Verify receipt when the money reaches you or the shop.';
        }else{$wfOwner='Customer / Stripe';$wfNext='Waiting for payment confirmation';$wfHelp='Completion becomes available once Stripe confirms full payment.';}
    }
}
if(DeliveryWorkflow::paused($wfWork)){$wfButtons=[];$summary=DeliveryWorkflow::exceptionSummary($wfWork);$wfNext=$wfAdmin?match($wfWork['exception_status']){'pending'=>($wfWork['exception_type']==='inspection_issue'?'Review inspection issue':'Review delivery issue'),'returning'=>'Record physical return','returned'=>'Resolve returned order',default=>$summary['label']}:$summary['label'];$wfHelp=$summary['description'];$wfOwner=($wfWork['exception_status']??'')==='returning'&&$wfAssigned?'Assigned Staff':'Admin';}
if($wfAdmin&&$wfWork['confirmed_at']&&$wfOwner==='Assigned Staff'&&!$wfClosed&&!DeliveryWorkflow::paused($wfWork))$wfHelp='Assigned Staff normally records this step. Open Admin backup actions below only if you need to take over.';
$wfStageLabel = ucfirst(str_replace('_', ' ', $wfStage));
$wfStageTone = match ($wfStage) {
    'completed' => 'success',
    'cancelled' => 'danger',
    'unconfirmed' => 'warning',
    default => 'info',
};
$wfIsCod = ($wfOrder['payment_method'] ?? 'card') === 'cod';
$wfPaymentLabel = $wfIsCod
    ? ($wfPaid ? 'COD · Paid' : ($wfPending ? 'COD · Awaiting verification' : 'COD · Uncollected'))
    : ($wfPaid ? 'Card · Paid' : 'Card · Awaiting payment');
$wfPaymentTone = $wfPaid ? 'success' : ($wfPending ? 'warning' : 'neutral');
$wfOrderedTs = !empty($wfOrder['created_at']) ? strtotime((string) $wfOrder['created_at']) : false;
$wfAssignedRaw = $wfAssigned ? ($wfWork['assigned_at'] ?? $wfWork['confirmed_at'] ?? null) : null;
$wfAssignedTs = !empty($wfAssignedRaw) ? strtotime((string) $wfAssignedRaw) : false;
?>
<section class="request-panel workflow-panel" aria-labelledby="workflow-title">
<header class="workflow-header">
    <div class="workflow-header-top">
        <h2 id="workflow-title">Order actions</h2>
        <span class="ui-badge ui-badge--<?= request_escape($wfStageTone) ?>"><?= request_escape($wfStageLabel) ?></span>
    </div>
    <div class="workflow-meta-inline">
        <span class="workflow-meta-item is-<?= request_escape($wfPaymentTone) ?>"><?= request_escape($wfPaymentLabel) ?></span>
        <span class="workflow-meta-sep" aria-hidden="true">·</span>
        <span class="workflow-assignee">Assigned: <strong><?= request_escape($wfName) ?></strong></span>
    </div>
    <?php if($wfOrderedTs!==false||$wfAssignedTs!==false): ?>
    <div class="workflow-meta-dates">
        <?php if($wfOrderedTs!==false): ?>
        <span>Placed <time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$wfOrderedTs)) ?>"><?= request_escape(date('M j, Y',$wfOrderedTs)) ?></time></span>
        <?php endif; ?>
        <?php if($wfOrderedTs!==false&&$wfAssignedTs!==false): ?><span class="workflow-meta-sep" aria-hidden="true">·</span><?php endif; ?>
        <?php if($wfAssignedTs!==false): ?>
        <span>Assigned <time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$wfAssignedTs)) ?>"><?= request_escape(date('M j, Y · g:i a',$wfAssignedTs)) ?></time></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</header>

<?php if($wfClosed): ?>
<div class="workflow-closed-summary" role="status">
    <span class="workflow-check <?= !$wfCancelled?'is-done':'' ?>" aria-hidden="true"><?= !$wfCancelled?'✓':'×' ?></span>
    <div>
        <h3><?= request_escape($wfNext) ?></h3>
        <p><?= request_escape($wfHelp) ?></p>
    </div>
</div>
<?php if($wfWork['tracking']): ?>
<p class="workflow-tracking-line"><?= customer_icon('fulfillment') ?><span>Shipped via <strong><?= request_escape($wfWork['courier']) ?></strong> · Tracking <strong><?= request_escape($wfWork['tracking']) ?></strong></span></p>
<?php endif; ?>
<?php if(!$wfCancelled): ?>
<ul class="workflow-done-pills" aria-label="Completed milestones">
    <li><?= customer_icon('check') ?> Delivery recorded</li>
    <li><?= customer_icon('check') ?> Payment settled</li>
</ul>
<?php endif; ?>
<?php else: ?>
<div class="workflow-next" role="status">
    <div class="workflow-next-copy">
        <span class="workflow-owner"><?= request_escape($wfOwner) ?> · Next action</span>
        <h3><?= request_escape($wfNext) ?></h3>
        <p><?= request_escape($wfHelp) ?></p>
    </div>

</div>

<?php if($wfAdmin&&!$wfWork['confirmed_at']): ?>
<form class="workflow-action-form" method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
    <div class="request-field"><label for="assigned-staff">Order handler</label><select id="assigned-staff" name="assignee" required><option value="">Choose a handler</option><?php foreach($wfStaff as $person): ?><option value="<?= (int)$person['user_id'] ?>" <?= (int)$wfWork['assignee']===(int)$person['user_id']?'selected':'' ?>><?= request_escape($person['label']) ?></option><?php endforeach; ?><option value="admin">Admin handles this order</option></select></div>
    <div class="request-actions"><button class="request-primary" name="action" value="confirm_assign" <?= !$wfEligible?'disabled aria-describedby="confirm-assign-help"':'' ?>>Confirm order</button></div>
    <?php if(!$wfEligible): ?><p id="confirm-assign-help" class="workflow-help">Available after the customer completes the required step above.</p><?php endif; ?>
</form>
<?php endif; ?>

<?php require __DIR__.'/order-exception-controls.php'; ?>
<?php $wfCanReportCOD=!DeliveryWorkflow::paused($wfWork)&&!$wfPending&&$wfStage==='delivered'&&$wfIsCod&&$wfPaidAmount<(int)$wfOrder['due_centavos'];
 $wfCanVerifyCOD=!DeliveryWorkflow::paused($wfWork)&&$wfPending&&$wfStage==='delivered'&&$wfIsCod;
 $wfShowBackup=$wfAdmin&&$wfAssigned&&($wfButtons||$wfCanReportCOD||$wfCanVerifyCOD);
 if($wfShowBackup): ?>
<details class="order-inline-disclosure workflow-backup-actions" <?= !empty($wfRetry['error'])?'open':'' ?>>
 <summary><span>Admin backup actions</span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary>
 <div class="order-inline-disclosure-body"><p class="workflow-help">Assigned Staff normally records these steps. Use these controls when you need to take over; your action is recorded as Admin backup.</p>
<?php endif; ?>
<?php if(isset($wfButtons['deliver'])): require __DIR__.'/delivery-confirmation.php'; ?>
<?php elseif($wfButtons): ?>
<form class="workflow-action-form" method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
    <?php if($wfStage==='quality_check'): ?>
    <fieldset class="workflow-qc-fieldset">
        <legend>Quality checks</legend>
        <div class="workflow-qc-list">
            <?php foreach(AdminOperations::QC as $key=>$label): ?>
            <label class="workflow-qc-item"><input type="checkbox" name="checks[]" value="<?= $key ?>"><span><?= request_escape($label) ?></span></label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <div class="request-field"><label for="qc-notes">Inspection notes</label><textarea id="qc-notes" name="qc_notes" maxlength="1500" rows="3" required placeholder="Summarize findings or rework instructions"></textarea></div>
    <?php endif; ?>
    <?php if(isset($wfButtons['receive_shoes'])||isset($wfButtons['inspect_shoes'])): ?><div class="request-field"><label for="receipt-notes">Shoe condition and inspection notes</label><textarea id="receipt-notes" name="receipt_notes" maxlength="1500" rows="3" required><?= request_escape($wfWork['receipt_notes']) ?></textarea></div><?php endif; ?>
    <?php if($wfStage==='packing'): ?><div class="request-two-columns"><div class="request-field"><label for="courier">Courier</label><input id="courier" name="courier" maxlength="100" required placeholder="e.g. LBC Express"></div><div class="request-field"><label for="tracking">Tracking reference</label><input id="tracking" name="tracking" maxlength="160" required placeholder="Waybill or tracking number"></div></div><?php endif; ?>
    <div class="request-actions"><?php foreach($wfButtons as $action=>$label): ?><button name="action" value="<?= $action ?>" class="<?= $action==='qc_fail'?'request-secondary':'request-primary' ?>" <?= in_array($action,['qc_fail','complete'],true)?'data-admin-confirm disabled':'' ?>><?= request_escape($label) ?></button><?php endforeach; ?></div>
</form>
<?php endif; ?>

<?php if($wfCanVerifyCOD):
 $wfPendingCollections=$wfOps->query("SELECT * FROM admin_payments WHERE order_kind=? AND order_id=? AND method='cod' AND entry_kind='payment' AND status='pending' ORDER BY id",[$wfKind,$wfId])->fetchAll(PDO::FETCH_ASSOC);
 foreach($wfPendingCollections as $wfReceipt): ?>
<form class="workflow-action-form" method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
 <input type="hidden" name="payment_id" value="<?= (int)$wfReceipt['id'] ?>">
 <h3>Verify COD receipt</h3>
 <dl class="order-rail-meta"><div><dt>Reported amount</dt><dd><strong><?= request_money((int)$wfReceipt['amount_centavos']) ?></strong></dd></div><div><dt>Collection reference</dt><dd><?= request_escape($wfReceipt['reference']) ?></dd></div><div><dt>Collection date</dt><dd><?= request_escape($wfReceipt['payment_date']) ?></dd></div></dl>
 <p class="workflow-help">A courier collection report is not proof that the shop received the money. Check the remittance before verifying.</p>
 <div class="request-field"><label for="cod-verification-<?= (int)$wfReceipt['id'] ?>">Verification notes / rejection reason</label><textarea id="cod-verification-<?= (int)$wfReceipt['id'] ?>" name="reason" rows="2" maxlength="1500" required placeholder="e.g. Courier remittance received and matched to this reference"></textarea></div>
 <label class="refund-confirm"><input type="checkbox" name="received_confirmed" value="1"> I confirm the COD money has been received.</label>
 <div class="request-actions"><button class="request-primary" name="action" value="cod_verify">Verify COD receipt</button><button class="request-secondary" name="action" value="cod_reject">Reject collection entry</button></div>
</form>
<?php endforeach; endif; ?>
<?php if($wfCanReportCOD): ?>
<form class="workflow-action-form workflow-cod-form" method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
    <?php if(!empty($wfRetry['error'])): ?><p class="workflow-form-error" role="alert"><?= request_escape($wfRetry['error']) ?></p><?php endif; ?>
    <input type="hidden" name="submission_key" value="<?= bin2hex(random_bytes(16)) ?>">
    <div class="request-two-columns">
        <div class="request-field"><label for="cod-amount">Amount collected (PHP)</label><input id="cod-amount" name="amount" type="number" min=".01" step=".01" max="<?= number_format(((int)$wfOrder['due_centavos']-$wfPaidAmount)/100,2,'.','') ?>" value="<?= request_escape($wfCollectionAmount) ?>" required></div>
        <div class="request-field"><label for="cod-date">Collection date</label><input id="cod-date" name="payment_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= request_escape($wfCollection['payment_date']??date('Y-m-d')) ?>" required></div>
    </div>
    <div class="request-field"><label for="cod-reference">Courier collection reference</label><input id="cod-reference" name="reference" maxlength="120" value="<?= request_escape($wfCollection['reference']??'') ?>" aria-describedby="cod-reference-help" required placeholder="Unique remittance or receipt reference"><small id="cod-reference-help">Use the unique reference for this courier collection. Submitted references cannot be reused.</small></div>
    <div class="request-field"><label for="cod-notes">Collection notes</label><textarea id="cod-notes" name="reason" maxlength="1500" rows="3" required placeholder="Who collected payment and any handover notes"><?= request_escape($wfCollection['reason']??'') ?></textarea></div>
    <div class="request-actions"><button class="request-primary" name="action" value="cod_report">Save COD collection</button></div>
</form>
<?php endif; ?>
<?php if($wfShowBackup): ?></div></details><?php endif; ?>
<?php if($wfWork['tracking']): ?>
<p class="workflow-tracking-line"><?= customer_icon('fulfillment') ?><span>Shipped via <strong><?= request_escape($wfWork['courier']) ?></strong> · Tracking <strong><?= request_escape($wfWork['tracking']) ?></strong></span></p>
<?php endif; ?>

<div class="workflow-completion" aria-labelledby="completion-title">
    <h3 id="completion-title">Completion requirements</h3>
    <ul>
        <li class="<?= $wfDelivered?'is-done':'' ?>"><span class="workflow-check <?= $wfDelivered?'is-done':'' ?>" aria-hidden="true"><?= $wfDelivered?'✓':'○' ?></span><span><strong><?= $wfDelivered?'Delivery recorded':'Delivery pending' ?></strong><?php if($wfDelivered): ?><small><time datetime="<?= request_escape(str_replace(' ','T',$wfWork['delivered_at'])) ?>"><?= request_escape(date('M j, Y · g:i a',strtotime($wfWork['delivered_at']))) ?></time></small><?php endif; ?></span></li>
        <li class="<?= $wfPaid?'is-done':'' ?>"><span class="workflow-check <?= $wfPaid?'is-done':'' ?>" aria-hidden="true"><?= $wfPaid?'✓':'○' ?></span><span><strong><?= $wfPaid?'Payment settled':($wfPending?'COD reported':'Payment pending') ?></strong><?php if(!$wfPaid): ?><small><?= $wfPending?'Verify the recorded COD receipt.':($wfIsCod?'Collected at delivery.':'Confirmed via Stripe.') ?></small><?php endif; ?></span></li>
    </ul>
    <?php if(!isset($wfButtons['complete'])): ?>
    <div class="workflow-complete-blocked">
        <button type="button" class="request-primary" disabled aria-describedby="completion-help">Complete order</button>
        <p id="completion-help" class="workflow-help">Unlocks after delivery and payment.</p>
    </div>
    <?php endif; ?>
</div>

<?php if($wfWork['confirmed_at']): ?>
<div class="workflow-secondary-controls">
    <?php if($wfAdmin): ?>
    <details class="order-inline-disclosure">
        <summary><span><?= $wfAssigned?'Change assigned Staff':'Assign to Staff' ?></span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary>
        <div class="order-inline-disclosure-body">
            <form method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
                <div class="request-two-columns">
                    <div class="request-field"><label for="assigned-staff">Assigned Staff</label><select id="assigned-staff" name="assignee" required><option value="">Choose Staff</option><?php foreach($wfStaff as $person): ?><option value="<?= (int)$person['user_id'] ?>" <?= (int)$wfWork['assignee']===(int)$person['user_id']?'selected':'' ?>><?= request_escape($person['label']) ?></option><?php endforeach; ?></select></div>
                    <div class="request-field"><label for="assignment-reason">Reason for reassignment</label><input id="assignment-reason" name="reason" maxlength="500" required placeholder="e.g. Shift handover"></div>
                </div>
                <button class="request-secondary" name="action" value="reassign" <?= !$wfStaff?'disabled':'' ?> data-admin-confirm><?= $wfAssigned?'Reassign order':'Assign order' ?></button>
            </form>
        </div>
    </details>
    <?php endif; ?>
    <details class="order-inline-disclosure">
        <summary><span>Workshop notes and target date</span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary>
        <div class="order-inline-disclosure-body">
            <form method="post" action="<?= request_escape(app_url('controllers/delivery_workflow.php')) ?>"><?php $wfFields(); ?>
                <div class="request-field"><label for="target-date">Target completion date</label><input id="target-date" type="date" name="due_date" value="<?= request_escape($wfWork['due_date']??'') ?>"></div>
                <div class="request-field"><label for="internal-notes">Internal notes</label><textarea id="internal-notes" name="internal_notes" maxlength="3000" rows="3" placeholder="Private notes for Admin and assigned Staff"><?= request_escape($wfWork['internal_notes']) ?></textarea></div>
                <button class="request-secondary" name="action" value="work_notes">Save notes</button>
            </form>
        </div>
    </details>
</div>
<?php endif; ?>
<?php endif; ?>
</section>
