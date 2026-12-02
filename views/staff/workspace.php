<?php
require __DIR__.'/../../autoload.php';require_once __DIR__.'/../../config/admin_requests.php';require_once __DIR__.'/../customer/components/icon.php';
header('Cache-Control: private, no-store');$currentUser=require_authenticated_user($conn);$actor=(int)$currentUser['user_id'];
if(!DeliveryWorkflow::staff($conn,$actor)){http_response_code(403);exit('Staff access required.');}
$section=is_string($_GET['view']??null)?$_GET['view']:'dashboard';if(!in_array($section,['dashboard','tasks','inventory','profile'],true)){http_response_code(404);exit;}
$title=['dashboard'=>'Dashboard','tasks'=>'My Tasks','inventory'=>'Inventory','profile'=>'Profile'][$section];$context=[];$id=0;$ops=new AdminOperations($conn);$flash=request_take_flash();
if($section==='profile'){require __DIR__.'/../customer/profile.php';exit;}
$kind=is_string($_GET['kind']??null)?$_GET['kind']:'';$orderId=(int)($_GET['order']??0);
if($orderId){$section='tasks';try{$wfOrder=(new DeliveryWorkflow($conn))->access($kind,$orderId,$actor);$wfKind=$kind;$title='Order '.($kind==='ready'?ready_order_number($orderId):request_number($orderId));}catch(DomainException){http_response_code(404);exit('Assigned order not found.');}}
ob_start();
if($flash): ?><p class="request-notice" hidden data-admin-message="<?= $flash['error']?'error':'success' ?>" role="<?= $flash['error']?'alert':'status' ?>"><?= request_escape($flash['message']) ?></p><?php endif;
if($orderId):
    $snapshot=json_decode($kind==='ready'?$wfOrder['product_snapshot']:$wfOrder['shoe_snapshot'],true)??[];
    $details=$kind==='ready'?$wfOrder:($snapshot['request_details']??[]);
?>
<p><a class="request-link" href="<?= request_escape(app_url('views/staff/workspace.php?view=tasks')) ?>">← Back to My Tasks</a></p>
<?php require __DIR__.'/../customer/components/delivery-workflow-panel.php'; ?>
<section class="request-panel"><div class="admin-section-heading"><h2><?= request_escape($snapshot['name']??'Order details') ?></h2><p><?= $kind==='ready'?'Ready-to-wear':($wfOrder['shoe_source']==='studio'?'3D custom design':'Reference customization') ?></p></div>
<dl class="request-pricing"><div><dt>Recipient</dt><dd><?= request_escape($details['contact_name']??'') ?></dd></div><div><dt>Contact</dt><dd><?= request_escape($details['contact_phone']??'') ?></dd></div><div><dt>Delivery address</dt><dd><?= nl2br(request_escape($details['delivery_address']??'')) ?></dd></div></dl>
<?php if($kind==='ready'): ?><ul><?php foreach((new ReadyPairOrders($conn))->orderItems($wfOrder) as $line):$item=json_decode($line['product_snapshot'],true); ?><li><?= request_escape(($item['name']??'Shoe').' · '.($item['color']??'').' · Size '.($item['eu_size']??'').' · Qty '.$line['quantity']) ?></li><?php endforeach; ?></ul>
<?php else: ?><p><?= nl2br(request_escape($wfOrder['notes'])) ?></p><p><?= request_escape(($snapshot['template_name']??$snapshot['color']??'').' · Size '.($snapshot['eu_size']??'').' · Qty '.($snapshot['quantity']??1)) ?></p>
<div class="request-review-images"><?php foreach((new CustomDesignRequests($conn))->imageKinds($orderId) as $image): ?><a href="<?= request_escape(request_image_url($image,$orderId)) ?>"><img width="180" height="135" src="<?= request_escape(request_image_url($image,$orderId)) ?>" alt="<?= request_escape($image.' design photo') ?>"></a><?php endforeach; ?></div>
<?php if(!empty($snapshot['components'])): ?><details><summary>Design specifications</summary><ul><?php foreach($snapshot['components'] as $part): ?><li><strong><?= request_escape($part['component']) ?></strong>: <?= request_escape(($part['color']??'').' / '.($part['finish']??'').' / '.($part['pattern']??'')) ?></li><?php endforeach; ?><?php foreach($snapshot['accessories']??[] as $accessory): ?><li><?= request_escape($accessory) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
<?php endif; ?>
<?php if($kind==='request'&&$wfOrder['shoe_source']!=='studio'):$instructions=(new CustomDesignRequests($conn))->quote($orderId);if($instructions): ?><h3>Approved instructions</h3><p><?= nl2br(request_escape($instructions['message'])) ?></p><?php if($instructions['shoe_instructions']): ?><p><?= nl2br(request_escape($instructions['shoe_instructions'])) ?></p><?php endif; ?><?php endif;endif; ?>
</section>
<?php elseif($section==='inventory'):
    require __DIR__.'/../admin/components/inventory-controller.php';
    require __DIR__.'/../admin/components/inventory-page.php';
