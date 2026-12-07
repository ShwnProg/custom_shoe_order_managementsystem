<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var bool $wfAdmin
 * @var bool $wfClosed
 * @var Closure $wfFields
 * @var bool $wfIsCod
 * @var string $wfKind
 * @var array $wfOrder
 * @var bool $wfPaid
 * @var bool $wfPending
 * @var string $wfRetryKey
 * @var string $wfStage
 * @var array $wfWork
 */

// Operational controls only: customer views use exceptionSummary(), never these notes.
if(!DeliveryWorkflow::exceptionsInstalled($conn)||$wfClosed)return;
$exceptionPaused=DeliveryWorkflow::paused($wfWork);
$exceptionState=$wfWork['exception_status']??'';
$exceptionInspection=($wfWork['exception_type']??'')==='inspection_issue';
$exceptionRetry=$_SESSION['workflow_issue_retry'][$wfRetryKey]??[];unset($_SESSION['workflow_issue_retry'][$wfRetryKey]);
$exceptionReason=request_escape($exceptionRetry['reason']??'');
$exceptionAction=app_url('controllers/delivery_workflow.php');
?>
<?php if(!empty($exceptionRetry['error'])): ?><p class="workflow-form-error" role="alert"><?= request_escape($exceptionRetry['error']) ?></p><?php endif; ?>
<?php if(!$exceptionPaused&&($wfWork['exception_status']??'')==='resolved'&&!empty($wfWork['exception_resolution'])): ?><div class="workflow-inline-note"><strong>Admin resolution</strong><p class="request-text"><?= nl2br(request_escape($wfWork['exception_resolution'])) ?></p></div><?php endif; ?>
<?php if($exceptionPaused): ?>
<div class="workflow-exception">
<h3><?= $exceptionInspection?'Inspection issue':'Delivery issue' ?></h3>
<p class="request-text"><?= nl2br(request_escape($wfWork['exception_notes']??'')) ?></p>
<?php if(!empty($wfWork['exception_resolution'])): ?><p><strong>Latest update</strong><br><?= nl2br(request_escape($wfWork['exception_resolution'])) ?></p><?php endif; ?>
<?php if($exceptionState==='pending'&&$wfAdmin): ?>
<form class="workflow-action-form" method="post" action="<?= request_escape($exceptionAction) ?>"><?php $wfFields(); ?>
<div class="request-field"><label for="exception-decision">Admin decision notes</label><textarea id="exception-decision" name="reason" maxlength="1500" rows="3" required><?= $exceptionReason ?></textarea></div>
<div class="request-actions"><?php if($exceptionInspection): ?><button class="request-primary" name="action" value="exception_continue" data-admin-confirm disabled>Approve inspection continuation</button><?php else: ?><?php if(empty($wfWork['delivered_at'])): ?><button class="request-primary" name="action" value="exception_retry" data-admin-confirm disabled>Approve delivery retry</button><?php endif; ?><button class="request-secondary" name="action" value="exception_return" data-admin-confirm disabled>Arrange return to VELTRA</button><?php endif; ?></div>
</form>
<?php if($exceptionInspection): ?><p><a class="request-link" href="#order-cancellation">Cancel and record shoe-return arrangements</a></p><?php endif; ?>
<?php elseif($exceptionState==='returning'): ?>
<form class="workflow-action-form" method="post" action="<?= request_escape($exceptionAction) ?>"><?php $wfFields(); ?><div class="request-field"><label for="return-receipt">Physical return receipt and condition</label><textarea id="return-receipt" name="reason" maxlength="1500" rows="3" required placeholder="Record the receipt date, returned items and their condition"><?= $exceptionReason ?></textarea></div><button class="request-primary" name="action" value="return_received" data-admin-confirm disabled>Record return received</button></form>
<?php elseif($exceptionState==='returned'&&$wfAdmin): ?>
<p>Physical return recorded: <?= request_escape($wfWork['return_received_at']) ?>. Stock and payments have not been changed.</p>
<form class="workflow-action-form" method="post" action="<?= request_escape($exceptionAction) ?>"><?php $wfFields(); ?><div class="request-field"><label for="return-decision">Resolution notes</label><textarea id="return-decision" name="reason" maxlength="1500" rows="3" required></textarea></div><button class="request-primary" name="action" value="exception_retry" data-admin-confirm disabled>Prepare another shipment</button></form>
<p><a class="request-link" href="#order-cancellation">Cancel returned order</a> · Refunds and any sellable-stock adjustments are handled separately.</p>
<?php endif; ?>
</div>
<?php elseif($wfWork['confirmed_at']): ?>
<?php
$canInspection=$wfKind==='request'&&$wfOrder['shoe_source']==='own'&&$wfStage==='confirmed'&&!empty($wfOrder['shoes_received'])&&empty($wfOrder['shoes_inspected']);
$canDelivery=$wfStage==='shipped'||($wfStage==='delivered'&&$wfIsCod&&!$wfPaid&&!$wfPending);
if($canInspection||$canDelivery): ?>
<details class="workflow-disclosure" <?= $exceptionRetry?'open':'' ?>><summary><span><?= $canInspection?'Report inspection issue':'Report delivery issue' ?></span><?= customer_icon('chevron','workflow-disclosure-chevron') ?></summary><div class="workflow-disclosure-body">
<p><?= $canInspection?'Pause production and ask Admin to review the shoe condition.':'Use this for an actual delivery or collection failure. Successful COD delivery awaiting remittance belongs in Report COD collection.' ?></p>
<form method="post" action="<?= request_escape($exceptionAction) ?>"><?php $wfFields(); ?>
<?php if($canDelivery): ?><div class="request-field"><label for="delivery-issue-type">Issue</label><select id="delivery-issue-type" name="issue_type" required><?php if($wfStage==='shipped'): ?><option value="delivery_failed">Delivery attempt failed</option><option value="delivery_refused">Customer refused delivery</option><?php else: ?><option value="cod_uncollected">Delivered but COD was not collected</option><?php endif; ?></select></div><?php endif; ?>
<div class="request-field"><label for="issue-notes">Issue details for Admin</label><textarea id="issue-notes" name="reason" maxlength="1500" rows="3" required></textarea></div><button class="request-secondary" name="action" value="<?= $canInspection?'inspection_issue':'delivery_issue' ?>" data-admin-confirm disabled>Report issue and pause order</button></form>
</div></details>
<?php endif;endif; ?>
