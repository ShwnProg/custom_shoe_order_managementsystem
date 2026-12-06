<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array $readyItems
 * @var array $readyOrder
 */

$customerReadyDetail=true;
$readyCodDetail=($readyOrder['payment_method']??'card')==='cod';
$detailProducts=[];foreach((new Catalog($conn))->products(true) as $detailProduct)$detailProducts[$detailProduct['slug']]=$detailProduct;
$detailOps=new AdminOperations($conn);$detailWork=AdminOperations::enabled($conn)?$detailOps->work('ready',$readyOrder):['fulfillment'=>'unconfirmed','courier'=>'','tracking'=>''];
?>
<div class="customer-order-grid<?= $readyCodDetail?' customer-order-grid--cod':'' ?>">
 <section class="request-panel order-items-panel" aria-labelledby="order-items-title">
  <div class="order-panel-heading"><h2 id="order-items-title">Your items</h2><span><?= array_sum(array_column($readyItems,'quantity')) ?> pair<?= array_sum(array_column($readyItems,'quantity'))===1?'':'s' ?></span></div>
  <?php foreach($readyItems as $item):$pair=json_decode($item['product_snapshot'],true,flags:JSON_THROW_ON_ERROR);$product=$detailProducts[$pair['slug']??'']??null;$itemCover=$product?Catalog::coverPath($product):Catalog::PLACEHOLDER;if($product&&empty($product['is_active'])&&!empty($product['custom_cover']))$itemCover=Catalog::PLACEHOLDER; ?>
  <article class="order-product"><div class="order-product-image"><img src="<?= request_escape(app_url($itemCover)) ?>" alt="<?= request_escape($pair['name']??'Ordered shoes') ?>" width="128" height="108"></div>
   <div class="order-product-info"><h3><?= request_escape($pair['name']??'Ordered shoes') ?></h3><p><?= request_escape($pair['color']??'') ?></p><dl class="order-product-options"><div><dt>Size</dt><dd><?= (int)($pair['eu_size']??0) ?></dd></div><div><dt>Quantity</dt><dd><?= (int)$item['quantity'] ?></dd></div></dl></div>
   <strong class="order-product-price"><?= request_money((int)$item['unit_centavos']*(int)$item['quantity']) ?></strong>
  </article>
  <?php endforeach; ?>
 </section>
 <?php require __DIR__.'/order-operations.php'; ?>
 <?php if(!$readyCodDetail)require __DIR__.'/customer-fulfillment.php'; ?>
 <?php $readyHistory=$detailOps->query("SELECT action,created_at,JSON_UNQUOTE(JSON_EXTRACT(after_data,'$.fulfillment')) AS stage FROM admin_audit WHERE order_kind='ready' AND order_id=? AND action IN ('Ready-to-wear order submitted','ready stage','cancel','Card payment confirmed','payment verify','payment reject','Order confirmed and assigned','Packing started','Order shipped','Order delivered','Order completed','COD collection reported') ORDER BY id DESC",[(int)$readyOrder['id']])->fetchAll(PDO::FETCH_ASSOC); ?>
 <details class="request-panel request-history" id="order-history"><summary>Order history</summary><ol class="request-list">
 <?php foreach($readyHistory as $historyItem):$historyLabel=$historyItem['action']==='ready stage'?(['confirmed'=>'Order confirmed','packing'=>'Packing started','shipped'=>'Order shipped','pickup'=>'Ready for pickup','completed'=>'Order completed'][$historyItem['stage']]??'Fulfillment updated'):match($historyItem['action']){'cancel'=>'Order cancelled','payment verify'=>'Payment record verified','payment reject'=>'Payment record needs attention',default=>$historyItem['action']}; ?>
 <li><strong><?= request_escape($historyLabel) ?></strong><br><time datetime="<?= request_escape(date('c',strtotime($historyItem['created_at']))) ?>"><?= date('M j, Y · g:i a',strtotime($historyItem['created_at'])) ?></time></li>
 <?php endforeach;if(!$readyHistory): ?><li>Order placed on <?= date('M j, Y',strtotime($readyOrder['created_at'])) ?>.</li><?php endif; ?></ol></details>
</div>
