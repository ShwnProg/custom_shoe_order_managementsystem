<?php
/**
 * @var PDO $conn
 * @var array $currentUser
 * @var array $refundRecord
 */
$refundActor=(int)$currentUser['user_id'];$refundAdmin=AdminAccess::allowed($conn,$refundActor);$refundStaff=($currentUser['role']??'')==='staff';
$refundOps=new AdminOperations($conn);$refundService=new RefundRequests($conn);$refundId=(int)$refundRecord['id'];
$refundOrder=$refundOps->order($refundRecord['order_kind'],(int)$refundRecord['order_id']);
$refundCustomer=$refundOps->query("SELECT CONCAT_WS(' ',firstname,lastname) FROM users WHERE user_id=?",[$refundRecord['customer_id']])->fetchColumn();
$refundOrderNumber=($refundRecord['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$refundRecord['order_id'],5,'0',STR_PAD_LEFT);
$refundSnapshot=json_decode($refundRecord['order_kind']==='ready'?$refundOrder['product_snapshot']:$refundOrder['shoe_snapshot'],true)??[];
$refundPaid=$refundOps->totals($refundRecord['order_kind'],(int)$refundRecord['order_id'])['received'];
$refundNumber='RF-'.str_pad((string)$refundId,5,'0',STR_PAD_LEFT);
$refundEndpoint=app_url('controllers/refund_request.php');
$refundToday=(string)$refundOps->query('SELECT CURRENT_DATE()')->fetchColumn();
$refundFields=static function()use($refundId,$refundRecord):void{ ?>
 <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="refund_id" value="<?= $refundId ?>"><input type="hidden" name="version" value="<?= (int)$refundRecord['version'] ?>">
<?php };
$refundRetry=$_SESSION['refund_form']??[];if(($refundRetry['actor']??null)!==$refundActor||(int)($refundRetry['request']??0)!==$refundId)$refundRetry=[];
$refundValue=static fn(string $name,string $default=''):string=>request_escape((string)($refundRetry['values'][$name]??$default));
$refundStaffOptions=$refundAdmin&&!in_array($refundRecord['status'],['refunded','rejected'],true)?(new DeliveryWorkflow($conn))->staffAssignmentOptions():[];
$refundPhotos=$refundOps->query('SELECT id,phase FROM refund_request_images WHERE request_id=?'.(!$refundAdmin&&!$refundStaff?" AND phase='customer'":'').' ORDER BY id',[$refundId])->fetchAll(PDO::FETCH_ASSOC);
$refundStep=RefundRequests::step($refundRecord);
$refundReview=in_array($refundStep,['under_review','decision'],true);
$refundHandler=$refundAdmin||$refundStaff;
$refundNeedsReturn=$refundRecord['request_type']==='return' && ($refundStep==='under_review'||!empty($refundRecord['received_at'])||trim((string)$refundRecord['return_instructions'])!=='');
$refundSteps=['under_review'=>'Review request'];
if($refundNeedsReturn)$refundSteps+=['awaiting_return'=>'Receive return','inspecting'=>'Inspect shoes','decision'=>'Decide refund'];
$refundSteps+=['approved'=>'Refund payment'];
$refundCurrent=in_array($refundStep,['processing','failed','refunded'],true)?'approved':$refundStep;
$refundCurrentIndex=array_search($refundCurrent,array_keys($refundSteps),true);
$refundHandlerName=$refundRecord['assignee']?$refundOps->query("SELECT CONCAT_WS(' ',firstname,lastname) FROM users WHERE user_id=?",[$refundRecord['assignee']])->fetchColumn():'Admin';
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/refunds.css?v=3')) ?>"><script src="<?= request_escape(app_url('src/js/refunds.js?v=2')) ?>" defer></script>
<section class="request-panel refund-detail" aria-labelledby="refund-title-<?= $refundId ?>">
 <header class="refund-heading"><div><p class="order-eyebrow"><?= $refundRecord['request_type']==='return'?'Return & refund':'Cancellation & refund' ?> · <?= $refundNumber ?></p><h2 id="refund-title-<?= $refundId ?>"><?= request_escape(RefundRequests::statusLabel($refundRecord)) ?></h2></div><?php if($refundRecord['amount_centavos']): ?><strong class="refund-amount"><?= request_money((int)$refundRecord['amount_centavos']) ?></strong><?php endif; ?></header>
 <?php if($refundHandler&&$refundCurrentIndex!==false): ?>
 <ol class="refund-steps" aria-label="Refund progress">
   <?php foreach(array_values($refundSteps) as $index=>$label):
      $done=$refundStep==='refunded'||$index<$refundCurrentIndex;
      $current=!$done&&$index===$refundCurrentIndex;
   ?>
   <li class="<?= $done?'is-done':'' ?>" <?= $current?'aria-current="step"':'' ?>>
     <span class="refund-step-marker" aria-hidden="true"><?= $done?'✓':$index+1 ?></span>
     <span><?= request_escape($label) ?><?php if($done): ?><span class="sr-only">, complete</span><?php endif; ?></span>
   </li>
   <?php endforeach; ?>
 </ol>
 <?php endif; ?>
 <?php if($refundAdmin||$refundStaff): ?><p class="order-muted">Handled by <strong><?= request_escape($refundHandlerName) ?></strong><?php if($refundAdmin && $refundRecord['assignee']): ?> · Admin backup available<?php endif; ?></p><?php endif; ?>
 <?php if($refundAdmin||$refundStaff): ?><div><p><strong><?= request_escape($refundOrderNumber.' · '.$refundCustomer) ?></strong></p><p class="order-muted"><?= request_escape($refundSnapshot['name']??$refundSnapshot['template_name']??'Custom shoe order') ?> · <?= ($refundOrder['payment_method']??'card')==='cod'?'Cash on delivery':'Card' ?> · <?= request_money($refundPaid) ?> payment verified</p></div><?php endif; ?>
 <dl class="refund-meta"><div><dt>Requested</dt><dd><?= request_escape(date('M j, Y · g:i a',strtotime($refundRecord['created_at']))) ?></dd></div><div><dt>Reason</dt><dd><?= request_escape(RefundRequests::REASONS[$refundRecord['reason']]??$refundRecord['reason']) ?></dd></div></dl>
 <?php if($refundRecord['description']!==''): ?><p class="request-text"><?= nl2br(request_escape($refundRecord['description'])) ?></p><?php endif; ?>
 <?php if($refundPhotos): ?><div class="refund-photos"><?php foreach($refundPhotos as $refundPhoto): ?><a data-image-preview aria-haspopup="dialog" href="<?= request_escape(app_url('controllers/refund_image.php?id='.$refundPhoto['id'])) ?>"><img width="96" height="96" loading="lazy" src="<?= request_escape(app_url('controllers/refund_image.php?id='.$refundPhoto['id'])) ?>" alt="<?= $refundPhoto['phase']==='inspection'?'Staff inspection photo':'Customer supporting photo' ?>"></a><?php endforeach; ?></div><?php endif; ?>
 <?php if($refundRecord['decision']!==''): ?><div class="refund-note"><h3>Message from VELTRA</h3><p class="request-text"><?= nl2br(request_escape($refundRecord['decision'])) ?></p></div><?php endif; ?>
 <?php if($refundRecord['return_instructions']!==''): ?><div class="refund-note"><h3>Return address &amp; instructions</h3><p class="request-text"><?= nl2br(request_escape($refundRecord['return_instructions'])) ?></p></div><?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&$refundRecord['inspection']!==''): ?><div class="refund-note"><h3>Staff inspection · Internal</h3><p class="request-text"><?= nl2br(request_escape($refundRecord['inspection'])) ?></p></div><?php endif; ?>
 <?php if($refundRecord['status']==='under_review'): ?><p class="order-muted"><?= ($refundAdmin||$refundStaff)?'Review the customer’s request and choose the next step.':($refundRecord['request_type']==='cancellation'?'VELTRA is reviewing your cancellation. Shipment is paused.':'VELTRA will review your photos and confirm the next step.') ?></p><?php endif; ?>
 <?php if($refundRecord['status']==='processing'): ?><p class="order-muted">The refund is being checked with Stripe. It will be marked refunded only after confirmation.</p><?php endif; ?>
 <?php if($refundRecord['status']==='failed'): ?><p class="order-muted">The refund needs attention from the assigned Staff member. The approved amount remains reserved to prevent duplicate payouts.</p><?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&$refundReview):
  $refundShopAddress=($refundNeedsReturn&&$refundStep==='under_review')?AdminSettings::shippingAddress($conn):'';
 ?>
 <form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>" data-refund-review><?php $refundFields(); ?>
  <header><h3><?= $refundStep==='decision'?'Decide refund':'Review request' ?></h3><?php if($refundStep==='decision'): ?><p class="order-muted">Inspection saved. Use the findings above to decide whether to approve the refund.</p><?php endif; ?></header>
  <?php if($refundNeedsReturn&&$refundStep==='under_review'): ?>
   <?php if($refundShopAddress!==''): ?>
   <div class="refund-address-box">
    <div class="refund-address-head">
     <strong>Return address</strong>
     <span class="refund-address-meta">From shop settings<?php if($refundAdmin): ?> · <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'settings']).'#shop-shipping-address') ?>">Edit</a><?php endif; ?></span>
    </div>
    <p class="request-text"><?= nl2br(request_escape($refundShopAddress)) ?></p>
    <small>Automatically sent to the customer if you choose “Request a return for inspection”.</small>
   </div>
   <?php else: ?>
   <div class="refund-address-box is-missing">
    <strong>Return address not configured</strong>
    <?php if($refundAdmin): ?>
    <p>Add a default shop shipping address in Shop settings so returns include it automatically, or enter a return address after choosing “Request a return for inspection”.</p>
    <a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'settings']).'#shop-shipping-address') ?>">Open shop settings</a>
    <?php else: ?>
    <p>No default shop shipping address is saved in Shop settings yet. You can enter a return address after choosing “Request a return for inspection”, or ask an Admin to set one.</p>
    <?php endif; ?>
   </div>
   <?php endif; ?>
  <?php endif; ?>
  <div class="request-field"><label for="refund-action-<?= $refundId ?>">Decision</label><select id="refund-action-<?= $refundId ?>" name="action" data-refund-action required><option value="">Choose a decision</option><?php if($refundNeedsReturn&&$refundStep==='under_review'): ?><option value="approve_return" <?= ($refundRetry['values']['action']??'')==='approve_return'?'selected':'' ?>>Request a return for inspection</option><?php endif; ?><option value="approve_refund" <?= ($refundRetry['values']['action']??'')==='approve_refund'?'selected':'' ?>><?= $refundRecord['request_type']==='cancellation'?'Approve cancellation & refund':($refundStep==='under_review'?'Approve refund without requiring a return':'Approve refund') ?></option><option value="reject" <?= ($refundRetry['values']['action']??'')==='reject'?'selected':'' ?>>Decline request</option></select></div>
  <div class="request-field"><label for="refund-decision-<?= $refundId ?>">Message to customer</label><textarea id="refund-decision-<?= $refundId ?>" name="decision" rows="3" maxlength="1500" required placeholder="<?= $refundStep==='decision'?'Explain the outcome and any arrangements for the returned shoes.':'Explain the decision and what happens next.' ?>"><?= $refundValue('decision') ?></textarea></div>
  <?php if($refundNeedsReturn&&$refundStep==='under_review'): ?>
  <div data-refund-for="approve_return" class="refund-form-section">
   <?php if($refundAdmin): ?><div class="request-field"><label for="refund-staff-<?= $refundId ?>">Return handler</label><select id="refund-staff-<?= $refundId ?>" name="assignee"><option value=""><?= $refundRecord['assignee'] ? 'Keep current handler' : 'Admin handles this return' ?></option><?php foreach($refundStaffOptions as $person): ?><option value="<?= (int)$person['user_id'] ?>" <?= (int)($refundRetry['values']['assignee']??0)===(int)$person['user_id']?'selected':'' ?>><?= request_escape($person['label']) ?></option><?php endforeach; ?></select></div><?php else: ?><p class="order-muted">You will handle receipt and inspection for this return.</p><?php endif; ?>
   <?php if($refundShopAddress!==''): ?>
   <div class="request-field"><label for="refund-instructions-<?= $refundId ?>">Additional return instructions <span class="refund-optional">(optional)</span></label><textarea id="refund-instructions-<?= $refundId ?>" name="return_instructions" rows="3" maxlength="1050" placeholder="e.g. Pack the shoes securely and include your order number inside the parcel."><?= $refundValue('return_instructions') ?></textarea><small>The shop return address above is included automatically for the customer.</small></div>
   <?php else: ?>
   <div class="request-field"><label for="refund-instructions-<?= $refundId ?>">Return address and instructions</label><textarea id="refund-instructions-<?= $refundId ?>" name="return_instructions" rows="3" maxlength="1500" required placeholder="Enter the complete return address and packing instructions."><?= $refundValue('return_instructions') ?></textarea></div>
   <?php endif; ?>
  </div>
  <?php endif; ?>
  <div data-refund-for="approve_refund" class="refund-form-section"><div class="request-field"><label for="refund-amount-<?= $refundId ?>">Approve refund amount (PHP)</label><?php $refundTotals=$refundOps->totals($refundRecord['order_kind'],(int)$refundRecord['order_id']);$refundMax=$refundTotals['received']-$refundTotals['refunded']-$refundTotals['refund_pending']; ?><input id="refund-amount-<?= $refundId ?>" type="number" name="amount" min="0.01" max="<?= number_format($refundMax/100,2,'.','') ?>" step="0.01" value="<?= $refundValue('amount',number_format($refundMax/100,2,'.','')) ?>"></div><?php if(($refundOrder['shoe_source']??'')==='own'&&!empty($refundOrder['shoes_received'])): ?><div class="request-field"><label for="shoe-return-<?= $refundId ?>">Arrangements for returning customer-owned shoes</label><textarea id="shoe-return-<?= $refundId ?>" name="return_details" maxlength="1500" rows="2"><?= $refundValue('return_details') ?></textarea></div><?php endif; ?><p class="order-muted">Review the amount before approving. You’ll issue or record the payout in the next step.</p></div>
  <button class="request-primary" type="submit">Save decision</button>
 </form>
 <?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&$refundRecord['status']==='awaiting_return'): ?><form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>"><?php $refundFields(); ?><h3>Receive returned shoes</h3><p>Record receipt only when the shoes have physically arrived.</p><button class="request-primary" name="action" value="receive">Confirm return received</button></form><?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&$refundStep==='inspecting'): ?><form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>" enctype="multipart/form-data"><?php $refundFields(); ?><header><h3>Inspect returned shoes</h3><p class="order-muted">Check the condition and document what you found. The refund decision comes next.</p></header><div class="request-field"><label for="refund-inspection-<?= $refundId ?>">Findings (internal)</label><textarea id="refund-inspection-<?= $refundId ?>" name="inspection" rows="3" maxlength="1500" required><?= $refundValue('inspection',$refundRecord['inspection']) ?></textarea></div><div class="request-field"><label for="inspection-photos-<?= $refundId ?>">Inspection photos</label><input id="inspection-photos-<?= $refundId ?>" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required><small>1–3 JPG, PNG or WebP photos · Up to 2 MB each</small></div><button class="request-primary" name="action" value="inspect">Save inspection</button></form><?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&in_array($refundRecord['status'],['approved','processing','failed'],true)): ?>
  <?php if(($refundOrder['payment_method']??'card')==='card'): ?><form class="refund-form" action="<?= request_escape($refundEndpoint) ?>" method="post"><?php $refundFields(); ?><h3>Card refund</h3><p>Return the approved amount to the original card through Stripe.</p><button class="request-primary" name="action" value="<?= $refundRecord['status']==='failed'?'retry':'process' ?>"><?= $refundRecord['status']==='approved'?'Process Stripe refund':($refundStep==='failed'?'Retry Stripe refund':'Check Stripe refund status') ?></button></form>
  <?php else: ?><form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>"><?php $refundFields(); ?><h3>Record COD refund payout</h3><p>Send the approved amount to the customer, then enter the payout details here.</p><div class="request-two-columns"><div class="request-field"><label for="payout-method-<?= $refundId ?>">Payout method</label><select id="payout-method-<?= $refundId ?>" name="method" required><option value="">Choose payout method</option><?php foreach(['bank'=>'Bank transfer','gcash'=>'GCash','cash'=>'Cash'] as $method=>$label): ?><option value="<?= $method ?>" <?= ($refundRetry['values']['method']??'')===$method?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div><div class="request-field"><label for="payout-date-<?= $refundId ?>">Date paid</label><input id="payout-date-<?= $refundId ?>" type="date" name="payment_date" max="<?= request_escape($refundToday) ?>" required value="<?= $refundValue('payment_date',$refundToday) ?>"></div></div><div class="request-field"><label for="payout-ref-<?= $refundId ?>">Payout reference / cash receipt number</label><input id="payout-ref-<?= $refundId ?>" name="reference" maxlength="120" required value="<?= $refundValue('reference') ?>"></div><label class="refund-confirm"><input type="checkbox" name="external_completed" value="1" required> I confirm the customer has received this refund.</label><button class="request-primary" name="action" value="cod_paid">Confirm refund paid</button></form><?php endif; ?>
 <?php endif; ?>
 <?php if(($refundAdmin||$refundStaff)&&in_array($refundRecord['status'],['failed','processing'],true)&&($refundOrder['payment_method']??'card')==='card'): ?><details class="refund-disclosure"><summary>Reconcile an existing Stripe refund</summary><form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>"><?php $refundFields(); ?><p>Use this if Stripe created a refund but its response was interrupted. This checks an existing refund and does not send another payout.</p><div class="request-field"><label for="stripe-refund-id-<?= $refundId ?>">Stripe refund ID</label><input id="stripe-refund-id-<?= $refundId ?>" name="provider_id" pattern="re_[A-Za-z0-9]+" maxlength="255" placeholder="re_..." required></div><button class="request-secondary" name="action" value="reconcile">Check existing refund</button></form></details><?php endif; ?>
 <?php if($refundStaffOptions): ?><details class="refund-disclosure"><summary><?= $refundRecord['assignee']?'Reassign request':'Assign to Staff' ?></summary><form class="refund-form" method="post" action="<?= request_escape($refundEndpoint) ?>"><?php $refundFields(); ?><div class="request-field"><label for="reassign-refund-<?= $refundId ?>">Assigned Staff</label><select id="reassign-refund-<?= $refundId ?>" name="assignee" required><?php foreach($refundStaffOptions as $person): ?><option value="<?= (int)$person['user_id'] ?>" <?= (int)$refundRecord['assignee']===(int)$person['user_id']?'selected':'' ?>><?= request_escape($person['label']) ?></option><?php endforeach; ?></select></div><button class="request-secondary" name="action" value="reassign">Save assignment</button></form></details><?php endif; ?>
 <?php if($refundAdmin): ?><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>$refundRecord['order_kind']==='ready'?'ready':(($refundOrder['shoe_source']??'')==='studio'?'studio':'requests')],(int)$refundRecord['order_id'])) ?>">View order &amp; payment records <?= customer_icon('arrow') ?></a><?php endif; ?>
 <?php if($refundStaff): ?><a class="request-link" href="<?= request_escape(app_url('views/staff/workspace.php?kind='.$refundRecord['order_kind'].'&order='.$refundRecord['order_id'])) ?>">View assigned order <?= customer_icon('arrow') ?></a><?php endif; ?>
</section>
