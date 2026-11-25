<?php
$customerReadyDetail=true;
$detailProducts=[];foreach((new Catalog($conn))->products(true) as $detailProduct)$detailProducts[$detailProduct['slug']]=$detailProduct;
$detailOps=new AdminOperations($conn);$detailWork=AdminOperations::enabled($conn)?$detailOps->work('ready',$readyOrder):['fulfillment'=>'unconfirmed','courier'=>'','tracking'=>''];
?>
<div class="customer-order-grid">
 <div class="order-main-column">
 <section class="request-panel order-items-panel" aria-labelledby="order-items-title">
  <div class="order-panel-heading"><h2 id="order-items-title">Your items</h2><span><?= array_sum(array_column($readyItems,'quantity')) ?> pair<?= array_sum(array_column($readyItems,'quantity'))===1?'':'s' ?></span></div>
  <?php foreach($readyItems as $item):$pair=json_decode($item['product_snapshot'],true,flags:JSON_THROW_ON_ERROR);$product=$detailProducts[$pair['slug']??'']??null;$itemCover=$product?Catalog::coverPath($product):Catalog::PLACEHOLDER;if($product&&empty($product['is_active'])&&!empty($product['custom_cover']))$itemCover=Catalog::PLACEHOLDER; ?>
  <article class="order-product"><div class="order-product-image"><img src="<?= request_escape(app_url($itemCover)) ?>" alt="<?= request_escape($pair['name']??'Ordered shoes') ?>" width="128" height="108"></div>
   <div class="order-product-info"><h3><?= request_escape($pair['name']??'Ordered shoes') ?></h3><p><?= request_escape($pair['color']??'') ?></p><dl class="order-product-options"><div><dt>Size</dt><dd>EU <?= (int)($pair['eu_size']??0) ?></dd></div><div><dt>Quantity</dt><dd><?= (int)$item['quantity'] ?></dd></div></dl></div>
   <strong class="order-product-price"><?= request_money((int)$item['unit_centavos']*(int)$item['quantity']) ?></strong>
  </article>
  <?php endforeach; ?>
 </section>
 <?php require __DIR__.'/customer-fulfillment.php'; ?>
 </div>
 <?php require __DIR__.'/order-operations.php'; ?>
</div>
