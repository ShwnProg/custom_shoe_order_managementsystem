<?php
/** @var PDO $conn @var array $currentUser @var string $opKind @var array $opOrder @var bool $opAdmin */
if(!RefundRequests::installed($conn))return;
$refundService=new RefundRequests($conn);$refundLatest=$refundService->latest($opKind,(int)$opOrder['id']);
$refundEligibility=$refundService->eligibility($opKind,$opOrder);
?>
<div id="order-refunds">
<?php if($opAdmin): ?>
 <?php if($refundLatest): ?><section class="request-panel"><div class="order-panel-heading"><h2>Return / refund request</h2><span><?= request_escape(RefundRequests::STATES[$refundLatest['status']]) ?></span></div><a class="request-secondary" href="<?= request_escape(admin_request_url(['view'=>'returns']).'&refund='.$refundLatest['id']) ?>">Review request <?= customer_icon('arrow') ?></a></section><?php endif; ?>
<?php elseif(($currentUser['role']??'')==='customer'): ?>
 <?php if($refundLatest): $refundRecord=$refundLatest;
  if(isset($_GET['refund'])){$requestedRefund=(new AdminOperations($conn))->query('SELECT * FROM refund_requests WHERE id=? AND order_kind=? AND order_id=? AND customer_id=?',[(int)$_GET['refund'],$opKind,$opOrder['id'],$currentUser['user_id']])->fetch(PDO::FETCH_ASSOC);if($requestedRefund)$refundRecord=$requestedRefund;}
  require __DIR__.'/../../shared/refund-detail.php';
  $refundHistory=(new AdminOperations($conn))->query('SELECT id,created_at,status FROM refund_requests WHERE order_kind=? AND order_id=? ORDER BY id DESC',[$opKind,$opOrder['id']])->fetchAll(PDO::FETCH_ASSOC);
  if(count($refundHistory)>1): ?><details class="request-panel"><summary>Return/refund history</summary><ul class="request-list"><?php foreach($refundHistory as $pastRefund): ?><li><a class="request-link" href="<?= request_escape(app_url('views/customer/orders.php?'.($opKind==='ready'?'ready':'request').'='.$opOrder['id'].'&refund='.$pastRefund['id']).'#order-refunds') ?>">RF-<?= str_pad((string)$pastRefund['id'],5,'0',STR_PAD_LEFT) ?> · <?= request_escape(RefundRequests::STATES[$pastRefund['status']]) ?></a></li><?php endforeach; ?></ul></details><?php endif;
 endif;
 if((!$refundLatest||in_array($refundLatest['status'],['refunded','rejected'],true))&&$refundEligibility['type']):
 $refundIsReturn=$refundEligibility['type']==='return';$refundRetry=$_SESSION['refund_form']??[];
 if(($refundRetry['actor']??null)!==(int)$currentUser['user_id']||($refundRetry['kind']??'')!==$opKind||(int)($refundRetry['order']??0)!==(int)$opOrder['id'])$refundRetry=[];
 ?>
 <link rel="stylesheet" href="<?= request_escape(app_url('src/css/refunds.css?v=1')) ?>"><script src="<?= request_escape(app_url('src/js/refunds.js?v=2')) ?>" defer></script>
 <section class="request-panel refund-detail"><details class="refund-disclosure"><summary><?= $refundIsReturn?'Request return/refund':'Cancel & request refund' ?></summary>
 <form class="refund-form" method="post" action="<?= request_escape(app_url('controllers/refund_request.php')) ?>" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?= request_escape(csrf_token()) ?>"><input type="hidden" name="action" value="submit"><input type="hidden" name="order_kind" value="<?= request_escape($opKind) ?>"><input type="hidden" name="order_id" value="<?= (int)$opOrder['id'] ?>"><input type="hidden" name="submission_key" value="<?= bin2hex(random_bytes(16)) ?>">
  <p><?= $refundIsReturn?'Tell us what went wrong. VELTRA will review your request before approving a return or refund.':'Your payment has been received. Request cancellation and a refund; VELTRA will review it before returning your money.' ?></p>
  <?php if($refundIsReturn): ?><p class="order-muted">Standard request window ends <?= request_escape($refundEligibility['deadline']) ?>.</p><?php endif; ?>
  <div class="request-field"><label for="refund-reason">Reason</label><select id="refund-reason" name="reason" required><option value="">Choose a reason</option><?php foreach(RefundRequests::REASONS as $key=>$label):if($refundIsReturn&&$key==='changed_mind')continue; ?><option value="<?= $key ?>" <?= ($refundRetry['values']['reason']??'')===$key?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <div class="request-field"><label for="refund-description">Description <?= $refundIsReturn?'':'(required for Other)' ?></label><textarea id="refund-description" name="description" maxlength="1500" rows="3" <?= $refundIsReturn?'required':'' ?> placeholder="Explain the issue so we can help."><?= request_escape($refundRetry['values']['description']??'') ?></textarea></div>
  <?php if($refundIsReturn): ?><div class="request-field"><label for="refund-photos">Supporting photos</label><input id="refund-photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required><small>1–3 JPG, PNG or WebP photos · Up to 2 MB each</small></div><?php endif; ?>
  <button class="request-primary" type="submit">Submit <?= $refundIsReturn?'return/refund':'cancellation & refund' ?> request</button>
 </form></details></section>
 <?php elseif(!$refundLatest&&$refundEligibility['expired']): ?><section class="request-panel"><h2>Standard return window ended</h2><p>For a defect, warranty concern or help with this order, contact VELTRA. Your order history remains available.</p></section><?php endif; ?>
<?php endif; ?>
</div>
