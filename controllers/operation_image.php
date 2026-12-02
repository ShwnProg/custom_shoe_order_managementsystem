<?php
require_once __DIR__.'/../autoload.php';require_once __DIR__.'/../config/auth_guard.php';
header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
$user=authenticated_user($conn);if(!$user||!AdminOperations::enabled($conn)){http_response_code(404);exit;}
$ops=new AdminOperations($conn);$id=(int)($_GET['id']??0);$revision=$_GET['revision']??null;
try{
 if($revision!==null){$p=$ops->query('SELECT request_id,preview AS proof,preview_mime AS proof_mime,configuration_snapshot FROM admin_design_revisions WHERE request_id=? AND revision=?',[$id,(int)$revision])->fetch(PDO::FETCH_ASSOC);$kind='request';$orderId=$id;
   if($p && isset($_GET['kind'])) { $snapshot=json_decode($p['configuration_snapshot'],true);$image=$snapshot['images'][is_string($_GET['kind'])?$_GET['kind']:'']??null; if(!$image)throw new DomainException();$p['proof']=base64_decode($image['base64'],true);$p['proof_mime']=$image['mime']; }
 }
 else{$p=$ops->query('SELECT * FROM admin_payments WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);$kind=$p['order_kind']??'request';$orderId=(int)($p['order_id']??0);}
 if(!$p)throw new DomainException();$order=$ops->order($kind,$orderId);
 $adminAllowed=$revision!==null?($ops->can((int)$user['user_id'],'review')||$ops->can((int)$user['user_id'],'production')||$ops->can((int)$user['user_id'],'payments')):$ops->can((int)$user['user_id'],'payments');
 if($revision!==null&&DeliveryWorkflow::staff($conn,(int)$user['user_id'])){(new DeliveryWorkflow($conn))->access($kind,$orderId,(int)$user['user_id']);$adminAllowed=true;}
 if((int)$order['user_id']!==(int)$user['user_id']&&!$adminAllowed||empty($p['proof'])||!in_array($p['proof_mime'],['image/jpeg','image/png','image/webp'],true))throw new DomainException();
 header('Content-Type: '.$p['proof_mime']);header('Content-Disposition: inline');echo $p['proof'];
}catch(Throwable $e){http_response_code(404);}
