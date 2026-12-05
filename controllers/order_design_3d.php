<?php
require_once __DIR__.'/../autoload.php';
require_once __DIR__.'/../config/custom_requests.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD']!=='GET') { http_response_code(405); exit; }
$user=authenticated_user($conn);
if (!$user) { http_response_code(401); echo json_encode(['error'=>'Sign in again to view this design.']); exit; }
try {
    $id=filter_var($_GET['request']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if (!$id) throw new DomainException();
    $actor=(int)$user['user_id'];
    if (AdminAccess::allowed($conn,$actor)) $order=(new AdminOperations($conn))->order('request',$id);
    elseif (DeliveryWorkflow::staff($conn,$actor)) $order=(new DeliveryWorkflow($conn))->access('request',$id,$actor);
    else throw new DomainException();
    $shoe=json_decode($order['shoe_snapshot'],true,512,JSON_THROW_ON_ERROR);
    if ($order['shoe_source']!=='studio'||!is_array($shoe['configuration']??null)) throw new DomainException();
    echo json_encode(['config'=>$shoe['configuration'],'name'=>$shoe['name']??'Ordered 3D design','template'=>$shoe['template_name']??'Shoe design','size'=>$shoe['eu_size']??null,'quantity'=>$shoe['quantity']??1,'presentationVersion'=>$shoe['presentation_version']??null],JSON_THROW_ON_ERROR|JSON_HEX_TAG);
} catch (DomainException $e) { http_response_code(404); echo json_encode(['error'=>'This 3D design is unavailable or is not assigned to you.']); }
catch (Throwable $e) { error_log('Order 3D view: '.get_class($e)); http_response_code(503); echo json_encode(['error'=>'The saved design could not be loaded. Please try again.']); }
