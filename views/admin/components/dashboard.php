<?php
/**
 * View context supplied by the including page/controller.
 * @var array $attention
 * @var PDO $conn
 * @var array $currentUser
 * @var array $recent
 * @var array $summaries
 */
$dashboardOps=AdminOperations::enabled($conn)?new AdminOperations($conn):null;
$canOrders=admin_section_allowed($conn,(int)$currentUser['user_id'],'orders');
$canProducts=admin_section_allowed($conn,(int)$currentUser['user_id'],'products');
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
?>
<div class="ui-stack">
<?php if($dashboardOps && $dashboardOps->can((int)$currentUser['user_id'],'full')): $setupShop=(new AdminSettings($dashboardOps))->get('shop',[]);if(empty($setupShop['contact'])): ?>
<p class="ui-notice" role="status"><span>Complete the shop's contact details and delivery pricing before accepting real transactions.</span><a class="ui-link" href="<?= request_escape(admin_request_url(['view'=>'settings'])) ?>">Open Settings</a></p>
<?php endif;endif; ?>

<?php if($canOrders):
    $workload=OrderFlow::page($conn,null,[],1)['counts'];
?>
<nav class="ui-kpi-grid" aria-label="Order overview">
    <a class="ui-kpi ui-kpi--priority" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'admin'])) ?>"<?= $workload['admin_count']>0?' data-active="true"':'' ?>>
        <span class="ui-kpi-head"><span class="ui-kpi-label">Needs your action</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $workload['admin_count'] ?></strong>
        <span class="ui-kpi-sub"><?= $workload['admin_count']>0?'Orders awaiting your decision':'All caught up' ?></span>
    </a>
    <a class="ui-kpi" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'action'])) ?>">
        <span class="ui-kpi-head"><span class="ui-kpi-label">Waiting for customer</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $workload['action_count'] ?></strong>
        <span class="ui-kpi-sub"><?= $workload['action_count']>0?'Quotes, payments, or shoe shipping':'None waiting' ?></span>
    </a>
    <a class="ui-kpi" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'staff'])) ?>">
        <span class="ui-kpi-head"><span class="ui-kpi-label">Staff working</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $workload['staff_count'] ?></strong>
        <span class="ui-kpi-sub"><?= $workload['completed_count'] ?> completed · <?= $workload['all_count'] ?> total</span>
    </a>
</nav>
<?php endif; ?>

<?php if($canOrders || $canProducts): ?>
<div class="ui-toolbar" aria-label="Order search and primary action">
    <?php if($canOrders): ?>
    <form class="ui-toolbar-search" method="get" action="<?= request_escape(app_url('views/admin/customization-requests.php')) ?>" role="search" aria-label="Find an order">
        <input type="hidden" name="view" value="orders">
        <label class="sr-only" for="dash-order-search">Search order number or customer</label>
        <div class="admin-search"><?= customer_icon('search') ?><input id="dash-order-search" type="search" name="q" placeholder="Search order # or customer..." autocomplete="off"></div>
        <button class="ui-btn--secondary" type="submit">Find</button>
    </form>
    <?php endif; ?>
    <?php if($canProducts): ?>
    <a class="ui-btn--primary" href="<?= request_escape(admin_request_url(['view'=>'products','product'=>'new'])) ?>"><?= customer_icon('plus') ?><span>Add product</span></a>
    <?php elseif($canOrders): ?>
    <a class="ui-btn--primary" href="<?= request_escape(admin_request_url(['view'=>'orders'])) ?>"><span>View all orders</span></a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if($summaries): ?>
