<?php
$manageReady=(bool)$readyOrder;$manageKind=$manageReady?'ready':'request';$manageOrder=$manageReady?$readyOrder:$order;
if(AdminOperations::enabled($conn)){
    $manageOps=new AdminOperations($conn);$manageOrder=$manageOps->order($manageKind,(int)$manageOrder['id']);$manageWork=$manageOps->work($manageKind,$manageOrder);$manageReceived=$manageOps->totals($manageKind,(int)$manageOrder['id'])['received'];
}else{$manageWork=['fulfillment'=>'unconfirmed'];$manageReceived=$manageReady&&$manageOrder['status']==='paid'?(int)$manageOrder['total_centavos']:0;}
$manageRules=OrderManagement::rules($manageKind,$manageOrder,$manageWork,$manageReceived);
?>
<section class="admin-manage-heading" aria-label="Order workflow">
    <div class="admin-manage-heading__title"><div><p class="admin-eyebrow"><?= request_escape($manageRules['label']) ?></p><h2>Manage <?= request_escape($manageReady?ready_order_number((int)$manageOrder['id']):request_number((int)$manageOrder['id'])) ?></h2></div><span class="admin-manage-mode"><?= $manageRules['ready']?'Stock & fulfillment':($manageRules['studio']?'Calculated pricing':'Reference & quote') ?></span></div>
    <ol class="admin-manage-steps" aria-label="Category workflow"><?php foreach($manageRules['steps'] as $manageStep): ?><li><?= request_escape($manageStep) ?></li><?php endforeach; ?></ol>
    <p class="admin-manage-next"><strong><?= $manageRules['closed']?'Order status':'Next step' ?></strong><?= request_escape($manageRules['next']) ?></p>
</section>
