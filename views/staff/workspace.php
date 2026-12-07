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
        <section class="request-panel order-rail-card">
            <h2>Recipient &amp; delivery</h2>
            <dl class="order-rail-meta">
                <div><dt>Recipient</dt><dd><strong><?= request_escape($details['contact_name']??'—') ?></strong><?php if(!empty($details['contact_phone'])): ?><br><?= request_escape($details['contact_phone']) ?><?php endif; ?></dd></div>
                <div><dt>Customer delivery address</dt><dd><?= !empty($details['delivery_address'])?nl2br(request_escape($details['delivery_address'])):'Not provided' ?></dd></div>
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
    $search=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,100)):'';$stage=is_string($_GET['stage']??null)?$_GET['stage']:'';
    $stages=['confirmed'=>'Confirmed','production'=>'Production','quality_check'=>'Quality check','packing'=>'Packing','shipped'=>'Shipped','delivered'=>'Delivered','completed'=>'Completed','awaiting_admin'=>'Awaiting Admin'];if($stage&&!isset($stages[$stage]))$stage='';
    $base=" FROM admin_order_work w LEFT JOIN ready_pair_orders r ON w.order_kind='ready' AND r.id=w.order_id LEFT JOIN custom_design_requests c ON w.order_kind='request' AND c.id=w.order_id WHERE w.assignee=? AND (r.workflow_version=1 OR c.workflow_version=1) AND COALESCE(r.status,c.status) NOT IN ('cancelled','rejected')";
    $staffIssueSql=DeliveryWorkflow::exceptionsInstalled($conn)?"w.exception_status IN ('pending','returned')":"0";
    $staffAwaitingSql="($staffIssueSql)";
    $args=[$actor];if($stage==='awaiting_admin'){$base.=' AND '.$staffAwaitingSql;}elseif($stage){$base.=' AND w.fulfillment=?';$args[]=$stage;}elseif($section==='dashboard')$base.=" AND w.fulfillment<>'completed'";
    if($search!==''){$base.=" AND LOCATE(?,CONCAT(w.order_id,' ',COALESCE(r.contact_name,JSON_UNQUOTE(JSON_EXTRACT(c.shoe_snapshot,'$.request_details.contact_name')))))>0";$args[]=$search;}
    $count=(int)$ops->query('SELECT COUNT(*)'.$base,$args)->fetchColumn();$pages=max(1,(int)ceil($count/20));$page=max(1,min($pages,(int)($_GET['p']??1)));
    $tasks=$ops->query("SELECT w.*,COALESCE(r.payment_method,c.payment_method) AS payment_method,COALESCE(r.status,c.status) AS order_status,COALESCE(r.status='paid',c.payment_verified,0) AS is_paid,EXISTS(SELECT 1 FROM admin_payments p WHERE p.order_kind=w.order_kind AND p.order_id=w.order_id AND p.entry_kind='payment' AND p.status='pending') AS payment_pending".$base.' ORDER BY w.due_date IS NULL,w.due_date,w.order_id DESC LIMIT 20 OFFSET '.(($page-1)*20),$args)->fetchAll(PDO::FETCH_ASSOC);
    $stageTones=['confirmed'=>'in_production','production'=>'in_production','quality_check'=>'in_production','packing'=>'in_production','shipped'=>'in_production','delivered'=>'quoted','completed'=>'completed'];
    $staffMetrics=null;$staffRefunds=['rows'=>[],'total'=>0];
    if($section==='dashboard'){
        if(RefundRequests::installed($conn))$staffRefunds=(new RefundRequests($conn))->listing($actor,'','open',1);
        $staffMetrics=$ops->query("SELECT COALESCE(SUM(w.fulfillment<>'completed'),0) AS active_count,COALESCE(SUM(w.fulfillment='completed'),0) AS completed_count,COALESCE(SUM(w.fulfillment<>'completed' AND $staffAwaitingSql),0) AS awaiting_admin FROM admin_order_work w LEFT JOIN ready_pair_orders r ON w.order_kind='ready' AND r.id=w.order_id LEFT JOIN custom_design_requests c ON w.order_kind='request' AND c.id=w.order_id WHERE w.assignee=? AND (r.workflow_version=1 OR c.workflow_version=1) AND COALESCE(r.status,c.status) NOT IN ('cancelled','rejected')",[$actor])->fetch(PDO::FETCH_ASSOC) ?: ['active_count'=>0,'completed_count'=>0,'awaiting_admin'=>0];
        $staffMetrics=array_map('intval',$staffMetrics);
        $staffMetrics['action_now']=max(0,$staffMetrics['active_count']-$staffMetrics['awaiting_admin']);
        $staffTotal=$staffMetrics['active_count']+$staffMetrics['completed_count'];
        $staffPct=$staffTotal>0?(int)round(($staffMetrics['completed_count']/$staffTotal)*100):0;
    }