<section class="ui-card" aria-labelledby="attention-title">
    <header class="ui-card-header">
        <div class="ui-card-title-group">
            <h2 id="attention-title">Needs attention</h2>
            <?php if($attention): ?><span class="ui-count"><?= count($attention) ?></span><?php endif; ?>
        </div>
        <?php if($canOrders): ?><a class="ui-link" href="<?= request_escape(admin_request_url(['view'=>'orders','stage'=>'admin'])) ?>">View all</a><?php endif; ?>
    </header>
    <?php if(!$attention): ?>
    <p class="ui-empty">No orders waiting.</p>
    <?php else: ?>
    <div class="ui-attention-list">
    <?php foreach($attention as $item): $itemUrl=admin_request_url(AdminDashboard::context($item),(int)$item['id']); $aTone=$attentionTone($item['action']); ?>
        <article class="ui-attention-row" data-order="<?= $item['kind'].':'.$item['id'] ?>" data-row-href="<?= request_escape($itemUrl) ?>">
            <div class="ui-attention-main">
                <a class="ui-attention-ref" href="<?= request_escape($itemUrl) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a>
                <span class="ui-attention-type"><?= request_escape(AdminDashboard::type($item)) ?></span>
            </div>
            <span class="request-status<?= $item['action']==='Overdue'?' admin-overdue':'' ?>" data-status="<?= request_escape($aTone) ?>"><?= request_escape($item['action']) ?><?= isset($item['payment_id'])?' #'.(int)$item['payment_id']:'' ?></span>
            <span class="ui-attention-meta">
                <time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time>
                <?= customer_icon('chevron') ?>
            </span>
        </article>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="ui-card">
    <p class="ui-empty"><span>Catalog access active.</span> <a class="ui-link" href="<?= request_escape(admin_request_url(['view'=>'products'])) ?>">Manage products</a></p>
</section>
<?php endif; ?>

<?php if(admin_section_allowed($conn,(int)$currentUser['user_id'],'requests')):
    $recentTypes=[];
    foreach($recent as $rItem){ $recentTypes[$recentTypeKey($rItem)]=true; }
?>
<section class="ui-card" aria-labelledby="recent-title" data-dash-recent>
    <header class="ui-card-header">
        <div class="ui-card-title-group">
            <h2 id="recent-title">Recent orders</h2>
            <?php if($recent): ?><span class="ui-count"><?= count($recent) ?></span><?php endif; ?>
        </div>
        <div class="ui-card-controls">
            <?php if($recent && count($recentTypes)>1): ?>
            <div class="ui-tabs" role="group" aria-label="Filter recent orders by type">
                <button type="button" class="ui-tab is-active" data-recent-filter="all" aria-pressed="true">All</button>
                <?php if(isset($recentTypes['studio'])): ?><button type="button" class="ui-tab" data-recent-filter="studio" aria-pressed="false">3D design</button><?php endif; ?>
                <?php if(isset($recentTypes['ready'])): ?><button type="button" class="ui-tab" data-recent-filter="ready" aria-pressed="false">Ready-to-wear</button><?php endif; ?>
                <?php if(isset($recentTypes['request'])): ?><button type="button" class="ui-tab" data-recent-filter="request" aria-pressed="false">Custom</button><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if($canOrders): ?><a class="ui-link" href="<?= request_escape(admin_request_url(['view'=>'orders'])) ?>">All orders</a><?php endif; ?>
        </div>
    </header>
    <?php if(!$recent): ?>
    <p class="ui-empty">No orders yet.</p>
    <?php else: ?>
    <div class="ui-table-wrap ops-table-wrap">
        <table class="ui-table ops-table">
            <caption class="sr-only">Most recently updated orders across all sources</caption>
            <thead>
                <tr>
                    <th id="recent-order" scope="col">Order</th>
                    <th id="recent-customer" scope="col">Customer</th>
                    <th id="recent-status" scope="col">Status</th>
                    <th id="recent-updated" scope="col" class="ui-num">Updated</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($recent as $item): $rUrl=admin_request_url(AdminDashboard::context($item),(int)$item['id']); $rType=$recentTypeKey($item); $rTone=$recentTone($item); ?>
                <tr data-order-type="<?= request_escape($rType) ?>" data-row-href="<?= request_escape($rUrl) ?>">
                    <td headers="recent-order"><a class="ui-ref-link" href="<?= request_escape($rUrl) ?>"><?= request_escape(AdminDashboard::reference($item)) ?></a><small><?= request_escape(AdminDashboard::type($item)) ?></small></td>
                    <td headers="recent-customer"><?= request_escape($item['firstname'].' '.$item['lastname']) ?></td>
                    <td headers="recent-status"><span class="request-status" data-status="<?= request_escape($rTone) ?>"><?= request_escape(ucfirst(AdminDashboard::status($item))) ?></span></td>
                    <td headers="recent-updated" class="ui-num"><time datetime="<?= request_escape(date('Y-m-d',strtotime($item['relevant_date']))) ?>"><?= request_escape(date('M j',strtotime($item['relevant_date']))) ?></time></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="ui-empty dash-filter-empty" hidden>No recent orders in this category.</p>
    <?php endif; ?>
</section>
<?php endif; ?>
</div>
