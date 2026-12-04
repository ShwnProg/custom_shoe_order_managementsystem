<?php
require_once __DIR__.'/../autoload.php';
require_once __DIR__.'/../config/admin_requests.php';
require_once __DIR__.'/../views/customer/components/icon.php';
header('Cache-Control: private, no-store');
if($_SERVER['REQUEST_METHOD']!=='GET'){header('Allow: GET');json_response(false,'Use GET.',[],405);}
if(!$conn instanceof PDO)json_response(false,'Updates are temporarily unavailable.',[],503);
$currentUser=authenticated_user($conn,false);
header('Cache-Control: private, no-store');
if(!$currentUser)json_response(false,'Sign in again to view updates.',[],401);
$notificationAudience=($_GET['audience']??'customer')==='admin'?'admin':'customer';
if($notificationAudience==='admin'&&!in_array($currentUser['role'],['admin','staff'],true))json_response(false,'Administrator access required.',[],403);
$notificationLimit=isset($_GET['limit'])?min(100,max(1,(int)$_GET['limit'])):10;
$notificationEmbeddedPage=($_GET['embedded']??'')==='1';
$notificationHeadingId=$notificationAudience==='admin'?($notificationEmbeddedPage?'admin-notification-center-title':'admin-notification-title'):'notification-panel-title';
try{
    ob_start();require __DIR__.'/../views/customer/components/operation-notifications.php';$html=ob_get_clean();
    json_response(true,'Updates loaded.',['html'=>$html,'unread'=>$notificationUnread,'total'=>$notificationTotal??0]);
}catch(Throwable $error){
    if(ob_get_level())ob_end_clean();error_log('Notification refresh failed: '.get_class($error));
    json_response(false,'Updates could not refresh. Please try again.',[],503);
}
