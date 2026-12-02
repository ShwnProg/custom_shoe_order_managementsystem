<?php
$dashboardOps=AdminOperations::enabled($conn)?new AdminOperations($conn):null;
$canWork=admin_section_allowed($conn,(int)$currentUser['user_id'],'production');
$queues=[];
foreach($summaries as $summary)foreach($summary['links'] as $link)$queues[]=$link;
if($canWork){
    $queues[]=['label'=>'Inspections','context'=>['view'=>'production','status'=>'inspection']];
    $queues[]=['label'=>'Awaiting shoes','context'=>['view'=>'production','status'=>'receipt']];
    $queues[]=['label'=>'Ready for production','context'=>['view'=>'production','status'=>'ready']];
    $queues[]=['label'=>'Quality checks','context'=>['view'=>'production','status'=>'quality']];
    if($dashboardOps){
        $queues[]=['label'=>'Overdue jobs','context'=>['view'=>'production','status'=>'overdue']];
        $queues[]=['label'=>'Ready-to-wear confirmations','context'=>['view'=>'ready','status'=>'stage_unconfirmed']];
        $queues[]=['label'=>'Ready-to-wear packing','context'=>['view'=>'ready','status'=>'stage_confirmed']];
    }
}
$viewQueues=static function(array $links,string $label):void{ ?>
<details class="admin-queue-links"><summary><?= request_escape($label) ?><?= customer_icon('chevron') ?></summary><div><?php foreach($links as $link): ?><a href="<?= request_escape(admin_request_url($link['context'])) ?>"><?= request_escape($link['label']) ?></a><?php endforeach; ?></div></details>
<?php };
?>
<?php if(admin_section_allowed($conn,(int)$currentUser['user_id'],'orders')):$workload=OrderFlow::page($conn,null,[],1)['counts']; ?>
<nav class="flow-workload" aria-label="Who needs to act"><a href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'admin'])) ?>"<?= $workload['admin_count']>0?' data-attention="true"':'' ?>><span class="flow-workload-head"><span>Needs admin action</span><?= customer_icon('chevron') ?></span><strong><?= $workload['admin_count'] ?></strong></a><a href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'action'])) ?>"><span class="flow-workload-head"><span>Waiting for customer</span><?= customer_icon('chevron') ?></span><strong><?= $workload['action_count'] ?></strong></a><a href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'progress'])) ?>"><span class="flow-workload-head"><span>Active orders</span><?= customer_icon('chevron') ?></span><strong><?= $workload['progress_all'] ?></strong></a></nav>
<?php endif; ?>
<?php if($dashboardOps && $dashboardOps->can((int)$currentUser['user_id'],'full')): $setupShop=(new AdminSettings($dashboardOps))->get('shop',[]);if(empty($setupShop['contact'])||empty($setupShop['pickup'])): ?>
<p class="request-notice" role="status">Complete the shop's contact details and pickup information before accepting real transactions. <a href="<?= request_escape(admin_request_url(['view'=>'settings'])) ?>">Open Settings</a></p>
<?php endif;endif; ?>
<?php if($summaries): ?>
<section class="admin-summary" aria-label="Order summary">
<?php foreach($summaries as $summary): ?>
    <article data-summary="<?= $summary['key'] ?>">
        <h2><?= request_escape($summary['label']) ?><span class="admin-summary-icon" aria-hidden="true"><?= customer_icon(['review'=>'eye','payments'=>'payments','production'=>'customize','fulfillment'=>'tracking'][$summary['key']] ?? 'bag') ?></span></h2>
        <p><strong><?= $summary['count'] ?></strong> <span><?= $summary['unit'] ?></span></p>
        <div class="admin-summary-links"><?php foreach($summary['links'] as $link): ?><a href="<?= request_escape(admin_request_url($link['context'])) ?>"><?= request_escape($link['label']) ?><?= isset($link['count'])?' '.$link['count']:'' ?><?= customer_icon('chevron') ?></a><?php endforeach; ?></div>
    </article>
<?php endforeach; ?>
</section>
<div class="admin-dashboard-columns">
<section class="admin-dashboard-section" aria-labelledby="attention-title">
    <header class="admin-section-heading admin-section-heading--split"><h2 id="attention-title">Needs attention</h2><?php $viewQueues($queues,'View queues'); ?></header>
    <?php if(!$attention): ?><p class="admin-caught-up">You’re all caught up.</p><?php else: ?>
    <div class="admin-attention-list">
    <?php foreach($attention as $item): ?>
        <article class="admin-attention-row" data-order="<?= $item['kind'].':'.$item['id'] ?>">
            <div><a href="<?= request_escape(admin_request_url(AdminDashboard::context($item),(int)$item['id'])) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a><span><?= request_escape(AdminDashboard::type($item)) ?></span></div>
            <span <?= $item['action']==='Overdue'?'class="admin-overdue"':'' ?>><?= request_escape($item['action']) ?><?= isset($item['payment_id'])?' #'.(int)$item['payment_id']:'' ?></span>
            <time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time>
        </article>
    <?php endforeach; ?>
    </div><?php endif; ?>
</section>
<?php else: ?>
<div class="admin-dashboard-columns">
<p><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'products'])) ?>">Manage products and stock</a></p>
<?php endif; ?>
<?php if(admin_section_allowed($conn,(int)$currentUser['user_id'],'requests')): ?>
<section class="admin-dashboard-section" aria-labelledby="recent-title">
    <header class="admin-section-heading admin-section-heading--split"><h2 id="recent-title">Recent orders</h2><?php $viewQueues([
        ['label'=>'3D Design Orders','context'=>['view'=>'studio']],
        ['label'=>'Ready-to-Wear Orders','context'=>['view'=>'ready']],
        ['label'=>'Customization Requests','context'=>['view'=>'requests']],
    ],'View queues'); ?></header>
    <?php if(!$recent): ?><p class="admin-caught-up">No orders yet.</p><?php else: ?>
    <div class="ops-table-wrap"><table class="ops-table admin-recent-table" role="table"><caption class="sr-only">Five most recently updated orders across all sources</caption><thead><tr><th id="recent-order" scope="col">Order</th><th id="recent-customer" scope="col">Customer</th><th id="recent-status" scope="col">Status</th><th id="recent-updated" scope="col">Updated</th></tr></thead><tbody>
    <?php foreach($recent as $item): ?>
        <tr role="row"><td headers="recent-order" role="cell"><a href="<?= request_escape(admin_request_url(AdminDashboard::context($item),(int)$item['id'])) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a><small><?= request_escape(AdminDashboard::type($item)) ?></small></td><td headers="recent-customer" role="cell"><?= request_escape($item['firstname'].' '.$item['lastname']) ?></td><td headers="recent-status" role="cell"><?= request_escape(AdminDashboard::status($item)) ?></td><td headers="recent-updated" role="cell"><time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php endif; ?>
</div>
