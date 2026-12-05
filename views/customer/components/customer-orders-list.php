<?php
/** Customer order cards receive a complete view model from unified-orders-list.php. */
return static function (
    PDO $conn, array $contextRows, array $orderCards, array $filtered, array $orderPage,
    bool $paged, string $search, string $typeFilter, string $stageFilter, array $typeChoices,
    callable $listUrl, string $base, int $listPage, int $pageSize, int $orderTotal, int $pages
): void {
$customerTabs=['all'=>'All orders','action'=>'Needs action','progress'=>'In progress','completed'=>'Completed','closed'=>'Closed'];
$tabCounts=array_fill_keys(array_keys($customerTabs),0);
foreach($contextRows as $countRow){
 $tabCounts['all']++;$countStage=$countRow['stage'];
 $countKey=$countStage['action']?'action':$countStage['group'];
 if(isset($tabCounts[$countKey]))$tabCounts[$countKey]++;
}
if($paged){foreach(array_keys($customerTabs) as $key)$tabCounts[$key]=$orderPage['counts'][$key.'_count'];}
$hasOrderContext=$orderCards||$search!==''||$typeFilter!=='all'||$stageFilter!=='all';
$visibleOrders=$paged?$filtered:array_slice($filtered,($listPage-1)*$pageSize,$pageSize);
$listProducts=[];foreach((new Catalog($conn))->products(true) as $product)$listProducts[$product['slug']]=$product;
$previewIds=array_values(array_map(static fn($row)=>(int)$row['id'],array_filter($visibleOrders,static fn($row)=>$row['kind']==='request')));
$listPreviews=[];
if($previewIds){$previewQuery=$conn->prepare("SELECT request_id FROM custom_request_images WHERE kind='reference' AND request_id IN (".implode(',',array_fill(0,count($previewIds),'?')).')');$previewQuery->execute($previewIds);$listPreviews=array_fill_keys($previewQuery->fetchAll(PDO::FETCH_COLUMN),true);}
?>
<section class="customer-orders-list" aria-label="Your orders">
 <div class="orders-list-heading"><h2>Order activity <span><?= $paged?$orderPage['counts']['all_count']:count($orderCards) ?></span></h2>
 <?php if($orderCards): ?><a class="orders-shop-link" href="<?= request_escape(app_url('views/customer/collection.php')) ?>">Continue shopping <?= customer_icon('arrow') ?></a><?php endif; ?></div>
 <?php if($orderCards||$search!==''||$typeFilter!=='all'||$stageFilter!=='all'): ?>
 <nav class="orders-status-tabs" aria-label="Filter orders by status">
  <?php foreach($customerTabs as $tabKey=>$tabName): ?><a href="<?= request_escape($listUrl(['stage'=>$tabKey])) ?>"<?= $stageFilter===$tabKey?' aria-current="page"':'' ?>><span><?= $tabName ?></span><span class="orders-tab-count"><?= $tabCounts[$tabKey] ?></span></a><?php endforeach; ?>
 </nav>
 <form class="orders-filter-bar" method="get">
  <input type="hidden" name="stage" value="<?= request_escape($stageFilter) ?>">
  <div class="orders-list-search"><label for="orders-list-search">Search orders</label><div><?= customer_icon('search') ?><input type="search" id="orders-list-search" name="q" maxlength="100" value="<?= request_escape($search) ?>" placeholder="Order number or shoe name"></div></div>
  <div class="orders-type-filter"><label for="orders-type">Type</label><select id="orders-type" name="type"><?php foreach($typeChoices as $value=>$label): ?><option value="<?= $value ?>"<?= $typeFilter===$value?' selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
  <button type="submit" class="request-primary">Apply</button>
  <?php if($search!==''||$typeFilter!=='all'||$stageFilter!=='all'): ?><a class="orders-reset" href="<?= request_escape($base) ?>">Clear filters</a><?php endif; ?>
 </form>
 <p class="orders-results" role="status"><?= $orderTotal ?> <?= $orderTotal===1?'order':'orders' ?><?= $search!==''?' matching your search':'' ?><?php if($pages>1): ?> <span>&middot; Page <?= $listPage ?> of <?= $pages ?></span><?php endif; ?></p>
 <?php endif; ?>
 <?php if(!$filtered): ?>
 <div class="orders-list-empty"><span class="orders-empty-icon"><?= customer_icon($orderCards?'search':'bag') ?></span><h3><?= $hasOrderContext?'No matching orders':'No orders yet' ?></h3><p><?= $hasOrderContext?'Try another status or order type, or clear your search.':'Your purchases and custom designs will appear here, ready to track in one place.' ?></p><a class="request-primary" href="<?= request_escape($hasOrderContext?$base:app_url('views/customer/collection.php')) ?>"><?= $hasOrderContext?'View all orders':'Explore the collection' ?><?= customer_icon('arrow') ?></a></div>
 <?php else: ?>
 <ul class="customer-order-cards">
 <?php foreach($visibleOrders as $card):
  $target=app_url('views/customer/orders.php?'.($card['kind']==='ready'?'ready':'request').'='.(int)$card['id']);
  $shoe=$card['shoe'];$stage=$card['stage'];$estimate=$shoe['pricing']['lineCentavos']??null;
  if($stage['label']==='Checkout Needed')$target=app_url('views/customer/checkout.php?studio_request='.(int)$card['id']);
  $isReady=$card['kind']==='ready';
  $titleText=$shoe['name']??($card['source']==='own'?'Your shoe customization':'Custom shoe design');
  $pairQuantity=$card['pair_quantity']??($shoe['quantity']??null);
  $tone=match(true){$stage['group']==='completed'=>'complete',$stage['group']==='closed'=>'closed',$stage['action']=>'action',in_array($card['status'],['in_production','quality_check','shipped','ready_for_pickup'],true)||in_array($card['fulfillment_status'],['confirmed','packing','shipped','pickup'],true)=>'progress',default=>'neutral'};
  $cover=null;
  if($isReady){$product=$listProducts[$shoe['slug']??'']??null;$cover=$product?app_url(Catalog::coverPath($product)):null;if($product&&empty($product['is_active'])&&!empty($product['custom_cover']))$cover=null;}
  elseif(isset($listPreviews[$card['id']]))$cover=request_image_url('reference',(int)$card['id']);
  $placed=strtotime($card['created_at']);
 ?>
 <li class="customer-order-card" data-order-number="<?= request_escape($card['number']) ?>">
  <div class="orders-card-top"><span class="orders-card-reference"><?= request_escape($card['number']) ?><span><?= request_escape($card['type']) ?></span></span><span class="orders-status-badge" data-tone="<?= $tone ?>"><?= request_escape($stage['label']) ?></span></div>
  <div class="orders-card-content">
   <div class="orders-card-image"><?php if($cover): ?><img loading="lazy" src="<?= request_escape($cover) ?>" alt="<?= request_escape($titleText) ?>" width="104" height="88"><?php else: ?><?= customer_icon('products') ?><?php endif; ?></div>
   <div class="orders-card-product"><h3><?= request_escape($titleText) ?></h3>
    <?php if(!empty($shoe['color'])||isset($shoe['eu_size'])): ?><p><?php if(!empty($shoe['color']))echo request_escape($shoe['color']); ?><?php if(isset($shoe['eu_size'])): ?><?= !empty($shoe['color'])?' &middot; ':'' ?>Size <?= (int)$shoe['eu_size'] ?><?php endif; ?></p><?php endif; ?>
    <?php if($pairQuantity!==null): ?><span class="orders-card-quantity"><?= (int)$pairQuantity ?> pair<?= (int)$pairQuantity===1?'':'s' ?></span><?php endif; ?>
    <?php if((int)($card['line_count']??0)>1): ?><span class="orders-card-additional">+<?= (int)$card['line_count']-1 ?> more selection<?= (int)$card['line_count']===2?'':'s' ?></span><?php endif; ?>
    <p class="orders-card-date"><?= $isReady?'Placed':'Submitted' ?> <time datetime="<?= date('Y-m-d',$placed) ?>"><?= date('M j, Y',$placed) ?></time></p>
   </div>
   <div class="orders-card-total"><span><?= $card['total_centavos']!==null?($isReady||$card['source']==='studio'?'Order total':'Quote total'):($estimate!==null?'Design price':'Quote status') ?></span><strong><?= $card['total_centavos']!==null?request_money((int)$card['total_centavos']):($estimate!==null?request_money((int)$estimate):'Awaiting quote') ?></strong></div>
   <a class="orders-card-action <?= $stage['action']?'request-primary':'request-secondary' ?>" href="<?= request_escape($target) ?>"><?= request_escape($stage['button']) ?><?= customer_icon('chevron') ?></a>
  </div>
  <div class="orders-card-update"><span><?= customer_icon($stage['action']?'bell':'tracking') ?><?= $stage['action']?'Your next step':'Latest update' ?></span><p><?= request_escape($stage['description']) ?></p></div>
 </li>
 <?php endforeach; ?>
 </ul>
 <?php endif; ?>
 <?php if($pages>1): ?>
 <nav class="orders-list-pagination" aria-label="Order pages"><p>Showing <?= ($listPage-1)*$pageSize+1 ?>&ndash;<?= min($listPage*$pageSize,$orderTotal) ?> of <?= $orderTotal ?> orders</p><div><?php if($listPage>1): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage-1])) ?>"><?= customer_icon('chevron','orders-previous') ?>Previous</a><?php endif; ?><?php if($listPage<$pages): ?><a class="request-secondary" href="<?= request_escape($listUrl(['p'=>$listPage+1])) ?>">Next<?= customer_icon('chevron') ?></a><?php endif; ?></div></nav>
 <?php endif; ?>
</section>

<?php }; ?>
