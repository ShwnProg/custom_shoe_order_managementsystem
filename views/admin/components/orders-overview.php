<?php
$statusLabels=['under_review'=>'Needs review','changes_requested'=>'Revision requested','quoted'=>'Quote sent','accepted'=>'Accepted','in_production'=>'In production','quality_check'=>'Quality check','shipped'=>'Shipped','ready_for_pickup'=>'Ready for pickup','completed'=>'Completed','cancelled'=>'Cancelled','rejected'=>'Rejected','declined'=>'Quote declined'];
?>
<section aria-label="All orders">
 <details class="admin-queue-links"><summary>Order queues <?= customer_icon('chevron') ?></summary><div><?php foreach(['requests','studio','ready','payments','production','fulfillment'] as $queue): ?><a href="<?= request_escape(admin_request_url(['view'=>$queue])) ?>"><?= request_escape(admin_request_sections()[$queue][0]) ?></a><?php endforeach; ?></div></details>
 <form class="admin-filters" method="get"><input type="hidden" name="view" value="orders">
  <div class="admin-field"><label for="order-search">Search orders</label><div class="admin-search"><?= customer_icon('search') ?><input id="order-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Order number, customer or shoe" maxlength="100"></div></div>
  <div class="admin-field"><label for="order-stage">Stage</label><select id="order-stage" name="stage"><?php foreach($stageChoices as $value=>$label): ?><option value="<?= $value ?>" <?= $stageFilter===$value?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <div class="admin-field"><label for="order-type">Type</label><select id="order-type" name="type"><?php foreach($typeChoices as $value=>$label): ?><option value="<?= $value ?>" <?= $typeFilter===$value?'selected':'' ?>><?= request_escape($label) ?></option><?php endforeach; ?></select></div>
  <div class="admin-filter-actions"><button class="request-primary">Apply</button><?php if($search!==''||$stageFilter!=='all'||$typeFilter!=='all'): ?><a class="admin-text-link" href="<?= request_escape($base) ?>">Clear filters</a><?php endif; ?></div>
 </form>
 <div class="admin-results-bar"><p><strong><?= $orderTotal ?></strong> orders</p><p>Page <?= $listPage ?> of <?= $pages ?></p></div>
 <?php if(!$filtered): ?><div class="admin-empty"><h2>No matching orders</h2><p><?= $orderCards?'Try another search or clear the filters.':'New purchases and design requests will appear here.' ?></p></div><?php else: ?>
 <ul class="admin-order-list">
 <?php foreach($paged?$filtered:array_slice($filtered,($listPage-1)*$pageSize,$pageSize) as $card):
  $target=admin_request_url(['view'=>$card['kind']==='ready'?'ready':($card['source']==='studio'?'studio':'requests'),'from'=>'orders'],(int)$card['id']);
  $estimate=$card['shoe']['pricing']['lineCentavos']??null;
  $label=$card['kind']==='ready'||$card['source']==='studio'?$card['stage']['label']:($statusLabels[$card['status']]??$card['stage']['label']);
 ?>
 <li class="admin-order-record flow-order" data-order-number="<?= request_escape($card['number']) ?>">
  <div class="admin-order-main"><a class="admin-order-reference" href="<?= request_escape($target) ?>"><?= request_escape($card['number']) ?></a><small><?= request_escape($card['type']) ?></small><strong><?= request_escape($card['shoe']['name']??($card['source']==='own'?'Customer-owned shoes':'Custom shoe design')) ?></strong></div>
  <div class="admin-order-customer"><span class="admin-record-label">Customer</span><?= request_escape($card['customer_name']) ?><small><?= date('M j, Y',strtotime($card['created_at'])) ?></small></div>
  <div><span class="request-status" data-status="<?= request_escape($card['status']) ?>"><?= request_escape($label) ?></span></div>
  <div class="admin-number"><span class="admin-record-label"><?= $card['total_centavos']!==null?'Order total':'Design estimate' ?></span><strong><?= $card['total_centavos']!==null?request_money((int)$card['total_centavos']):($estimate!==null?request_money((int)$estimate):'Awaiting quote') ?></strong></div>
  <a class="admin-row-link" href="<?= request_escape($target) ?>" aria-label="Manage order <?= request_escape($card['number']) ?>">Manage <?= customer_icon('chevron') ?></a>
 </li>
 <?php endforeach; ?></ul><?php endif; ?>
 <?php if($pages>1): ?><nav class="admin-pagination" aria-label="Order pages"><?php if($listPage>1): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $listPage ?> of <?= $pages ?></span><?php if($listPage<$pages): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage+1])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
