<?php
/** Read-only presentation of existing order state; never authorizes transitions. */
final class OrderPresentation
{
    public static function progress(string $kind,array $order,array $work=[]): array
    {
        if(DeliveryWorkflow::managed($order)&&!in_array($order['status'],['under_review','changes_requested','quoted','declined'],true)){
            $closed=in_array($order['status'],['cancelled','rejected'],true);$completed=($work['fulfillment']??'')==='completed';
            $steps=$kind==='ready'?['Confirmation','Preparing','Shipped','Delivered','Completed']:['Confirmation',...(($order['shoe_source']??'')==='own'?['Receive & inspect']:[]),'Production','Quality check','Preparing shipment','Shipped','Delivered','Completed'];
            $stage=$work['fulfillment']??'unconfirmed';$label=['unconfirmed'=>'Confirmation','confirmed'=>$kind==='ready'?'Preparing':((($order['shoe_source']??'')==='own'&&(!$order['shoes_received']||!$order['shoes_inspected']))?'Receive & inspect':'Production'),'production'=>'Production','quality_check'=>'Quality check','packing'=>$kind==='ready'?'Preparing':'Preparing shipment','shipped'=>'Shipped','delivered'=>'Delivered','completed'=>'Completed'][$stage]??'Confirmation';
            $index=(int)array_search($label,$steps,true);if(DeliveryWorkflow::paused($work))$completed=false;return compact('steps','index','closed','completed');
        }
        $status=$order['status'];$ready=$kind==='ready';$source=$ready?'ready':$order['shoe_source'];
        $closed=in_array($status,['cancelled','rejected'],true)||($status==='declined'&&$source!=='studio');
        $completed=$status==='completed'||($ready&&($work['fulfillment']??'')==='completed');
        $snapshot=$ready?[]:(json_decode($order['shoe_snapshot']??'null',true)??[]);
        $method=$ready?$order['fulfillment']:($snapshot['request_details']['fulfillment']??($status==='ready_for_pickup'?'pickup':null));
        $delivery=match($method){'pickup'=>'Pickup','delivery'=>'Delivery',default=>'Fulfillment'};
        if($ready){
            $cod=($order['payment_method']??'')==='cod';
            $steps=$cod?['Order placed','Preparing',$delivery,'Collection','Completed']:['Order placed','Payment','Preparing',$delivery,'Completed'];
            $stage=$work['fulfillment']??'unconfirmed';
            $index=match(true){$completed=>4,!$cod&&$status!=='paid'=>1,in_array($stage,['shipped','pickup'],true)=>$cod&&$status==='paid'?3:($cod?2:3),in_array($stage,['confirmed','packing'],true)=>$cod?1:2,$status==='paid'||$cod=>$cod?0:2,default=>1};
        }else{
            $studio=$source==='studio';$own=$source==='own';
            $steps=$studio?['Checkout','Payment','Production','Quality check',$delivery,'Completed']:['Review','Quote','Payment',...($own?['Receive & inspect']:[]),'Production','Quality check',$delivery,'Completed'];
            $production=array_search('Production',$steps,true);
            $index=match(true){$completed=>count($steps)-1,in_array($status,['shipped','ready_for_pickup'],true)=>count($steps)-2,$status==='quality_check'=>($work['qc_state']??'pending')==='pass'?count($steps)-2:count($steps)-3,$status==='in_production'=>$production,$status==='accepted'&&!$order['payment_verified']=>$studio?1:2,$status==='accepted'&&$own&&(!$order['shoes_received']||!$order['shoes_inspected'])=>3,$status==='accepted'=>$production,$status==='quoted'&&!$studio=>1,default=>0};
        }
        return compact('steps','index','closed','completed');
    }
}
