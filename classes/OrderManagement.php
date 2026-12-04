<?php
/** Shared category and stage rules for the admin Manage screen. */
final class OrderManagement
{
    public static function rules(string $kind, array $order, array $work, int $received=0): array
    {
        $ready=$kind==='ready'; $source=$ready?'ready':($order['shoe_source']??'');
        if (!in_array($source,['ready','studio','own','catalog'],true)) throw new DomainException('Unsupported order category.');
        $status=$order['status'];$stage=$work['fulfillment']??'unconfirmed';
        $closed=in_array($status,['cancelled','rejected','completed'],true)||($ready&&$stage==='completed');
        $own=$source==='own';$studio=$source==='studio';
        $shoe=$ready?[]:(json_decode($order['shoe_snapshot']??'null',true)??[]);
        $method=$ready?($order['fulfillment']??null):($shoe['request_details']['fulfillment']??null);
        $paid=$ready?$received>=(int)($order['due_centavos']??$order['total_centavos']??PHP_INT_MAX):!empty($order['payment_verified']);
        $production=!$ready&&$status==='accepted'&&$paid&&(!$own||(!empty($order['shoes_received'])&&!empty($order['shoes_inspected'])));
        $dispatch=!$ready&&$status==='quality_check'&&($work['qc_state']??'pending')==='pass';
        $label=$ready?'Ready-to-wear':($studio?'3D Design':($own?'Reference · Customer-owned shoes':'Reference · VELTRA shoes'));
        $steps=$ready?['Confirmation','Packing','Delivery','Completed']:['Confirmation','Production','Quality check','Delivery','Completed'];
        $nextReady=null;
        if(DeliveryWorkflow::managed($order)&&($ready||in_array($status,['accepted','in_production','quality_check','shipped','completed'],true))){
            $cod=($order['payment_method']??'card')==='cod';$production=!$ready&&$stage==='confirmed'&&($paid||$cod)&&(!$own||(!empty($order['shoes_received'])&&!empty($order['shoes_inspected'])));
            $next=$closed?'This order is closed. Review its history.':(!$work['confirmed_at']?(!$paid&&!$cod?'Waiting for verified Card payment.':'Confirm this order and assign an active Staff member.'):(['confirmed'=>$own&&(!$order['shoes_received']||!$order['shoes_inspected'])?'Receive and inspect the customer’s shoes before production.':($ready?'Assigned Staff prepares and packs the order.':'Assigned Staff can start production.'),'production'=>'Complete production, then run quality checks.','quality_check'=>'Pass all QC checks or return the order for rework.','packing'=>'Enter courier and tracking details, then ship.','shipped'=>'Record actual delivery after courier confirmation.','delivered'=>$paid?'Delivery and payment are complete. Complete the order.':'Delivered. Report the COD collection and verify actual remittance.'][$stage]??'Review the order.'));
            if(DeliveryWorkflow::paused($work)){$next=DeliveryWorkflow::exceptionSummary($work)['description'];$production=false;$dispatch=false;}
            return compact('label','steps','next','closed','own','studio','ready','method','paid','production','dispatch','nextReady')+['workEditable'=>!$closed,'inspection'=>!$closed&&$own&&$stage==='confirmed'];
        }
        if($ready&&!$closed){
            $nextReady=['unconfirmed'=>'confirmed','confirmed'=>'packing','packing'=>$method==='pickup'?'pickup':'shipped','shipped'=>'completed','pickup'=>'completed'][$stage]??null;
            if($nextReady==='confirmed'&&$order['payment_method']!=='cod'&&!$paid)$nextReady=null;
            if($nextReady==='completed'&&!$paid)$nextReady=null;
        }
        $label=$ready?'Ready-to-wear':($studio?'3D Design':($own?'Reference · Customer-owned shoes':'Reference · VELTRA shoes'));
        $steps=$ready?['Payment / COD','Confirm','Pack',$method==='pickup'?'Pickup':'Ship','Complete']:($studio?['Checkout','Payment','Production','Quality check','Fulfillment']:['Review & quote','Customer acceptance','Payment',...($own?['Receive & inspect']:[]),'Production','Quality check','Fulfillment']);
        $next=match(true){
            $closed=>'This order is closed. Review its history and any outstanding refund records.',
            $ready&&$nextReady!==null=>['confirmed'=>'Confirm the order and its stock reservation.','packing'=>'Pack the order for fulfillment.','shipped'=>'Enter courier and tracking details, then ship.','pickup'=>'Mark the order ready for store pickup.','completed'=>'Confirm the order has been fulfilled.'][$nextReady],
            $ready=>'Record and verify payment before moving this order forward.',
            $studio&&in_array($status,['under_review','quoted','declined'],true)=>'The customer must confirm the calculated price at checkout. No manual quote is required.',
            !$studio&&$status==='under_review'=>'Review the reference images, then send a quote or request changes.',
            $status==='changes_requested'=>'Wait for the customer to submit the requested changes.',
            $status==='quoted'=>'Wait for the customer to accept the quote before requesting payment.',
            $status==='declined'=>'The customer declined this quote. Withdraw it before preparing a replacement.',
            $own&&$status==='accepted'&&empty($order['shoes_received'])=>'Record the shoe condition and confirm receipt of the customer’s shoes.',
            $own&&$status==='accepted'&&empty($order['shoes_inspected'])=>'Inspect the received shoes before starting production.',
            $status==='accepted'&&!$paid=>'Payment must be verified before production can start.',
            $production=>'Payment and shoe requirements are complete. Start production.',
            $status==='in_production'=>'Complete customization, then move the order to quality check.',
            $status==='quality_check'&&!$dispatch=>'Complete and pass the quality-control checklist before fulfillment.',
            $dispatch=>($method==='pickup'?'Mark the order ready for pickup.':($method==='delivery'?'Ship using the customer’s selected delivery method.':'Confirm pickup or delivery before dispatching this historical order.')),
            in_array($status,['shipped','ready_for_pickup'],true)=>'Mark completed once the customer has received the shoes.',
            default=>'Review the current order details before continuing.',
        };
        return compact('label','steps','next','closed','own','studio','ready','method','paid','production','dispatch','nextReady')+[
            'workEditable'=>!$closed&&($ready||in_array($status,['accepted','in_production','quality_check','shipped','ready_for_pickup'],true)),
            'inspection'=>!$closed&&$own&&$status==='accepted',
        ];
    }
}