?>
<div class="ui-stack">
<?php if($staffMetrics!==null): ?>
<nav class="ui-kpi-grid staff-dashboard-metrics" aria-label="Task summary">
    <a class="ui-kpi ui-kpi--priority" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks')) ?>"<?= $staffMetrics['action_now']>0?' data-active="true"':'' ?>>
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
<section class="ui-card staff-tasks-panel">
    <header class="ui-card-header">
        <div class="ui-card-title-group">
            <h2><?= $section==='dashboard'?'Your active work':'Assigned orders' ?></h2>
            <span class="ui-count"><?= $count ?> <?= $count===1?'order':'orders' ?></span>
        </div>
        <?php if($section==='dashboard'): ?>
        <a class="ui-link" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks')) ?>">View all tasks</a>
        <?php endif; ?>
    </header>
    <form method="get" class="ui-filter-bar">
        <input type="hidden" name="view" value="<?= request_escape($section) ?>">
        <div class="admin-field"><label for="task-search">Find an order</label><div class="admin-search"><?= customer_icon('search') ?><input id="task-search" type="search" name="q" value="<?= request_escape($search) ?>" placeholder="Order # or recipient"></div></div>
        <div class="admin-field"><label for="task-stage">Stage</label><select id="task-stage" name="stage"><option value="">All stages</option><?php foreach($stages as $value=>$label): ?><option value="<?= $value ?>" <?= $stage===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
        <div class="admin-filter-actions"><button class="ui-btn--primary" type="submit">Apply</button><?php if($search!==''||$stage!==''): ?><a class="ui-link" href="<?= request_escape(app_url('views/staff/workspace.php?view='.$section)) ?>">Clear filters</a><?php endif; ?></div>
    </form>
    <?php if(!$tasks): ?>
    <p class="ui-empty"><?= $search!==''||$stage!==''?'No orders match these filters.':'No assigned orders waiting.' ?></p>
    <?php else: ?>
    <div class="ui-table-wrap ops-table-wrap"><table class="ui-table ops-table">
        <thead><tr><th scope="col">Order</th><th scope="col">Stage</th><th scope="col">Payment</th><th scope="col">Next step</th><th scope="col" class="ui-num">Target date</th><th scope="col" class="ui-num"><span class="sr-only">Action</span></th></tr></thead>
        <tbody><?php foreach($tasks as $task):
            $taskNumber=($task['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$task['order_id'],5,'0',STR_PAD_LEFT);
            $taskUrl=app_url('views/staff/workspace.php?kind='.$task['order_kind'].'&order='.$task['order_id']);
            $taskNext=['confirmed'=>$task['order_kind']==='ready'?'Start packing':'Review production requirements','production'=>'Move to quality check','quality_check'=>'Record quality check','packing'=>'Enter shipment details','shipped'=>'Record customer delivery','completed'=>'No further action'][$task['fulfillment']]??'Review order';
            if($task['fulfillment']==='delivered')$taskNext=$task['is_paid']?'Complete order':($task['payment_pending']?'Verify COD receipt':($task['payment_method']==='cod'?'Report COD collection':'Waiting for Card payment'));
            if(DeliveryWorkflow::paused($task))$taskNext=($task['exception_status']??'')==='returning'?'Record physical return receipt':'Waiting for Admin review';
            $payLabel=$task['payment_method']==='cod'
                ?($task['is_paid']?'COD · Settled':($task['payment_pending']?'COD · Awaiting verification':'COD · Uncollected'))
                :($task['is_paid']?'Card · Paid':'Card · Unpaid');
            $stageTone=DeliveryWorkflow::paused($task)?'quoted':($stageTones[$task['fulfillment']]??'under_review');
            $taskStageLabel=DeliveryWorkflow::paused($task)?DeliveryWorkflow::exceptionSummary($task)['label']:ucfirst(str_replace('_',' ',$task['fulfillment']));
        ?>
        <tr data-row-href="<?= request_escape($taskUrl) ?>">
            <td data-col="order"><a class="ui-ref-link admin-order-reference" href="<?= request_escape($taskUrl) ?>"><?= request_escape($taskNumber) ?></a><small><?= $task['order_kind']==='ready'?'Ready-to-wear':'Custom order' ?></small></td>
            <td data-col="stage"><span class="request-status" data-status="<?= request_escape($stageTone) ?>"><?= request_escape($taskStageLabel) ?></span></td>
            <td data-col="payment"><?= request_escape($payLabel) ?></td>
            <td data-col="next"><?= request_escape($taskNext) ?></td>
            <td data-col="due" class="ui-num"><?= request_escape($task['due_date']?date('M j, Y',strtotime($task['due_date'])):'Not set') ?></td>
            <td data-col="action" class="ui-num"><a class="ui-btn--secondary" href="<?= request_escape($taskUrl) ?>">Open order</a></td>
        </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <?php if($pages>1): ?><nav class="admin-pagination" aria-label="Task pages"><?php if($page>1): ?><a class="ui-btn--secondary" href="?<?= request_escape(http_build_query(['view'=>$section,'q'=>$search,'stage'=>$stage,'p'=>$page-1])) ?>">Previous</a><?php endif; ?><span>Page <?= $page ?> of <?= $pages ?></span><?php if($page<$pages): ?><a class="ui-btn--secondary" href="?<?= request_escape(http_build_query(['view'=>$section,'q'=>$search,'stage'=>$stage,'p'=>$page+1])) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
</section>
</div>
<?php endif;$content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
