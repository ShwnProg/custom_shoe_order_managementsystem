<?php
$statusLabels=['under_review'=>'Needs review','changes_requested'=>'Revision requested','quoted'=>'Quote sent','accepted'=>'Accepted','in_production'=>'In production','quality_check'=>'Quality check','shipped'=>'Shipped','ready_for_pickup'=>'Ready for pickup','completed'=>'Completed','cancelled'=>'Cancelled','rejected'=>'Rejected','declined'=>'Quote declined'];
$stageTone=static function(array $card,string $label):string{
    $group=$card['stage']['group']??'';
    if($group==='completed'||$label==='Completed'||$label==='Ready for pickup'||$label==='Ready for Pickup')return 'completed';
    if($group==='closed'||in_array($card['status'],['cancelled','rejected','declined'],true))return 'cancelled';
    if(in_array($label,['In Production','In production','Quality Check','Quality check','Shipped','Preparing Order','Preparing Shipment','Order Confirmed','Ready for Production'],true))return 'in_production';
    return 'under_review';
};
$stageCounts=$paged?($orderPage['counts']??null):null;
$quickStages=[
    ['key'=>'all','label'=>'All','count'=>$stageCounts['all_count']??null],
    ['key'=>'admin','label'=>'Needs admin action','count'=>$stageCounts['admin_count']??null,'attention'=>true],
    ['key'=>'action','label'=>'Waiting for customer','count'=>$stageCounts['action_count']??null],
    ['key'=>'progress','label'=>'In progress','count'=>$stageCounts['progress_all']??null],
    ['key'=>'completed','label'=>'Completed','count'=>$stageCounts['completed_count']??null],
    ['key'=>'closed','label'=>'Closed','count'=>$stageCounts['closed_count']??null],
];
?>
<section aria-label="All orders">
 <?php if($stageCounts): ?>
 <nav class="orders-stage-tabs" aria-label="Filter orders by stage">
  <?php foreach($quickStages as $tab): $isCurrent=$stageFilter===$tab['key']; ?>
   <a class="orders-stage-tab<?= $isCurrent?' is-active':'' ?><?= !empty($tab['attention'])&&($tab['count']??0)>0?' has-attention':'' ?>" href="<?= request_escape($listUrl(['stage'=>$tab['key'],'p'=>1])) ?>"<?= $isCurrent?' aria-current="page"':'' ?>>
    <span><?= request_escape($tab['label']) ?></span>
    <?php if($tab['count']!==null): ?><span class="orders-stage-count"><?= (int)$tab['count'] ?></span><?php endif; ?>
   </a>
  <?php endforeach; ?>
 </nav>
 <?php endif; ?>
 <form class="admin-filters" method="get"><input type="hidden" name="view" value="orders">
  <div class="admin-field"><label for="order-search">Search orders</label><div class="admin-search"><?= customer_icon('search') ?><input id="order-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Order number, customer or shoe" maxlength="100"></div></div>
  <div class="admin-field"><label for="order-stage">Stage</label><select id="order-stage" name="stage"><?php foreach($stageChoices as $value=>$label): ?><option value="<?= $value ?>" <?= $stageFilter===$value?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <div class="admin-field"><label for="order-type">Type</label><select id="order-type" name="type"><?php foreach($typeChoices as $value=>$label): ?><option value="<?= $value ?>" <?= $typeFilter===$value?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <div class="admin-filter-actions"><button class="request-primary">Apply</button><?php if($search!==''||$stageFilter!=='all'||$typeFilter!=='all'): ?><a class="admin-text-link" href="<?= request_escape($base) ?>">Clear filters</a><?php endif; ?></div>
 </form>
 <div class="admin-results-bar"><p><strong><?= $orderTotal ?></strong> <?= $orderTotal===1?'order':'orders' ?></p><p>Page <?= $listPage ?> of <?= $pages ?></p></div>
 <?php if(!$filtered): ?><div class="admin-empty"><h2>No matching orders</h2><p><?= $orderCards?'Try another search or clear the filters.':'New purchases and design requests will appear here.' ?></p></div><?php else: ?>
 <div class="admin-order-table-shell">
  <div class="admin-order-table-head" aria-hidden="true">
   <span>Order &amp; item</span><span>Customer</span><span>Status</span><span class="admin-number">Total</span><span></span>
  </div>
  <ul class="admin-order-list">
  <?php foreach($paged?$filtered:array_slice($filtered,($listPage-1)*$pageSize,$pageSize) as $card):
   $target=admin_request_url(['view'=>$card['kind']==='ready'?'ready':($card['source']==='studio'?'studio':'requests'),'from'=>'orders'],(int)$card['id']);
   $estimate=$card['shoe']['pricing']['lineCentavos']??null;
   $label=$card['kind']==='ready'||$card['source']==='studio'?$card['stage']['label']:($statusLabels[$card['status']]??$card['stage']['label']);
   $tone=$stageTone($card,$label);
  ?>
  <li class="admin-order-record flow-order" data-order-number="<?= request_escape($card['number']) ?>" data-row-href="<?= request_escape($target) ?>">
   <div class="admin-order-main">
    <div class="admin-order-refline"><a class="admin-order-reference" href="<?= request_escape($target) ?>"><?= request_escape($card['number']) ?></a><span class="admin-type-chip"><?= request_escape($card['type']) ?></span></div>
    <strong class="admin-order-shoe"><?= request_escape($card['shoe']['name']??($card['source']==='own'?'Customer-owned shoes':'Custom shoe design')) ?></strong>
   </div>
   <div class="admin-order-customer"><span class="admin-record-label">Customer</span><span><?= request_escape($card['customer_name']) ?></span><small><?= date('M j, Y',strtotime($card['created_at'])) ?></small></div>
   <div class="admin-order-status-cell"><span class="request-status" data-status="<?= request_escape($tone) ?>"><?= request_escape($label) ?></span></div>
   <div class="admin-number admin-order-total-cell"><span class="admin-record-label"><?= $card['total_centavos']!==null?'Order total':'Design estimate' ?></span><strong><?= $card['total_centavos']!==null?request_money((int)$card['total_centavos']):($estimate!==null?request_money((int)$estimate):'Awaiting quote') ?></strong></div>
   <a class="admin-row-link" href="<?= request_escape($target) ?>" aria-label="Manage order <?= request_escape($card['number']) ?>">Manage <?= customer_icon('chevron') ?></a>
  </li>
  <?php endforeach; ?></ul>
 </div><?php endif; ?>
 <?php if($pages>1): ?><nav class="admin-pagination" aria-label="Order pages"><?php if($listPage>1): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $listPage ?> of <?= $pages ?></span><?php if($listPage<$pages): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage+1])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
