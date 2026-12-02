<?php
$manageReady=(bool)$readyOrder;$manageKind=$manageReady?'ready':'request';$manageOrder=$manageReady?$readyOrder:$order;
if(AdminOperations::enabled($conn)){
    $manageOps=new AdminOperations($conn);$manageOrder=$manageOps->order($manageKind,(int)$manageOrder['id']);$manageWork=$manageOps->work($manageKind,$manageOrder);$manageReceived=$manageOps->totals($manageKind,(int)$manageOrder['id'])['received'];
}else{$manageWork=['fulfillment'=>'unconfirmed'];$manageReceived=$manageReady&&$manageOrder['status']==='paid'?(int)$manageOrder['total_centavos']:0;}
$manageRules=OrderManagement::rules($manageKind,$manageOrder,$manageWork,$manageReceived);
$manageNext=$manageRules['next'];
$managePending=isset($manageOps)?(int)$manageOps->query("SELECT COUNT(*) FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'",[$manageKind,(int)$manageOrder['id']])->fetchColumn():0;
$flowProgress=OrderPresentation::progress($manageKind,$manageOrder,$manageWork);
$manageTarget='';$manageButton='';$manageOwner='Waiting for customer';
$manageStatus=$manageOrder['status'];$manageCanWork=isset($manageOps)&&$manageOps->can((int)$currentUser['user_id'],'production');$manageCanReview=isset($manageOps)&&$manageOps->can((int)$currentUser['user_id'],'review');$manageCanPay=isset($manageOps)&&$manageOps->can((int)$currentUser['user_id'],'payments');
if($manageRules['closed'])$manageOwner='Closed order';
elseif($manageReady&&$manageRules['nextReady']!==null&&$manageCanWork){$manageTarget='#order-fulfillment';$manageButton='Continue fulfillment';}
elseif(!$manageReady&&$manageStatus==='under_review'&&!$manageRules['studio']&&$manageCanReview){$manageTarget='#order-review';$manageButton='Review and quote';}
elseif($managePending>0&&$manageCanPay){$manageTarget='#payment-records-title';$manageButton='Review payment entries';$manageNext='Verify the pending payment or refund entries against the actual collection records.';}
elseif(!$manageReady&&($manageRules['production']||$manageRules['inspection']||in_array($manageStatus,['in_production','quality_check','shipped','ready_for_pickup'],true))&&$manageCanWork){$manageTarget=$manageStatus==='quality_check'&&!$manageRules['dispatch']?'#order-quality':'#order-review';$manageButton='Review next action';}
elseif(($manageReady&&$manageStatus==='awaiting_payment')||(!$manageReady&&$manageStatus==='accepted'&&!$manageOrder['payment_verified']))$manageOwner='Waiting for customer';
elseif(!in_array($manageStatus,['quoted','changes_requested','declined'],true)&&!($manageRules['studio']&&$manageStatus==='under_review'))$manageOwner='Waiting for Admin';
if(DeliveryWorkflow::managed($manageOrder)&&!$manageRules['closed']&&($manageReady||!in_array($manageStatus,['under_review','changes_requested','quoted','declined'],true))){$manageTarget='#workflow-title';$manageButton='View order progress';$manageOwner=$manageWork['confirmed_at']?'Assigned Staff handles this order':'Admin confirmation needed';if($managePending>0){$manageTarget='#payment-records-title';$manageButton='Review collection';$manageOwner='Admin action needed';}}
if($manageTarget&&!DeliveryWorkflow::managed($manageOrder))$manageOwner='Admin action needed';
?>
<section class="admin-manage-heading<?= $manageRules['closed']?' is-closed':'' ?>" aria-label="Order workflow">
    <div class="admin-manage-heading__title">
        <div class="admin-manage-heading__meta">
            <p class="admin-eyebrow"><?= request_escape($manageRules['label']) ?></p>
            <span class="admin-manage-mode"><?= $manageRules['ready']?'Stock & fulfillment':($manageRules['studio']?'Calculated pricing':'Reference & quote') ?></span>
        </div>
        <?php if($manageTarget&&!$manageRules['closed']): ?><a class="flow-next-link" href="<?= request_escape($manageTarget) ?>"><?= request_escape($manageButton) ?> <?= customer_icon('arrow') ?></a><?php endif; ?>
    </div>
    <?php require __DIR__.'/../../customer/components/flow-progress.php'; ?>
    <?php if(!$manageRules['closed']): ?>
    <div class="flow-manage-next" aria-label="Next required action">
        <div>
            <span class="flow-owner"><?= request_escape($manageOwner) ?></span>
            <p><?= request_escape($manageNext) ?></p>
            <?php if(!$manageReady&&in_array($manageStatus,['accepted','in_production','quality_check'],true)):
            $manageChecks=DeliveryWorkflow::managed($manageOrder)&&($manageOrder['payment_method']??'card')==='cod'?['COD selected — prepayment not required'=>true]:['Payment verified'=>(bool)$manageOrder['payment_verified']];if($manageRules['own'])$manageChecks+=['Shoes received'=>(bool)$manageOrder['shoes_received'],'Inspection passed'=>(bool)$manageOrder['shoes_inspected']];if($manageStatus==='quality_check')$manageChecks['QC passed']=($manageWork['qc_state']??'pending')==='pass'; ?>
            <ul class="flow-requirements"><?php foreach($manageChecks as $checkLabel=>$checkDone): ?><li data-done="<?= $checkDone?'true':'false' ?>"><?= customer_icon($checkDone?'check':'clock') ?><?= request_escape($checkLabel) ?> · <?= $checkDone?'Complete':'Pending' ?></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
