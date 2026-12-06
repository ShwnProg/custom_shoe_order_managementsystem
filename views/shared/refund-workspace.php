<?php
/** @var PDO $conn @var array $currentUser */
$refundActor=(int)$currentUser['user_id'];$refundAdmin=AdminAccess::allowed($conn,$refundActor);
$refundBase=$refundAdmin?admin_request_url(['view'=>'returns']):app_url('views/staff/workspace.php?view=returns');
if(!RefundRequests::installed($conn)): ?>
<section class="request-panel"><h2>Returns &amp; refunds unavailable</h2><p>Apply database migration 033 to enable requests.</p></section>
<?php return;endif;
$refundService=new RefundRequests($conn);$refundId=max(0,(int)($_GET['refund']??0));
if($refundId){
    try{$refundRecord=$refundService->access($refundId,$refundActor);}catch(DomainException){http_response_code(404);echo '<section class="request-panel"><h2>Request not found</h2><p>This request may not be assigned to you.</p></section>';return;}
    echo '<a class="admin-back" href="'.request_escape($refundBase).'">'.customer_icon('arrow').'Back to returns &amp; refunds</a>';
    require __DIR__.'/refund-detail.php';return;
}
$refundSearch=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
$refundFilter=is_string($_GET['filter']??null)?$_GET['filter']:'open';if(!in_array($refundFilter,array_merge(['open','all'],array_keys(RefundRequests::STATES)),true))$refundFilter='open';
$refundPage=$refundService->listing($refundActor,$refundSearch,$refundFilter,max(1,(int)($_GET['p']??1)));
?>
<link rel="stylesheet" href="<?= request_escape(app_url('src/css/refunds.css?v=1')) ?>">
<section class="ui-table-card refund-workspace" aria-label="Returns and refunds">
 <div class="ui-table-card-head"><form method="get" class="refund-filters" role="search">
  <input type="hidden" name="view" value="returns">
  <div class="request-field"><label for="refund-search">Find a request</label><input id="refund-search" type="search" name="q" value="<?= request_escape($refundSearch) ?>" placeholder="Order number or customer" maxlength="100"></div>
  <div class="request-field"><label for="refund-filter">Status</label><select id="refund-filter" name="filter"><option value="open" <?= $refundFilter==='open'?'selected':'' ?>>Open requests</option><option value="all" <?= $refundFilter==='all'?'selected':'' ?>>All requests</option><?php foreach(RefundRequests::STATES as $key=>$label): ?><option value="<?= $key ?>" <?= $refundFilter===$key?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <button class="ui-btn--secondary">Apply</button><a class="request-link" href="<?= request_escape($refundBase) ?>">Clear</a>
 </form></div>
 <?php if(!$refundPage['rows']): ?><div class="ui-table-card-empty"><h2>No <?= $refundAdmin?'matching':'assigned' ?> requests</h2><p><?= $refundAdmin?'Customer cancellation and return requests appear here.':'Cancellation and return requests for your assigned orders appear here.' ?></p></div>
 <?php else: ?><div class="ui-table-wrap"><table class="ui-table"><thead><tr><th scope="col">Request / order</th><th scope="col">Customer</th><th scope="col">Status</th><th scope="col">Requested</th><th scope="col">Action</th></tr></thead><tbody>
 <?php foreach($refundPage['rows'] as $refundRow): ?><tr><td><strong>RF-<?= str_pad((string)$refundRow['id'],5,'0',STR_PAD_LEFT) ?></strong><br><small><?= $refundRow['request_type']==='return'?'Return & refund':'Cancellation & refund' ?> · <?= $refundRow['order_kind']==='ready'?'VP':'VR' ?>-<?= str_pad((string)$refundRow['order_id'],5,'0',STR_PAD_LEFT) ?></small></td><td><?= request_escape($refundRow['firstname'].' '.$refundRow['lastname']) ?></td><td><?= request_escape(RefundRequests::statusLabel($refundRow)) ?></td><td><?= request_escape(date('M j, Y',strtotime($refundRow['created_at']))) ?></td><td><a class="ui-btn--secondary" href="<?= request_escape($refundBase.'&refund='.$refundRow['id']) ?>">View request</a></td></tr><?php endforeach; ?>
 </tbody></table></div><?php endif; ?>
 <?php if($refundPage['pages']>1): ?><nav class="refund-pagination" aria-label="Return request pages"><?php for($refundP=1;$refundP<=$refundPage['pages'];$refundP++): ?><a class="request-link" <?= $refundP===$refundPage['page']?'aria-current="page"':'' ?> href="<?= request_escape($refundBase.'&'.http_build_query(['q'=>$refundSearch,'filter'=>$refundFilter,'p'=>$refundP])) ?>"><?= $refundP ?></a><?php endfor; ?></nav><?php endif; ?>
</section>
