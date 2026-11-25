<section class="order-status-card" aria-label="Current order stage">
 <span class="order-status-icon"><?= customer_icon(in_array($customerStage['label'],['Completed','Ready for Pickup'],true)?'check':'tracking') ?></span>
 <div><p class="order-eyebrow">Order status</p><h2><?= request_escape($customerStage['label']) ?></h2><p><?= request_escape($customerStage['description']) ?></p></div>
</section>
<?php if($readyOrder && $readyOrder['status']!=='cancelled'):
 $progressWork=AdminOperations::enabled($conn)?(new AdminOperations($conn))->work('ready',$readyOrder):['fulfillment'=>'unconfirmed'];
 $progressState=$progressWork['fulfillment'];
 $progressIndex=match($progressState){'confirmed','packing'=>1,'pickup','shipped'=>2,'completed'=>3,default=>0};
 $progressSteps=['Order placed','Preparing',$readyOrder['fulfillment']==='pickup'?'Ready for pickup':'Shipped','Completed'];
?>
<ol class="order-tracking" aria-label="Order progress">
 <?php foreach($progressSteps as $stepIndex=>$stepLabel):$stepState=$stepIndex<$progressIndex?'complete':($stepIndex===$progressIndex?'current':'upcoming'); ?>
 <li data-state="<?= $stepState ?>"<?= $stepState==='current'?' aria-current="step"':'' ?>><span class="order-tracking-marker"><?= $stepIndex<$progressIndex?customer_icon('check'):$stepIndex+1 ?></span><span><?= request_escape($stepLabel) ?></span></li>
 <?php endforeach; ?>
</ol>
<?php endif; ?>
