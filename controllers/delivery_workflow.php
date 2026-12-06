<?php
require __DIR__.'/../autoload.php';require_once __DIR__.'/../config/admin_requests.php';
header('Cache-Control: no-store');
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
$user=authenticated_user($conn);if(!$user){http_response_code(401);exit('Sign in again.');}
$actor=(int)$user['user_id'];$admin=AdminAccess::allowed($conn,$actor);$staff=DeliveryWorkflow::staff($conn,$actor);
if(!$admin&&!$staff){http_response_code(403);exit('Staff or Admin access required.');}
if(!csrf_is_valid(is_string($_POST['csrf_token']??null)?$_POST['csrf_token']:null)){http_response_code(403);exit('This form expired. Reload.');}
$kind=is_string($_POST['order_kind']??null)?$_POST['order_kind']:'';$id=(int)($_POST['order_id']??0);$action=is_string($_POST['action']??null)?$_POST['action']:'';
$url=$admin?admin_request_url($kind==='ready'?['view'=>'ready']:[],$id):app_url('views/staff/workspace.php?kind='.rawurlencode($kind).'&order='.$id);
$codRetryKey=$actor.':'.$kind.':'.$id;
$rememberCollection=static function(string $message)use($action,$kind,$id,$codRetryKey):void{
    if($action==='deliver'&&in_array($kind,['ready','request'],true)&&$id>0){
        $_SESSION['delivery_confirmation_retry']=[$codRetryKey=>['delivered_at'=>is_string($_POST['delivered_at']??null)?mb_substr($_POST['delivered_at'],0,19):'','reason'=>is_string($_POST['reason']??null)?mb_substr($_POST['reason'],0,500):'','error'=>$message]];
    }
    if(in_array($action,['inspection_issue','delivery_issue','exception_continue','exception_retry','exception_return','return_received'],true)&&in_array($kind,['ready','request'],true)&&$id>0){
        $_SESSION['workflow_issue_retry']=[$codRetryKey=>['action'=>$action,'reason'=>is_string($_POST['reason']??null)?mb_substr($_POST['reason'],0,1500):'','error'=>$message]];
    }
    if($action!=='cod_report'||!in_array($kind,['ready','request'],true)||$id<1)return;
    $values=[];
    foreach(['amount'=>20,'payment_date'=>10,'reference'=>120,'reason'=>1500] as $field=>$limit){
        $values[$field]=is_string($_POST[$field]??null)?mb_substr($_POST[$field],0,$limit):'';
    }
    // Keep only the latest failed collection, scoped to the signed-in account and order.
    $_SESSION['cod_collection_retry']=[$codRetryKey=>['values'=>$values,'error'=>$message]];
};
try{
    if($action==='staff_account'||$action==='staff_create'){
        if(!$admin){http_response_code(403);exit('Admin access required.');}
        $url=admin_request_url(['view'=>'accounts']);
        if($action==='staff_create'){(new StaffAccounts($conn))->create($actor,$_POST);}
        else (new StaffAccounts($conn))->change($actor,$_POST);
    }elseif($action==='stock_move'){
        $url=$admin?admin_request_url(['view'=>'inventory']):app_url('views/staff/workspace.php?view=inventory');(new Inventory($conn))->move($actor,$_POST);
    }elseif(in_array($action,['cod_verify','cod_reject'],true)){
        (new AdminOperations($conn))->reviewAssignedCod($kind,$id,$actor,$_POST,$action==='cod_verify');
    }else (new DeliveryWorkflow($conn))->act($kind,$id,$actor,$action,$_POST);
    if($action==='cod_report')unset($_SESSION['cod_collection_retry'][$codRetryKey]);
    if($action==='deliver')unset($_SESSION['delivery_confirmation_retry'][$codRetryKey]);
    unset($_SESSION['workflow_issue_retry'][$codRetryKey]);
    request_flash(match($action){'cod_report'=>'COD collection saved. Verify receipt once the money has been received.','cod_verify'=>'COD verified. You can now complete the order once the full balance is settled.','cod_reject'=>'COD entry rejected. Record the corrected collection.','deliver'=>'Delivery confirmed. Date and shipment reference saved.',default=>'Changes saved.'});
}catch(DomainException $e){$rememberCollection($e->getMessage());request_flash($e->getMessage(),true);}
catch(Throwable $e){error_log('Delivery workflow: '.$e->getMessage());$message=$action==='cod_report'?'COD collection could not be saved. Your entries have been kept. Try again; if it still fails, contact Admin.':'Changes could not be saved. Reload and try again.';$rememberCollection($message);request_flash($message,true);}
header('Location: '.$url,true,303);exit;
