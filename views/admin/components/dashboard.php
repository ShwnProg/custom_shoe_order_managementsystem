<?php
$dashboardOps=AdminOperations::enabled($conn)?new AdminOperations($conn):null;
$canWork=admin_section_allowed($conn,(int)$currentUser['user_id'],'production');
$canOrders=admin_section_allowed($conn,(int)$currentUser['user_id'],'orders');
$canPayments=admin_section_allowed($conn,(int)$currentUser['user_id'],'payments');
$canProducts=admin_section_allowed($conn,(int)$currentUser['user_id'],'products');
$canInventory=admin_section_allowed($conn,(int)$currentUser['user_id'],'inventory');
$canReports=admin_section_allowed($conn,(int)$currentUser['user_id'],'reports');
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
$attentionTone=static function(string $action):string{
    if($action==='Overdue')return 'cancelled';
    if(str_contains($action,'payment')||str_contains($action,'refund'))return 'under_review';
    if(in_array($action,['Review design','Inspect shoes','Receive shoes','Complete QC'],true))return 'quoted';
    return 'in_production';
};
$recentTone=static function(array $item):string{
    $status=$item['status']??'';$fulfillment=$item['fulfillment']??'';
    if($status==='completed'||$fulfillment==='completed'||$status==='ready_for_pickup'||$fulfillment==='pickup')return 'completed';
    if(in_array($status,['cancelled','rejected','declined'],true)||$fulfillment==='cancelled')return 'cancelled';
    if(in_array($status,['in_production','quality_check','shipped'],true)||in_array($fulfillment,['confirmed','packing','shipped'],true))return 'in_production';
    return 'under_review';
};
$recentTypeKey=static fn(array $item):string=>$item['kind']==='ready'?'ready':(($item['source']??'')==='studio'?'studio':'request');
$summaryIcons=['review'=>'eye','payments'=>'payments','production'=>'customize','fulfillment'=>'tracking'];
$quickActions=[];
if($canOrders)$quickActions[]=['label'=>'All orders','icon'=>'orders','url'=>admin_request_url(['view'=>'orders'])];
if($canPayments)$quickActions[]=['label'=>'Payments','icon'=>'payments','url'=>admin_request_url(['view'=>'payments'])];
if($canInventory)$quickActions[]=['label'=>'Inventory','icon'=>'ready','url'=>admin_request_url(['view'=>'inventory'])];
if($canProducts)$quickActions[]=['label'=>'Add product','icon'=>'products','url'=>admin_request_url(['view'=>'products','product'=>'new'])];
if($canReports)$quickActions[]=['label'=>'Reports','icon'=>'reports','url'=>admin_request_url(['view'=>'reports'])];
?>
<?php if($dashboardOps && $dashboardOps->can((int)$currentUser['user_id'],'full')): $setupShop=(new AdminSettings($dashboardOps))->get('shop',[]);if(empty($setupShop['contact'])): ?>
<p class="request-notice dash-setup-notice" role="status">Complete the shop's contact details and delivery pricing before accepting real transactions. <a href="<?= request_escape(admin_request_url(['view'=>'settings'])) ?>">Open Settings</a></p>
<?php endif;endif; ?>

<?php if($canOrders):
    $workload=OrderFlow::page($conn,null,[],1)['counts'];
    $trackedTotal=$workload['progress_all']+$workload['completed_count'];
    $completedPct=$trackedTotal>0?(int)round(($workload['completed_count']/$trackedTotal)*100):0;
