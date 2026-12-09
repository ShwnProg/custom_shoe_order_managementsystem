<?php
/**
 * View context supplied by the including page/controller.
 * @var array $wfOrder
 */

require __DIR__.'/../../autoload.php';require_once __DIR__.'/../../config/admin_requests.php';require_once __DIR__.'/../customer/components/icon.php';
header('Cache-Control: private, no-store');$currentUser=require_authenticated_user($conn);$actor=(int)$currentUser['user_id'];
if(!DeliveryWorkflow::staff($conn,$actor)){http_response_code(403);exit('Staff access required.');}
$section=is_string($_GET['view']??null)?$_GET['view']:'dashboard';if(!in_array($section,['dashboard','tasks','products','inventory','template_inventory','profile','returns','audit'],true)){http_response_code(404);exit;}
$title=['dashboard'=>'Dashboard','tasks'=>'My Tasks','products'=>'Products','inventory'=>($_GET['source']??'')==='templates'?'3D Templates Inventory':'Ready-to-wear Inventory','template_inventory'=>'3D Templates Inventory','profile'=>'Profile','returns'=>'Returns & Refunds','audit'=>'Activity Log'][$section];$context=[];$id=0;$ops=new AdminOperations($conn);$flash=request_take_flash();
if($section==='profile'){require __DIR__.'/../customer/profile.php';exit;}
$kind=is_string($_GET['kind']??null)?$_GET['kind']:'';$orderId=(int)($_GET['order']??0);
if($orderId){$section='tasks';try{$wfOrder=(new DeliveryWorkflow($conn))->access($kind,$orderId,$actor);$wfKind=$kind;$title='Order '.($kind==='ready'?ready_order_number($orderId):request_number($orderId));}catch(DomainException){http_response_code(404);exit('Assigned order not found.');}}
ob_start();
if($flash): ?><p class="request-notice" hidden data-admin-message="<?= $flash['error']?'error':'success' ?>" role="<?= $flash['error']?'alert':'status' ?>"><?= request_escape($flash['message']) ?></p><noscript><p class="request-notice"><?= request_escape($flash['message']) ?></p></noscript><?php endif;
if($orderId):
    $snapshot=json_decode($kind==='ready'?$wfOrder['product_snapshot']:$wfOrder['shoe_snapshot'],true)??[];
    $details=$kind==='ready'?$wfOrder:($snapshot['request_details']??[]);
    $staffWork=$ops->work($kind,$wfOrder);
    $flowProgress=OrderPresentation::progress($kind,$wfOrder,$staffWork);
    $staffOrderLabel=$kind==='ready'?'Ready-to-wear':($wfOrder['shoe_source']==='studio'?'3D design':'Reference customization');
    $specParts=array_values(array_filter([
        $snapshot['template_name']??$snapshot['color']??($wfOrder['shoe_source']==='own'?'Customer-owned shoes':''),
        !empty($snapshot['eu_size'])?'Size '.(int)$snapshot['eu_size']:'',
        'Qty '.(int)($snapshot['quantity']??1),
    ],static fn($v)=>$v!==''));
    $staffInstructions=$kind==='request'&&$wfOrder['shoe_source']!=='studio'?(new CustomDesignRequests($conn))->quote($orderId):null;
    $staffStage = (string) ($staffWork['fulfillment'] ?? 'confirmed');
    $staffStagePaid = $ops->totals($kind, $orderId)['received'] >= (int) ($wfOrder['due_centavos'] ?? 0) && (int) ($wfOrder['due_centavos'] ?? 0) > 0;
    $staffStagePending = (bool) $ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending' AND entry_kind='payment'", [$kind, $orderId])->fetchColumn();
    $staffBadgeTone = $flowProgress['closed'] ? 'danger' : ($flowProgress['completed'] ? 'success' : ($staffStagePending ? 'warning' : 'info'));
    $staffBadgeLabel = $flowProgress['closed'] ? 'Cancelled' : ($flowProgress['completed'] ? 'Completed' : ucfirst(str_replace('_', ' ', $staffStage)));
    $staffNextSummary = match ($staffStage) {
        'confirmed' => $kind === 'ready' ? 'Assigned to you · Start packing items for shipment.' : 'Assigned to you · Prepare production requirements.',
        'production' => 'Assigned to you · Complete production and move to quality check.',
        'quality_check' => 'Assigned to you · Complete the quality inspection checklist.',
        'packing' => 'Assigned to you · Pack order and record shipment tracking.',
        'shipped' => 'Assigned to you · Mark as delivered once customer receipt is confirmed.',
        'delivered' => $staffStagePaid ? 'Assigned to you · Ready to complete order.' : ($staffStagePending ? 'Assigned to you · Verify COD receipt.' : (($wfOrder['payment_method'] ?? 'card') === 'cod' ? 'Assigned to you · Report COD collection.' : 'Waiting for payment confirmation.')),
        'completed' => 'Delivery and payment are complete.',
        default => 'Assigned order.',
    };
    if(DeliveryWorkflow::paused($staffWork)){$staffNextSummary=DeliveryWorkflow::exceptionSummary($staffWork)['description'];$staffBadgeLabel=DeliveryWorkflow::exceptionSummary($staffWork)['label'];$staffBadgeTone='warning';}
    $tracker = [
        'eyebrow' => $staffOrderLabel,
        'summary' => $flowProgress['closed'] ? '' : $staffNextSummary,
        'badge' => ['label' => $staffBadgeLabel, 'tone' => $staffBadgeTone],
        'progress' => $flowProgress,
        'closedTitle' => 'Order closed',
        'closedCopy' => 'No further fulfillment steps are required.',
        'ariaLabel' => 'Order progress',
    ];
