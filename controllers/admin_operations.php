<?php
require_once __DIR__.'/../autoload.php';require_once __DIR__.'/../config/admin_requests.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
$user=authenticated_user($conn);if(!$user){http_response_code(401);exit('Sign in again.');}
$actor=(int)$user['user_id'];$admin=(new CustomDesignRequests($conn))->isAdmin($actor);
$kind=$_POST['order_kind']??'';$id=(int)($_POST['order_id']??0);$action=$_POST['action']??'';
$context=admin_request_context($_POST);$url=$admin?admin_request_url($context,$id):($kind==='ready'?ready_order_url($id):request_order_url($id));
if($admin&&$action==='catalog_settings')$url=admin_request_url(['view'=>'templates']).'&template_id='.(int)($_POST['template_id']??0);
try{
 if(!csrf_is_valid(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)){http_response_code(403);exit('This form expired. Reload to continue.');}
 if($admin&&$action==='payment_entry')throw new DomainException('This payment form has changed. Reload and use the COD collection, external reconciliation or completed refund action.');
 if($action==='staff_permissions'){http_response_code($admin?410:403);exit('Staff permissions have been retired.');}
 if(!AdminOperations::enabled($conn))throw new DomainException('Apply migration 020 before using operations.');
 $ops=new AdminOperations($conn);$settings=new AdminSettings($ops);
 if($action==='mark_read'){$ops->query('UPDATE admin_notifications SET read_at=NOW() WHERE id=? AND user_id=?',[(int)($_POST['notification_id']??0),$actor]);$url=$admin?admin_request_url(['view'=>'notifications']):($user['role']==='staff'?app_url('views/staff/workspace.php'):request_order_url());}
 elseif(in_array($action,['shop_settings','catalog_settings'],true)){
  if(!$admin)throw new DomainException('Administrator access required.');
  match($action){'shop_settings'=>$settings->shop($actor,$_POST),'catalog_settings'=>$settings->templates($actor,$_POST)};
  $url=admin_request_url(['view'=>match($action){'shop_settings'=>'settings','catalog_settings'=>'templates',default=>'settings'}]);
  if($action==='catalog_settings')$url.='&template_id='.(int)($_POST['template_id']??0);
 }else{$ops->act((string)$kind,$id,$actor,$admin,(string)$action,$_POST,$ops->proof($_FILES['proof']??null));}
 request_flash('Changes saved.');
}catch(DomainException $e){$_SESSION['operation_form']=['action'=>$action,'id'=>$id,'values'=>array_diff_key($_POST,array_flip(['csrf_token','submission_key','work_version','settings_version']))];request_flash($e->getMessage(),true);}
catch(Throwable $e){error_log('Admin operation: '.$e->getMessage());request_flash('The change could not be saved. Reload and try again.',true);}
header('Location: '.$url,true,303);