?>
<nav class="flow-workload dash-workload" aria-label="Who needs to act">
    <a class="dash-kpi dash-kpi--priority" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'admin'])) ?>"<?= $workload['admin_count']>0?' data-attention="true"':'' ?>>
        <span class="flow-workload-head">
            <span class="dash-kpi-label"><span class="dash-dot" aria-hidden="true"></span>Needs admin action</span>
            <?= customer_icon('chevron') ?>
        </span>
        <strong class="dash-kpi-value"><?= $workload['admin_count'] ?></strong>
        <span class="dash-kpi-sub"><?= $workload['admin_count']>0?'Orders waiting on your team':'All admin actions caught up' ?></span>
    </a>
    <a class="dash-kpi" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'action'])) ?>"<?= $workload['action_count']>0?' data-waiting="true"':'' ?>>
        <span class="flow-workload-head">
            <span class="dash-kpi-label"><span class="dash-dot" aria-hidden="true"></span>Waiting for customer</span>
            <?= customer_icon('chevron') ?>
        </span>
        <strong class="dash-kpi-value"><?= $workload['action_count'] ?></strong>
        <span class="dash-kpi-sub"><?= $workload['action_count']>0?'Quotes, payments, or shoe drop-offs':'No pending customer steps' ?></span>
    </a>
    <a class="dash-kpi dash-kpi--active" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'progress'])) ?>">
        <span class="flow-workload-head">
            <span class="dash-kpi-label"><span class="dash-dot" aria-hidden="true"></span>Active orders</span>
            <?= customer_icon('chevron') ?>
        </span>
        <strong class="dash-kpi-value"><?= $workload['progress_all'] ?></strong>
        <span class="dash-kpi-meter">
            <span class="dash-kpi-sub"><?= $workload['completed_count'] ?> completed · <?= $workload['all_count'] ?> total</span>
            <?php if($trackedTotal>0): ?><span class="dash-progress-track" aria-hidden="true"><span class="dash-progress-fill" style="width:<?= $completedPct ?>%"></span></span><?php endif; ?>
        </span>
    </a>
</nav>
<?php endif; ?>

<?php if($summaries): ?>
<section class="admin-summary dash-pipeline" aria-label="Order summary">
<?php foreach($summaries as $summary): $hasItems=$summary['count']>0; ?>
    <article data-summary="<?= $summary['key'] ?>"<?= $hasItems?' data-has-items="true"':'' ?>>
        <div class="dash-stage-head">
            <span class="admin-summary-icon" aria-hidden="true"><?= customer_icon($summaryIcons[$summary['key']] ?? 'bag') ?></span>
            <h2><?= request_escape($summary['label']) ?></h2>
        </div>
        <p class="dash-stage-count"><strong><?= $summary['count'] ?></strong> <span><?= $summary['unit'] ?></span></p>
        <div class="admin-summary-links"><?php foreach($summary['links'] as $link): ?><a href="<?= request_escape(admin_request_url($link['context'])) ?>"><span><?= request_escape($link['label']) ?><?= isset($link['count'])?' ('.$link['count'].')':'' ?></span><?= customer_icon('chevron') ?></a><?php endforeach; ?></div>
    </article>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if($quickActions||$canOrders): ?>
<section class="dash-toolbar" aria-label="Quick actions and order search">
    <?php if($quickActions): ?>
    <div class="dash-quick-links">
        <?php foreach($quickActions as $qa): ?>
        <a class="dash-quick-pill" href="<?= request_escape($qa['url']) ?>"><?= customer_icon($qa['icon']) ?><span><?= request_escape($qa['label']) ?></span></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if($canOrders): ?>
    <form class="dash-quick-search" method="get" action="<?= request_escape(app_url('views/admin/customization-requests.php')) ?>" role="search" aria-label="Quick order lookup">
        <input type="hidden" name="view" value="orders">
        <label class="sr-only" for="dash-order-search">Find order number or customer</label>
        <div class="admin-search"><?= customer_icon('search') ?><input id="dash-order-search" type="search" name="q" placeholder="Jump to order # or customer..." autocomplete="off"></div>
        <button class="request-secondary dash-search-btn" type="submit">Find</button>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if($summaries): ?>
<div class="admin-dashboard-columns dash-columns">
<section class="admin-dashboard-section dash-card" aria-labelledby="attention-title">
    <header class="admin-section-heading admin-section-heading--split">
        <div class="dash-card-title">
            <h2 id="attention-title">Needs attention</h2>
            <?php if($attention): ?><span class="dash-count-badge" data-active="true"><?= count($attention) ?></span><?php endif; ?>
        </div>
        <?php $viewQueues($queues,'All queues'); ?>
    </header>
    <?php if(!$attention): ?><p class="admin-caught-up"><?= customer_icon('check') ?><span>You’re all caught up.</span></p><?php else: ?>
    <div class="admin-attention-list">
    <?php foreach($attention as $item): $itemUrl=admin_request_url(AdminDashboard::context($item),(int)$item['id']); $aTone=$attentionTone($item['action']); ?>
        <article class="admin-attention-row" data-order="<?= $item['kind'].':'.$item['id'] ?>" data-row-href="<?= request_escape($itemUrl) ?>">
            <div class="dash-attention-id">
                <a href="<?= request_escape($itemUrl) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a>
                <span class="dash-type-tag"><?= request_escape(AdminDashboard::type($item)) ?></span>
            </div>
            <span class="dash-action-cell">
                <span class="request-status<?= $item['action']==='Overdue'?' admin-overdue':'' ?>" data-status="<?= request_escape($aTone) ?>"><?= request_escape($item['action']) ?><?= isset($item['payment_id'])?' #'.(int)$item['payment_id']:'' ?></span>
            </span>
            <span class="dash-attention-meta">
                <time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time>
                <?= customer_icon('chevron','dash-row-chevron') ?>
            </span>
        </article>
    <?php endforeach; ?>
    </div><?php endif; ?>