?>
<a class="admin-back" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks')) ?>"><?= customer_icon('arrow') ?>Back to My Tasks</a>
<?php require __DIR__.'/../customer/components/order-tracker.php'; ?>
<div class="order-workspace-grid">
    <div class="order-workspace-main">
        <section class="request-panel order-items-card">
            <div class="request-summary">
                <h2><?= request_escape($kind==='ready'?'Ordered items':($wfOrder['shoe_source']==='studio'?'3D design details':'Design details')) ?></h2>
                <span class="admin-manage-mode"><?= request_escape($staffOrderLabel) ?></span>
            </div>
            <?php if($kind==='ready'): ?>
            <ul class="staff-items-list"><?php foreach((new ReadyPairOrders($conn))->orderItems($wfOrder) as $line):$item=json_decode($line['product_snapshot'],true); ?><li><strong><?= request_escape($item['name']??'Shoe') ?></strong><span><?= request_escape(implode(' · ',array_filter([$item['color']??'',!empty($item['eu_size'])?'Size '.$item['eu_size']:'','Qty '.$line['quantity']]))) ?></span></li><?php endforeach; ?></ul>
            <?php else: ?>
            <?php $staffImages=(new CustomDesignRequests($conn))->imageKinds($orderId); $staffRefCount=CustomDesignRequests::referenceCount($staffImages); ?>
            <div class="order-design-body">
                <?php if($staffImages): ?>
                <div class="order-design-media">
                    <div class="request-review-images"><?php foreach($staffImages as $image): $staffImgLabel=CustomDesignRequests::imageLabel($image,$staffRefCount); ?><a data-image-preview aria-haspopup="dialog" href="<?= request_escape(request_image_url($image,$orderId)) ?>"><img width="180" height="135" src="<?= request_escape(request_image_url($image,$orderId)) ?>" alt="<?= request_escape($staffImgLabel) ?>"><span><?= request_escape($staffImgLabel) ?></span></a><?php endforeach; ?></div>
                </div>
                <?php endif; ?>
                <div class="order-design-info">
                    <?php if($specParts): ?><p class="order-design-title"><strong><?= request_escape($snapshot['name']??'Custom shoe') ?></strong><span><?= request_escape(implode(' · ',$specParts)) ?></span></p><?php endif; ?>
                    <?php if(trim((string)$wfOrder['notes'])!==''): ?><div class="order-design-notes"><h3>Design notes</h3><p class="request-text"><?= nl2br(request_escape($wfOrder['notes'])) ?></p></div><?php endif; ?>
                </div>
            </div>
            <?php if($wfOrder['shoe_source']==='studio'&&!empty($snapshot['configuration'])): $order3dId=$orderId; require __DIR__.'/../customer/components/order-design-3d.php'; endif; ?>
            <?php if(!empty($snapshot['components'])): ?>
            <details class="order-inline-disclosure">
                <summary><span>Design specifications (<?= count($snapshot['components']) ?> parts)</span><?= customer_icon('chevron','order-disclosure-chevron') ?></summary>
                <ul class="order-spec-grid"><?php foreach($snapshot['components'] as $part): ?><li><strong><?= request_escape($part['component']) ?></strong><span><?= request_escape(($part['color']??'').' / '.($part['finish']??'').' / '.($part['pattern']??'')) ?></span></li><?php endforeach; ?><?php foreach($snapshot['accessories']??[] as $accessory): ?><li><strong>Accessory</strong><span><?= request_escape($accessory) ?></span></li><?php endforeach; ?></ul>
            </details>
            <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php
            $staffOrderedTs = !empty($wfOrder['created_at']) ? strtotime((string) $wfOrder['created_at']) : false;
            $staffAssignedRaw = $staffWork['assigned_at'] ?? $staffWork['confirmed_at'] ?? null;
            $staffAssignedTs = !empty($staffAssignedRaw) ? strtotime((string) $staffAssignedRaw) : false;
        ?>
        <section class="request-panel order-rail-card">
            <h2>Recipient &amp; delivery</h2>
            <dl class="order-rail-meta">
                <div><dt>Recipient</dt><dd><strong><?= request_escape($details['contact_name']??'—') ?></strong><?php if(!empty($details['contact_phone'])): ?><br><?= request_escape($details['contact_phone']) ?><?php endif; ?></dd></div>
                <div><dt>Customer delivery address</dt><dd><?= !empty($details['delivery_address'])?nl2br(request_escape($details['delivery_address'])):'Not provided' ?></dd></div>
                <?php if($staffOrderedTs!==false): ?>
                <div><dt>Order placed</dt><dd><time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$staffOrderedTs)) ?>"><?= request_escape(date('M j, Y · g:i a',$staffOrderedTs)) ?></time></dd></div>
                <?php endif; ?>
                <?php if($staffAssignedTs!==false): ?>
                <div><dt>Assigned to you</dt><dd><time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$staffAssignedTs)) ?>"><?= request_escape(date('M j, Y · g:i a',$staffAssignedTs)) ?></time></dd></div>
                <?php endif; ?>
            </dl>
            <?php if($staffInstructions&&(trim((string)$staffInstructions['message'])!==''||trim((string)$staffInstructions['shoe_instructions'])!=='')): ?>
            <div class="order-rail-section">
                <h3>Approved instructions</h3>
                <?php if(trim((string)$staffInstructions['message'])!==''): ?><p class="request-text"><?= nl2br(request_escape($staffInstructions['message'])) ?></p><?php endif; ?>
                <?php if(trim((string)$staffInstructions['shoe_instructions'])!==''): ?><p class="request-text"><strong>Ship the customer’s shoes to VELTRA</strong><br><?= nl2br(request_escape($staffInstructions['shoe_instructions'])) ?></p><?php endif; ?>
            </div>
            <?php endif; ?>
        </section>
    </div>
    <aside class="order-workspace-rail" aria-label="Order actions">
        <?php require __DIR__.'/../customer/components/delivery-workflow-panel.php'; ?>
    </aside>
