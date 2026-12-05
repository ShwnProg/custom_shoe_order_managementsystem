<?php
/**
 * View context supplied by the including page/controller.
 * @var array|null $order
 * @var array|null $readyOrder
 */

$detailRecord=$readyOrder?:$order;
$detailNumber=$readyOrder?ready_order_number((int)$readyOrder['id']):request_number((int)$order['id']);
$detailType=$readyOrder?'Ready-to-wear order':($order['shoe_source']==='studio'?'Custom 3D order':'Custom design request');
$detailCreated=strtotime((string)($detailRecord['created_at']??''));
?>
<header class="order-detail-header">
 <div class="customer-container">
  <a class="order-back-link" href="<?= request_escape(request_order_url()) ?>"><?= customer_icon('arrow') ?>Back to My Orders</a>
  <div class="order-heading-row"><div><p class="order-eyebrow"><?= request_escape($detailType) ?></p><h1>Order <?= request_escape($detailNumber) ?></h1>
   <?php if($detailCreated): ?><p class="order-placed">Placed on <time datetime="<?= date('Y-m-d',$detailCreated) ?>"><?= date('F j, Y',$detailCreated) ?></time></p><?php endif; ?>
  </div><span class="order-brand-note" aria-hidden="true">VELTRA</span></div>
 </div>
</header>