</section>
<?php else: ?>
<div class="admin-dashboard-columns dash-columns">
<p><a class="request-link" href="<?= request_escape(admin_request_url(['view'=>'products'])) ?>">Manage products and stock</a></p>
<?php endif; ?>

<?php if(admin_section_allowed($conn,(int)$currentUser['user_id'],'requests')):
    $recentTypes=[];
    foreach($recent as $rItem){ $recentTypes[$recentTypeKey($rItem)]=true; }
?>
<section class="admin-dashboard-section dash-card" aria-labelledby="recent-title" data-dash-recent>
    <header class="admin-section-heading admin-section-heading--split">
        <div class="dash-card-title">
            <h2 id="recent-title">Recent orders</h2>
            <?php if($recent): ?><span class="dash-count-badge"><?= count($recent) ?></span><?php endif; ?>
        </div>
        <div class="dash-card-controls">
            <?php if($recent && count($recentTypes)>1): ?>
            <div class="dash-filter-pills" role="group" aria-label="Filter recent orders by type">
                <button type="button" class="dash-filter-pill is-active" data-recent-filter="all" aria-pressed="true">All</button>
                <?php if(isset($recentTypes['studio'])): ?><button type="button" class="dash-filter-pill" data-recent-filter="studio" aria-pressed="false">3D design</button><?php endif; ?>
                <?php if(isset($recentTypes['ready'])): ?><button type="button" class="dash-filter-pill" data-recent-filter="ready" aria-pressed="false">Ready-to-wear</button><?php endif; ?>
                <?php if(isset($recentTypes['request'])): ?><button type="button" class="dash-filter-pill" data-recent-filter="request" aria-pressed="false">Custom</button><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php $viewQueues([
                ['label'=>'All Orders','context'=>['view'=>'orders']],
                ['label'=>'3D Design Orders','context'=>['view'=>'studio']],
                ['label'=>'Ready-to-Wear Orders','context'=>['view'=>'ready']],
                ['label'=>'Customization Requests','context'=>['view'=>'requests']],
            ],'Categories'); ?>
        </div>
    </header>
    <?php if(!$recent): ?><p class="admin-caught-up">No orders yet.</p><?php else: ?>
    <div class="ops-table-wrap"><table class="ops-table admin-recent-table" role="table"><caption class="sr-only">Five most recently updated orders across all sources</caption><thead><tr><th id="recent-order" scope="col">Order</th><th id="recent-customer" scope="col">Customer</th><th id="recent-status" scope="col">Status</th><th id="recent-updated" scope="col">Updated</th></tr></thead><tbody>
    <?php foreach($recent as $item): $rUrl=admin_request_url(AdminDashboard::context($item),(int)$item['id']); $rType=$recentTypeKey($item); $rTone=$recentTone($item); ?>
        <tr role="row" data-order-type="<?= request_escape($rType) ?>" data-row-href="<?= request_escape($rUrl) ?>">
            <td headers="recent-order" role="cell"><a href="<?= request_escape($rUrl) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a><small><?= request_escape(AdminDashboard::type($item)) ?></small></td>
            <td headers="recent-customer" role="cell"><?= request_escape($item['firstname'].' '.$item['lastname']) ?></td>
            <td headers="recent-status" role="cell"><span class="request-status" data-status="<?= request_escape($rTone) ?>"><?= request_escape(ucfirst(AdminDashboard::status($item))) ?></span></td>
            <td headers="recent-updated" role="cell"><time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time></td>
        </tr>
    <?php endforeach; ?></tbody></table></div>
    <p class="dash-filter-empty" hidden>No recent orders in this category.</p>
    <?php endif; ?>
</section>
<?php endif; ?>
</div>