</div>
<?php elseif($section==='returns'):
    require __DIR__.'/../shared/refund-workspace.php';
elseif($section==='products'):
    require __DIR__.'/../admin/components/catalog-controller.php';
    require __DIR__.'/../admin/components/catalog-page.php';
elseif(in_array($section,['inventory','template_inventory'],true)):
    require __DIR__.'/../admin/components/inventory-controller.php';
    $renderInventory = require __DIR__.'/../admin/components/inventory-page.php'; $renderInventory(...$inventoryViewModel);
elseif($section==='audit'):
    $auditScopeActorId = $actor;
    require __DIR__.'/../admin/components/audit-page.php';
else:
    require_once __DIR__ . '/../admin/components/order-status-helper.php';
    $search=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,100)):'';
    $stage=is_string($_GET['stage']??null)?$_GET['stage']:'';
    $typeFilter=is_string($_GET['type']??null)?$_GET['type']:'all';
    $typeChoices=['all'=>'All types','ready'=>'Ready-to-wear','studio'=>'3D Design','reference'=>'Reference Design'];
    if(!isset($typeChoices[$typeFilter]))$typeFilter='all';
    $stages=['confirmed'=>'Confirmed','production'=>'In production','quality_check'=>'Quality check','packing'=>'Preparing shipment','shipped'=>'Shipped','delivered'=>'Delivered','awaiting_admin'=>'Awaiting Admin','completed'=>'Completed'];
    $allowedStages=array_merge(['all','active'],array_keys($stages));
    if($stage!==''&&!in_array($stage,$allowedStages,true))$stage='';
    if($stage==='all')$stage='';
    $staffIssueSql=DeliveryWorkflow::exceptionsInstalled($conn)?"COALESCE(w.exception_status,'') IN ('pending','returned')":"0";
    $staffAwaitingSql="($staffIssueSql)";
    $staffFrom=" FROM admin_order_work w LEFT JOIN ready_pair_orders r ON w.order_kind='ready' AND r.id=w.order_id LEFT JOIN custom_design_requests c ON w.order_kind='request' AND c.id=w.order_id LEFT JOIN users u ON u.user_id=COALESCE(r.user_id,c.user_id) WHERE w.assignee=? AND (r.workflow_version=1 OR c.workflow_version=1) AND COALESCE(r.status,c.status) NOT IN ('cancelled','rejected')";
    $filteredWhere=$staffFrom;
    $filteredArgs=[$actor];
    if($typeFilter==='ready'){$filteredWhere.=" AND w.order_kind='ready'";}
    elseif($typeFilter==='studio'){$filteredWhere.=" AND w.order_kind='request' AND c.shoe_source='studio'";}
    elseif($typeFilter==='reference'){$filteredWhere.=" AND w.order_kind='request' AND c.shoe_source IN ('own','catalog')";}
    if($search!==''){
        $filteredWhere.=" AND LOCATE(?,CONCAT_WS(' ',CONCAT(IF(w.order_kind='ready','VP-','VR-'),LPAD(w.order_id,GREATEST(5,CHAR_LENGTH(w.order_id)),'0')),w.order_id,CONCAT_WS(' ',u.firstname,u.lastname),COALESCE(r.contact_name,JSON_UNQUOTE(JSON_EXTRACT(c.shoe_snapshot,'$.request_details.contact_name'))),COALESCE(JSON_UNQUOTE(JSON_EXTRACT(r.product_snapshot,'$.name')),JSON_UNQUOTE(JSON_EXTRACT(c.shoe_snapshot,'$.name')),IF(c.shoe_source='own','Customer-owned shoes','Custom shoe design')),IF(w.order_kind='ready','Ready-to-wear',IF(c.shoe_source='studio','3D Design','Reference Design'))))>0";
        $filteredArgs[]=$search;
    }
    $tabCounts=$ops->query("SELECT COUNT(*) AS all_count,COALESCE(SUM(w.fulfillment<>'completed' AND NOT $staffAwaitingSql),0) AS action_count,COALESCE(SUM(w.fulfillment<>'completed' AND $staffAwaitingSql),0) AS awaiting_admin_count,COALESCE(SUM(w.fulfillment='completed'),0) AS completed_count".$filteredWhere,$filteredArgs)->fetch(PDO::FETCH_ASSOC) ?: ['all_count'=>0,'action_count'=>0,'awaiting_admin_count'=>0,'completed_count'=>0];
    $tabCounts=array_map('intval',$tabCounts);
    $base=$filteredWhere;
    $args=$filteredArgs;
    if($stage==='active'){$base.=" AND w.fulfillment<>'completed' AND NOT $staffAwaitingSql";}
    elseif($stage==='awaiting_admin'){$base.=" AND w.fulfillment<>'completed' AND $staffAwaitingSql";}
    elseif($stage==='completed'){$base.=" AND w.fulfillment='completed'";}
    elseif($stage!==''){$base.=' AND w.fulfillment=?';$args[]=$stage;}
    elseif($section==='dashboard'){$base.=" AND w.fulfillment<>'completed'";}
    $count=(int)$ops->query('SELECT COUNT(*)'.$base,$args)->fetchColumn();$pages=max(1,(int)ceil($count/20));$page=max(1,min($pages,(int)($_GET['p']??1)));
    $assignedOrderSql=DeliveryWorkflow::assignedAtInstalled($conn)
        ?'COALESCE(w.assigned_at,w.confirmed_at,COALESCE(r.created_at,c.created_at))'
        :'COALESCE(w.confirmed_at,COALESCE(r.created_at,c.created_at))';
    $tasks=$ops->query("SELECT w.*,COALESCE(r.created_at,c.created_at) AS ordered_at,COALESCE(r.payment_method,c.payment_method) AS payment_method,COALESCE(r.status,c.status) AS order_status,COALESCE(r.status='paid',c.payment_verified,0) AS is_paid,COALESCE(r.product_snapshot,c.shoe_snapshot) AS item_snapshot,c.shoe_source AS shoe_source,NULLIF(TRIM(CONCAT_WS(' ',u.firstname,u.lastname)),'') AS customer_name,COALESCE(r.contact_name,JSON_UNQUOTE(JSON_EXTRACT(c.shoe_snapshot,'$.request_details.contact_name'))) AS recipient_name,EXISTS(SELECT 1 FROM admin_payments p WHERE p.order_kind=w.order_kind AND p.order_id=w.order_id AND p.entry_kind='payment' AND p.status='pending') AS payment_pending".$base." ORDER BY $assignedOrderSql DESC,COALESCE(r.created_at,c.created_at) DESC,w.order_id DESC,w.order_kind LIMIT 20 OFFSET ".(($page-1)*20),$args)->fetchAll(PDO::FETCH_ASSOC);
    $staffMetrics=null;$staffRefunds=['rows'=>[],'total'=>0];
    if($section==='dashboard'){
        if(RefundRequests::installed($conn))$staffRefunds=(new RefundRequests($conn))->listing($actor,'','open',1);
        $staffMetrics=$ops->query("SELECT COALESCE(SUM(w.fulfillment<>'completed'),0) AS active_count,COALESCE(SUM(w.fulfillment='completed'),0) AS completed_count,COALESCE(SUM(w.fulfillment<>'completed' AND $staffAwaitingSql),0) AS awaiting_admin".$staffFrom,[$actor])->fetch(PDO::FETCH_ASSOC) ?: ['active_count'=>0,'completed_count'=>0,'awaiting_admin'=>0];
        $staffMetrics=array_map('intval',$staffMetrics);
        $staffMetrics['action_now']=max(0,$staffMetrics['active_count']-$staffMetrics['awaiting_admin']);
        $staffTotal=$staffMetrics['active_count']+$staffMetrics['completed_count'];
        $staffPct=$staffTotal>0?(int)round(($staffMetrics['completed_count']/$staffTotal)*100):0;
    }
    $staffListUrl=static function(array $overrides=[])use($section,$search,$stage,$typeFilter):string{
        $query=['view'=>$section];
        $nextStage=array_key_exists('stage',$overrides)?$overrides['stage']:$stage;
        $nextType=array_key_exists('type',$overrides)?$overrides['type']:$typeFilter;
        $nextQ=array_key_exists('q',$overrides)?$overrides['q']:$search;
        $nextP=$overrides['p']??1;
        if($nextStage!==''&&$nextStage!=='all')$query['stage']=$nextStage;
        if($nextType!==''&&$nextType!=='all')$query['type']=$nextType;
        if($nextQ!=='')$query['q']=$nextQ;
        if((int)$nextP>1)$query['p']=(int)$nextP;
        return app_url('views/staff/workspace.php?'.http_build_query($query));
    };
    $staffResetUrl=app_url('views/staff/workspace.php?view='.$section);
    $hasActiveFilters=$search!==''||$stage!==''||$typeFilter!=='all';
    $staffQuickTabs=[
        ['key'=>'all','label'=>'All','count'=>$tabCounts['all_count'],'attention'=>false],
        ['key'=>'active','label'=>'Needs your action','count'=>$tabCounts['action_count'],'attention'=>true],
        ['key'=>'awaiting_admin','label'=>'Awaiting Admin','count'=>$tabCounts['awaiting_admin_count'],'attention'=>false],
        ['key'=>'completed','label'=>'Completed','count'=>$tabCounts['completed_count'],'attention'=>false],
    ];
    $currentTabKey=$stage===''?'all':$stage;
