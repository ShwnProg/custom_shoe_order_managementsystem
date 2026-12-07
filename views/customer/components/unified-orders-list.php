<?php
/**
 * View context supplied by the including page/controller.
 * @var PDO $conn
 * @var bool $adminList
 * @var array $orderCards
 * @var array $orderPage
 */

$stageFilter=is_string($_GET['stage']??null)?$_GET['stage']:'all';
$typeFilter=is_string($_GET['type']??null)?$_GET['type']:'all';
$search=is_string($_GET['q']??null)?mb_substr(trim($_GET['q']),0,100):'';
$stageChoices=['all'=>'All','action'=>($adminList?'Waiting for customer':'Needs your action'),'progress'=>'In progress','completed'=>'Completed','closed'=>'Closed'];
if($adminList)$stageChoices=['all'=>'All','admin'=>'Needs your action','staff'=>'Staff working','review'=>'Reference review']+$stageChoices;
$typeChoices=['all'=>'All types','studio'=>'3D Design','reference'=>'Reference Design','ready'=>'Ready-to-wear'];
if(!isset($stageChoices[$stageFilter]))$stageFilter='all';if(!isset($typeChoices[$typeFilter]))$typeFilter='all';
$paged=isset($orderPage);
if(!$paged){
$contextRows=array_values(array_filter($orderCards,static function($row)use($typeFilter,$search){
    $type=$row['source']==='studio'?'studio':($row['kind']==='ready'?'ready':'reference');
    $name=$row['shoe']['name']??($row['source']==='own'?'Your shoe customization':'Custom shoe design');
    $searchText=$row['number'].' '.$row['customer_name'].' '.$name.' '.($row['type']??'').(empty($row['shoe']['name'])?' Customer-owned shoes':'');
    return ($typeFilter==='all'||$type===$typeFilter)&&($search===''||mb_stripos($searchText,$search)!==false);
}));
$filtered=array_values(array_filter($contextRows,static function($row)use($stageFilter,$adminList){
    $stage=$row['stage'];
    return $stageFilter==='all'||($stageFilter==='action'?$stage['action']:($stageFilter==='review'?$row['status']==='under_review'&&$row['source']!=='studio':$stage['group']===$stageFilter&&($adminList||$stageFilter!=='progress'||!$stage['action'])));
}));
$pageSize=$adminList?20:10;
$listPage=max(1,(int)(filter_var($_GET['p']??1,FILTER_VALIDATE_INT)?:1));$pages=max(1,(int)ceil(count($filtered)/$pageSize));$listPage=min($listPage,$pages);
}else{$contextRows=$filtered=$orderPage['rows'];$pageSize=$orderPage['size'];$listPage=$orderPage['page'];$pages=$orderPage['pages'];}
$orderTotal=$paged?$orderPage['total']:count($filtered);
$base=$adminList?admin_request_url(['view'=>'orders']):request_order_url();
$listUrl=static fn(array $changes=[]):string=>$base.(str_contains($base,'?')?'&':'?').http_build_query(array_merge(['stage'=>$stageFilter,'type'=>$typeFilter,'q'=>$search],$changes));
if(!$adminList){
    $renderCustomerOrders=require __DIR__.'/customer-orders-list.php';
    $renderCustomerOrders(
        conn:$conn, contextRows:$contextRows, orderCards:$orderCards, filtered:$filtered,
        orderPage:$orderPage??[], paged:$paged, search:$search, typeFilter:$typeFilter,
        stageFilter:$stageFilter, typeChoices:$typeChoices, listUrl:$listUrl, base:$base,
        listPage:$listPage, pageSize:$pageSize, orderTotal:$orderTotal, pages:$pages
    );
    return;
}
require __DIR__.'/../../admin/components/orders-overview.php';
