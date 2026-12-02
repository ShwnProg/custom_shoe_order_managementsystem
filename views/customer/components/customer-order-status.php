<?php
$flowRecord=$readyOrder?:$order;$flowKind=$readyOrder?'ready':'request';
$flowWork=AdminOperations::enabled($conn)?(new AdminOperations($conn))->work($flowKind,$flowRecord):[];
$flowProgress=OrderPresentation::progress($flowKind,$flowRecord,$flowWork);
$flowAction=$customerStage['action'];$flowDescription=$customerStage['description'];
$flowTarget=match($customerStage['label']){'Quote Ready'=>'#order-quote','Checkout Needed'=>'#order-checkout','Awaiting Payment'=>'#payment-records-title','Ready for Pickup','Awaiting Shoe Inspection'=>'#fulfillment-title','Changes Needed'=>'#order-design',default=>''};
if(DeliveryWorkflow::managed($flowRecord)&&$flowKind==='request'&&$flowRecord['shoe_source']==='own'&&!$flowRecord['shoes_received']&&$customerStage['label']==='Awaiting Shoe Inspection')$flowTarget='#order-quote';
$flowButton=match($customerStage['label']){'Quote Ready'=>'Review your quote','Checkout Needed'=>'Continue to checkout','Awaiting Payment'=>'View payment options','Ready for Pickup'=>'View pickup details','Awaiting Shoe Inspection'=>DeliveryWorkflow::managed($flowRecord)?'View shipping instructions':'View drop-off details','Changes Needed'=>'Review feedback',default=>''};
?>
<section class="order-status-card flow-status-card" aria-label="Current order stage">
 <span class="order-status-icon"><?= customer_icon($flowProgress['completed']?'check':'tracking') ?></span>
 <div class="flow-status-copy"><p class="order-eyebrow"><?= $flowProgress['closed']?'Order closed':($flowProgress['completed']?'Order completed':($flowAction?'Action needed from you':'Waiting for VELTRA')) ?></p><h2><?= request_escape($customerStage['label']) ?></h2><p><?= request_escape($flowDescription) ?></p></div>
 <?php if($flowAction&&$flowTarget): ?><a class="flow-next-link" href="<?= request_escape($flowTarget) ?>"><?= request_escape($flowButton) ?> <?= customer_icon('arrow') ?></a><?php elseif($flowProgress['closed']||$flowProgress['completed']): ?><a class="flow-next-link" href="#order-history">View history <?= customer_icon('arrow') ?></a><?php endif; ?>
</section>
<?php require __DIR__.'/flow-progress.php'; ?>