?>
<div class="ui-stack">
<?php if($staffMetrics!==null): ?>
<nav class="ui-kpi-grid staff-dashboard-metrics" aria-label="Task summary">
    <a class="ui-kpi ui-kpi--priority" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks&stage=active')) ?>"<?= $staffMetrics['action_now']>0?' data-active="true"':'' ?>>
        <span class="ui-kpi-head"><span class="ui-kpi-label">Order updates</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $staffMetrics['action_now'] ?></strong>
        <span class="ui-kpi-sub"><?= $staffMetrics['action_now']>0?'Assigned orders ready for progress':'No pending task steps' ?></span>
    </a>
    <a class="ui-kpi ui-kpi--priority" href="<?= request_escape(app_url('views/staff/workspace.php?view=returns&filter=open')) ?>"<?= $staffRefunds['total']>0?' data-active="true"':'' ?>>
        <span class="ui-kpi-head"><span class="ui-kpi-label">Open refunds</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= (int)$staffRefunds['total'] ?></strong>
        <span class="ui-kpi-sub"><?= $staffRefunds['total']>0?'Assigned cancellation and return requests':'No open refund requests' ?></span>
    </a>
    <a class="ui-kpi" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks&stage=awaiting_admin')) ?>">
        <span class="ui-kpi-head"><span class="ui-kpi-label">Awaiting Admin</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $staffMetrics['awaiting_admin'] ?></strong>
        <span class="ui-kpi-sub"><?= $staffMetrics['awaiting_admin']>0?'Orders needing an Admin decision':'None waiting' ?></span>
    </a>
    <a class="ui-kpi" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks&stage=completed')) ?>">
        <span class="ui-kpi-head"><span class="ui-kpi-label">Completed tasks</span><?= customer_icon('chevron') ?></span>
        <strong class="ui-kpi-value"><?= $staffMetrics['completed_count'] ?></strong>
        <span class="ui-kpi-sub"><?= $staffMetrics['active_count'] ?> active · <?= $staffTotal ?> assigned</span>
    </a>