else:
    $search=is_string($_GET['q']??null)?trim(mb_substr($_GET['q'],0,100)):'';$stage=is_string($_GET['stage']??null)?$_GET['stage']:'';
    $stages=['confirmed'=>'Confirmed','production'=>'Production','quality_check'=>'Quality check','packing'=>'Packing','shipped'=>'Shipped','delivered'=>'Delivered','completed'=>'Completed'];if($stage&&!isset($stages[$stage]))$stage='';
    $base=" FROM admin_order_work w LEFT JOIN ready_pair_orders r ON w.order_kind='ready' AND r.id=w.order_id LEFT JOIN custom_design_requests c ON w.order_kind='request' AND c.id=w.order_id WHERE w.assignee=? AND (r.workflow_version=1 OR c.workflow_version=1) AND COALESCE(r.status,c.status) NOT IN ('cancelled','rejected')";
    $args=[$actor];if($stage){$base.=' AND w.fulfillment=?';$args[]=$stage;}elseif($section==='dashboard')$base.=" AND w.fulfillment<>'completed'";
    if($search!==''){$base.=" AND LOCATE(?,CONCAT(w.order_id,' ',COALESCE(r.contact_name,JSON_UNQUOTE(JSON_EXTRACT(c.shoe_snapshot,'$.request_details.contact_name')))))>0";$args[]=$search;}
    $count=(int)$ops->query('SELECT COUNT(*)'.$base,$args)->fetchColumn();$page=max(1,min(max(1,(int)ceil($count/20)),(int)($_GET['p']??1)));
    $tasks=$ops->query("SELECT w.*,COALESCE(r.payment_method,c.payment_method) AS payment_method,COALESCE(r.status,c.status) AS order_status,COALESCE(r.status='paid',c.payment_verified,0) AS is_paid,EXISTS(SELECT 1 FROM admin_payments p WHERE p.order_kind=w.order_kind AND p.order_id=w.order_id AND p.entry_kind='payment' AND p.status='pending') AS payment_pending".$base.' ORDER BY w.due_date IS NULL,w.due_date,w.order_id DESC LIMIT 20 OFFSET '.(($page-1)*20),$args)->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="request-panel"><div class="admin-section-heading"><h2><?= $section==='dashboard'?'Your active work':'Assigned orders' ?></h2><p><?= $count ?> <?= $count===1?'order':'orders' ?> · Update each order as work progresses.</p></div>
<form method="get" class="admin-filters"><input type="hidden" name="view" value="<?= request_escape($section) ?>"><div class="admin-field"><label for="task-search">Find an order</label><input id="task-search" name="q" value="<?= request_escape($search) ?>" placeholder="Order number or recipient"></div><div class="admin-field"><label for="task-stage">Stage</label><select id="task-stage" name="stage"><option value="">All stages</option><?php foreach($stages as $value=>$label): ?><option value="<?= $value ?>" <?= $stage===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div><button class="request-primary">Apply</button></form>
<?php if(!$tasks): ?><p class="admin-setting-note">No assigned orders here. New assignments will appear in My Tasks.</p><?php else: ?><div class="ops-table-wrap"><table class="ops-table"><thead><tr><th>Order</th><th>Stage</th><th>Payment</th><th>Next step</th><th>Target date</th><th>Action</th></tr></thead><tbody><?php foreach($tasks as $task):
$taskNext=['confirmed'=>$task['order_kind']==='ready'?'Start packing':'Review production requirements','production'=>'Move to quality check','quality_check'=>'Record quality check','packing'=>'Enter shipment details','shipped'=>'Record customer delivery','completed'=>'No further action'][$task['fulfillment']]??'Review order';
if($task['fulfillment']==='delivered')$taskNext=$task['is_paid']?'Complete order':($task['payment_pending']?'Waiting for Admin verification':($task['payment_method']==='cod'?'Report COD collection':'Waiting for Card payment'));
?><tr><td><?= request_escape(($task['order_kind']==='ready'?'VP-':'VR-').str_pad((string)$task['order_id'],5,'0',STR_PAD_LEFT)) ?></td><td><?= request_escape(ucfirst(str_replace('_',' ',$task['fulfillment']))) ?></td><td><?= $task['payment_method']==='cod'?($task['is_paid']?'COD settled':'COD — check collection status'):'Card' ?></td><td><?= request_escape($taskNext) ?></td><td><?= request_escape($task['due_date']??'Not set') ?></td><td><a class="request-secondary" href="<?= request_escape(app_url('views/staff/workspace.php?kind='.$task['order_kind'].'&order='.$task['order_id'])) ?>">Open order</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php if($page>1): ?><a class="request-link" href="?<?= request_escape(http_build_query(['view'=>$section,'q'=>$search,'stage'=>$stage,'p'=>$page-1])) ?>">Previous</a><?php endif; ?> <?php if($page*20<$count): ?><a class="request-link" href="?<?= request_escape(http_build_query(['view'=>$section,'q'=>$search,'stage'=>$stage,'p'=>$page+1])) ?>">Next</a><?php endif; ?></section>
<?php endif;$content=ob_get_clean();require __DIR__.'/../layouts/admin.php';
