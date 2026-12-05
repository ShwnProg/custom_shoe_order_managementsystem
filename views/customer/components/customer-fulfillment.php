<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var array|null $order
 * @var array|null $readyOrder
 */

$fulfillmentReady=!empty($readyOrder);
$fulfillmentSnapshot=$fulfillmentReady?[]:(json_decode($order['shoe_snapshot']??'null',true)??[]);
$fulfillmentContact=$fulfillmentReady?$readyOrder:($fulfillmentSnapshot['request_details']??[]);
$fulfillmentMethod=$fulfillmentContact['fulfillment']??null;
$fulfillmentShop=(new AdminSettings(new AdminOperations($conn)))->get('shop',[]);
$fulfillmentWork=$fulfillmentReady?($detailWork??(new AdminOperations($conn))->work('ready',$readyOrder)):(new AdminOperations($conn))->work('request',$order);
$fulfillmentCancelled=($fulfillmentReady?$readyOrder['status']:$order['status'])==='cancelled';
?>
<section class="request-panel order-fulfillment-panel" aria-labelledby="fulfillment-title">
 <div class="order-panel-heading"><h2 id="fulfillment-title"><?= customer_icon($fulfillmentMethod==='delivery'?'fulfillment':'location') ?><?= match($fulfillmentMethod){'delivery'=>'Delivery details','pickup'=>'Store pickup',default=>'Fulfillment details'} ?></h2></div>
 <div class="order-fulfillment-columns"><div><p class="order-label"><?= $fulfillmentMethod==='delivery'?'Recipient':'Pickup contact' ?></p>
  <p class="order-contact-name"><?= request_escape($fulfillmentContact['contact_name']??'Contact details not recorded') ?></p>
  <?php if(!empty($fulfillmentContact['contact_phone'])): ?><p class="order-muted"><?= request_escape($fulfillmentContact['contact_phone']) ?></p><?php endif; ?>
  <?php if($fulfillmentMethod==='delivery'&&!empty($fulfillmentContact['delivery_address'])): ?><p class="order-address"><?= nl2br(request_escape($fulfillmentContact['delivery_address'])) ?></p><?php endif; ?>
 </div>
 <div><p class="order-label"><?= match($fulfillmentMethod){'delivery'=>'Delivery update','pickup'=>'Pickup location',default=>'Handover arrangements'} ?></p>
 <?php if($fulfillmentMethod==='pickup'): ?>
  <p class="order-address"><?= !empty($fulfillmentShop['pickup'])?nl2br(request_escape($fulfillmentShop['pickup'])):'Contact VELTRA to confirm the collection point.' ?></p>
 <?php elseif($fulfillmentMethod===null): ?><p class="order-muted">Contact VELTRA to confirm pickup or delivery arrangements.</p>
 <?php elseif(!empty($fulfillmentWork['courier'])||!empty($fulfillmentWork['tracking'])): ?>
  <?php if(!empty($fulfillmentWork['courier'])): ?><p><?= request_escape($fulfillmentWork['courier']) ?></p><?php endif; ?>
  <?php if(!empty($fulfillmentWork['tracking'])): ?><p class="order-muted">Tracking: <span class="order-reference"><?= request_escape($fulfillmentWork['tracking']) ?></span></p><?php endif; ?>
 <?php else: ?><p class="order-muted"><?= $fulfillmentCancelled?'This order has been cancelled.':'Tracking details will appear here after dispatch.' ?></p><?php endif; ?>
 </div></div>
 <?php if($fulfillmentMethod==='pickup'&&!$fulfillmentCancelled&&($fulfillmentWork['fulfillment']??'')!=='completed'): ?><p class="order-pickup-note"><?= customer_icon('bell') ?><?= ($fulfillmentWork['fulfillment']??'')==='pickup'?'Your order is ready to collect. Contact the shop to arrange pickup.':'Please wait for a Ready for Pickup update before visiting the shop.' ?></p><?php endif; ?>
 <?php if(!empty($fulfillmentShop['contact'])):$shopPhone=trim((string)$fulfillmentShop['contact']); ?>
 <div class="order-shop-contact"><span>Need help with your order?</span><?php if(preg_match('/^\+?[\d ()-]+$/D',$shopPhone)): ?><a href="tel:<?= request_escape(preg_replace('/[^+\d]/','',$shopPhone)) ?>" aria-label="Call VELTRA at <?= request_escape($shopPhone) ?>">Contact VELTRA <?= customer_icon('arrow') ?></a><?php else: ?><span><?= nl2br(request_escape($shopPhone)) ?></span><?php endif; ?></div>
 <?php endif; ?>
</section>