</nav>
<?php if($staffRefunds['total']>0): ?>
<section class="ui-card staff-refund-panel" aria-labelledby="staff-refunds-title">
    <header class="ui-card-header"><div class="ui-card-title-group"><h2 id="staff-refunds-title">Returns &amp; refunds</h2><span class="ui-count"><?= (int)$staffRefunds['total'] ?> open</span></div><a class="ui-link" href="<?= request_escape(app_url('views/staff/workspace.php?view=returns&filter=open')) ?>">View all requests</a></header>
    <ul class="staff-refund-list">
    <?php foreach(array_slice($staffRefunds['rows'],0,5) as $staffRefund):
        $refundNext=match($staffRefund['status']){'under_review'=>'Review request','awaiting_return'=>'View return details','inspecting'=>trim($staffRefund['inspection'])===''?'Inspect return':'Decide refund','approved'=>'Process refund','processing'=>'Check refund status','failed'=>'Resolve refund',default=>'View request'};
        $refundTone=match($staffRefund['status']){'under_review','approved','inspecting'=>'warning','failed'=>'danger',default=>'neutral'};
        $refundReference='RF-'.str_pad((string)$staffRefund['id'],5,'0',STR_PAD_LEFT);
        $refundOrderReference=($staffRefund['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$staffRefund['order_id'],5,'0',STR_PAD_LEFT);
    ?>
        <li><a class="staff-refund-row" href="<?= request_escape(app_url('views/staff/workspace.php?view=returns&refund='.$staffRefund['id'])) ?>">
            <span class="staff-refund-identity"><strong><?= request_escape($refundReference.' · '.$refundOrderReference) ?></strong><small><?= request_escape($staffRefund['firstname'].' '.$staffRefund['lastname']) ?> · <?= request_escape(date('M j',strtotime($staffRefund['created_at']))) ?></small></span>
            <span class="ui-badge ui-badge--<?= $refundTone ?>"><?= request_escape(RefundRequests::statusLabel($staffRefund)) ?></span>
            <span class="staff-refund-next"><?= request_escape($refundNext) ?> <?= customer_icon('chevron') ?></span>
        </a></li>
    <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?php endif; ?>
<section class="ui-table-card order-directory staff-order-directory" aria-label="<?= $section==='dashboard'?'Your active work':'Assigned orders' ?>">
    <div class="ui-table-card-head">
        <?php if($section==='tasks'): ?>
        <nav class="ui-stage-tabs" aria-label="Filter assigned tasks by status">
            <?php foreach($staffQuickTabs as $tab): $isCurrent=$currentTabKey===$tab['key']; $hasAttention=!empty($tab['attention'])&&$tab['count']>0; ?>
            <a class="ui-stage-tab" href="<?= request_escape($staffListUrl(['stage'=>$tab['key'],'p'=>1])) ?>"<?= $isCurrent?' aria-current="page"':'' ?><?= $hasAttention?' data-attention="true"':'' ?>>
                <span><?= request_escape($tab['label']) ?></span>
                <span class="ui-stage-count"><?= (int)$tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
        <?php else: ?>
        <div class="staff-directory-bar">
            <div class="ui-card-title-group">
                <h2>Your active work</h2>
                <span class="ui-count"><?= $count ?> <?= $count===1?'order':'orders' ?></span>
            </div>
            <a class="ui-link" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks')) ?>">View all tasks</a>
        </div>
        <?php endif; ?>
        <div class="ui-table-card-tools">
            <form class="ui-auto-search" method="get" data-auto-search role="search" aria-label="Search assigned orders">
                <input type="hidden" name="view" value="<?= request_escape($section) ?>">
                <label class="sr-only" for="task-search">Search assigned orders</label>
                <div class="admin-search">
                    <?= customer_icon('search') ?>
                    <input id="task-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Search order #, product, or customer..." maxlength="100" autocomplete="off">
                    <button type="button" class="ui-search-clear" data-search-clear aria-label="Clear search" <?= $search===''?'hidden':'' ?>><?= customer_icon('x') ?></button>
                </div>
                <label class="sr-only" for="task-stage">Stage</label>
                <select id="task-stage" name="stage" class="order-type-select" aria-label="Filter by stage" onchange="this.form.submit()">
                    <option value="">All stages</option>
                    <option value="active" <?= $stage==='active'?'selected':'' ?>>Needs your action</option>
                    <?php foreach($stages as $value=>$label): ?>
                        <option value="<?= request_escape($value) ?>" <?= $stage===$value?'selected':'' ?>><?= request_escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="sr-only" for="task-type">Order type</label>
                <select id="task-type" name="type" class="order-type-select" aria-label="Filter by order type" onchange="this.form.submit()">
                    <?php foreach($typeChoices as $tKey=>$tLabel): ?>
                        <option value="<?= request_escape($tKey) ?>" <?= $typeFilter===$tKey?'selected':'' ?>><?= request_escape($tLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="ui-btn--secondary" type="submit">Search</button></noscript>
            </form>
            <div class="order-tools-right">
                <?php if($hasActiveFilters): ?><a class="ui-btn--ghost" href="<?= request_escape($staffResetUrl) ?>">Reset</a><?php endif; ?>
                <span class="order-tools-summary"><?= number_format($count) ?> <?= $count===1?'order':'orders' ?></span>
            </div>
        </div>
    </div>

    <?php if(!$tasks): ?>
    <div class="ui-table-card-empty" role="status">
        <h2><?= $hasActiveFilters?'No matching orders':'No assigned orders yet' ?></h2>
        <p><?= $hasActiveFilters?'Try another search term or clear your active filter.':'Orders assigned to you will appear here with the latest assignments first.' ?></p>
        <?php if($hasActiveFilters): ?><a class="ui-btn--secondary" href="<?= request_escape($staffResetUrl) ?>">Clear filters</a><?php endif; ?>
    </div>
    <?php else: ?>
    <div class="admin-queue">
        <div class="ui-table-wrap ops-table-wrap order-table-wrap">
            <table class="ui-table ops-table order-table staff-order-table" role="table">
                <caption class="sr-only"><?= $section==='dashboard'?'Your active work':'Assigned orders' ?></caption>
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">Order</th>
                        <th scope="col" role="columnheader">Product</th>
                        <th scope="col" role="columnheader">Customer</th>
                        <th scope="col" role="columnheader">Placed</th>
                        <th scope="col" role="columnheader">Assigned</th>
                        <th scope="col" role="columnheader">Stage</th>
                        <th scope="col" role="columnheader">Next step</th>
                        <th scope="col" role="columnheader"><span class="sr-only">Details</span></th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                <?php foreach($tasks as $task):
                    $taskNumber=($task['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$task['order_id'],5,'0',STR_PAD_LEFT);
                    $taskUrl=app_url('views/staff/workspace.php?kind='.$task['order_kind'].'&order='.$task['order_id']);
                    $taskSnapshot=json_decode((string)($task['item_snapshot']??'null'),true) ?: [];
                    $taskItemName=$taskSnapshot['name'] ?? (($task['shoe_source']??'')==='own'?'Customer-owned shoes':'Custom shoe design');
                    $taskTypeShort=$task['order_kind']==='ready'?'Ready-to-wear':(($task['shoe_source']??'')==='studio'?'3D design':(($task['shoe_source']??'')==='own'?'Own shoes':'Reference'));
                    $taskCustomer=$task['customer_name'] ?: ($task['recipient_name'] ?: 'Customer');
                    $taskNext=['confirmed'=>$task['order_kind']==='ready'?'Start packing':'Review production requirements','production'=>'Move to quality check','quality_check'=>'Record quality check','packing'=>'Enter shipment details','shipped'=>'Record customer delivery','completed'=>'No further action'][$task['fulfillment']]??'Review order';
                    if($task['fulfillment']==='delivered')$taskNext=$task['is_paid']?'Complete order':($task['payment_pending']?'Verify COD receipt':($task['payment_method']==='cod'?'Report COD collection':'Waiting for Card payment'));
                    if(DeliveryWorkflow::paused($task))$taskNext=($task['exception_status']??'')==='returning'?'Record physical return receipt':'Waiting for Admin review';
                    $payLabel=$task['payment_method']==='cod'
                        ?($task['is_paid']?'COD · Settled':($task['payment_pending']?'COD · Verify receipt':'COD · Uncollected'))
                        :($task['is_paid']?'Card · Paid':'Card · Unpaid');
                    $taskMetaParts=[$payLabel];
                    if(!empty($task['due_date']))$taskMetaParts[]='Due '.date('M j',strtotime((string)$task['due_date']));
                    $taskPaused=DeliveryWorkflow::paused($task);
                    $taskCompleted=$task['fulfillment']==='completed';
                    $taskNeedsStaff=!$taskCompleted&&(!$taskPaused||($task['exception_status']??'')==='returning');
                    $rowClass=$taskNeedsStaff?'ui-row--attention':($taskCompleted?'ui-row--muted':'');
                    $taskBadge=$taskPaused
                        ?['label'=>DeliveryWorkflow::exceptionSummary($task)['label'],'tone'=>'warning']
                        :($taskCompleted
                            ?['label'=>'Completed','tone'=>'success']
                            :($task['fulfillment']==='delivered'&&$task['payment_pending']
                                ?['label'=>'Verify payment','tone'=>'warning']
                                :['label'=>$stages[$task['fulfillment']]??ucfirst(str_replace('_',' ',$task['fulfillment'])),'tone'=>'info']));
                    $orderedTs=!empty($task['ordered_at'])?strtotime((string)$task['ordered_at']):false;
                    $assignedRaw=$task['assigned_at']??$task['confirmed_at']??null;
                    $assignedTs=!empty($assignedRaw)?strtotime((string)$assignedRaw):false;
                ?>
                    <tr role="row" class="<?= $rowClass ?>" data-order-number="<?= request_escape($taskNumber) ?>" data-row-href="<?= request_escape($taskUrl) ?>">
                        <th scope="row" role="rowheader" class="order-table-id"><?= request_escape($taskNumber) ?></th>
                        <td role="cell" class="order-table-product"><strong><?= request_escape($taskItemName) ?></strong><small><?= request_escape($taskTypeShort) ?></small></td>
                        <td role="cell" class="order-table-customer"><span class="order-table-label" aria-hidden="true">Customer</span><?= request_escape($taskCustomer) ?></td>
                        <td role="cell" data-col="placed" class="ui-col-date order-table-date"><span class="order-table-label" aria-hidden="true">Placed</span><?php if($orderedTs!==false): ?><time datetime="<?= request_escape(date('Y-m-d',$orderedTs)) ?>" title="<?= request_escape(date('M j, Y · g:i a',$orderedTs)) ?>"><?= request_escape(date('M j, Y',$orderedTs)) ?></time><?php else: ?>—<?php endif; ?></td>
                        <td role="cell" data-col="assigned" class="ui-col-date order-table-date order-table-assigned"><span class="order-table-label" aria-hidden="true">Assigned</span><?php if($assignedTs!==false): ?><time datetime="<?= request_escape(date('Y-m-d\TH:i:s',$assignedTs)) ?>" title="<?= request_escape(date('M j, Y · g:i a',$assignedTs)) ?>"><?= request_escape(date('M j, Y',$assignedTs)) ?></time><small><?= request_escape(date('g:i a',$assignedTs)) ?></small><?php else: ?>—<?php endif; ?></td>
                        <td role="cell" class="order-table-status"><?php admin_render_status_badge($taskBadge); ?></td>
                        <td role="cell" class="order-table-next"><span class="order-table-label" aria-hidden="true">Next step</span><strong><?= request_escape($taskNext) ?></strong><small><?= request_escape(implode(' · ',$taskMetaParts)) ?></small></td>
                        <td role="cell" class="ui-num order-table-action"><a class="order-table-open" href="<?= request_escape($taskUrl) ?>" aria-label="View order <?= request_escape($taskNumber) ?>">View order <?= customer_icon('chevron') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if($pages>1): ?>
    <div class="ui-table-card-footer">
        <span>Showing page <?= $page ?> of <?= $pages ?> · <?= $count ?> total</span>
        <nav class="admin-pagination" aria-label="Task pages">
            <?php if($page>1): ?><a class="ui-btn--secondary" href="<?= request_escape($staffListUrl(['p'=>$page-1])) ?>">Previous</a><?php endif; ?>
            <?php if($page<$pages): ?><a class="ui-btn--secondary" href="<?= request_escape($staffListUrl(['p'=>$page+1])) ?>">Next</a><?php endif; ?>
        </nav>
    </div>
    <?php endif; ?>
</section>
</div>
<?php endif;$content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
