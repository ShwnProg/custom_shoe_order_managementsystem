<?php
/** One customer-facing interpretation of request, payment and fulfillment state. */
final class OrderFlow
{
    public static function stage(array $row): array
    {
        $status = $row['status']; $kind = $row['kind'];
        $make = static fn(string $label, string $description, bool $action=false, string $button='View Details', string $group='progress'): array => compact('label','description','action','button','group');
        if ($status === 'cancelled') return $make('Cancelled','This order is closed. Any refund is handled separately.',false,'View Details','closed');
        if ($status === 'rejected') return $make('Rejected','Read the review reason in the order history.',false,'View Details','closed');
        if ($status === 'declined' && ($row['source']??'')!=='studio') return $make('Quote Declined','You declined this quotation.',false,'View Details','closed');
        if ($status === 'completed' || ($kind === 'ready' && $row['fulfillment_status'] === 'completed')) return $make('Completed','Your order has been fulfilled.',false,'View Details','completed');
        if ($status === 'changes_requested') return $make('Changes Needed','Read the feedback and revise this request.',true,'Revise Design');
        if ($kind==='request' && ($row['source']??'')==='studio' && in_array($status,['under_review','quoted','declined'],true)) return $make('Checkout Needed','Confirm your calculated 3D design price and fulfillment at checkout.',true,'Continue to Checkout');
        if ($status === 'quoted') return $make('Quote Ready','Review the final price before accepting.',true,'Review Quote');
        if ($status === 'under_review') return $make('Under Review','VELTRA is reviewing your design. No payment is due yet.');
        if(DeliveryWorkflow::paused($row)){ $summary=DeliveryWorkflow::exceptionSummary($row);return $make($summary['label'],$summary['description']); }
        if((int)($row['workflow_version']??0)===1){
            $stage=$row['fulfillment_status'];$cod=($row['payment_method']??'card')==='cod';
            if($stage==='packing')return $make($kind==='ready'?'Preparing Order':'Preparing Shipment','Your shoes are being packed for delivery.');
            if($stage==='delivered')return $make('Delivered',$cod&&!$row['payment_verified']&&$status!=='paid'?'Delivery recorded. COD collection is awaiting confirmation.':'Your order was delivered.');
            if($stage==='completed')return $make('Completed','Your order was delivered and payment settled.',false,'View Details','completed');
            if($stage==='unconfirmed'&&($cod||!empty($row['payment_verified'])||$status==='paid'))return $make('Awaiting Confirmation','VELTRA will confirm your order before preparing it.');
        }
        if ($status === 'shipped' || ($kind === 'ready' && $row['fulfillment_status'] === 'shipped')) return $make('Shipped','Your shoes are on the way. Check the delivery details.');
        if ($status === 'ready_for_pickup' || ($kind === 'ready' && $row['fulfillment_status'] === 'pickup')) return $make('Ready for Pickup','Your shoes are ready. Check the pickup instructions.',true,'View Pickup Details');
        if ($status === 'in_production') return $make('In Production','VELTRA is working on your shoes.');
        if ($status === 'quality_check') return $make('Quality Check','Your shoes are being checked before fulfillment.');
        $paid = $kind === 'request' ? (bool)$row['payment_verified'] : $status === 'paid';
        if (!$paid && (int)$row['pending_payments'] > 0) return $make('Payment Under Review','Your payment record is awaiting review. Check the details for updates.');
        if (!$paid && $status !== 'cod_pending' && ($row['payment_method']??'card')!=='cod') return $make('Awaiting Payment',($row['latest_payment_status']??null)==='rejected'?'Your payment needs attention: '.($row['latest_payment_reason']??'Please check the payment details.').' Choose a payment option to continue.':'Choose a payment option in the order details to continue.',true,'View Payment Options');
        if ($kind === 'request' && $row['source'] === 'own' && (!$row['shoes_received'] || !$row['shoes_inspected'])) return $row['shoes_received']
            ? $make('Awaiting Shoe Inspection','Your shoes have arrived. VELTRA will inspect them before production starts.')
            : $make('Awaiting Shoe Inspection',(int)($row['workflow_version']??0)===1?'Ship your shoes to VELTRA following the accepted quote instructions. Production starts after receipt and inspection.':'Follow the drop-off instructions. Production starts after receipt and inspection.',true,(int)($row['workflow_version']??0)===1?'View Shipping Instructions':'View Drop-off Details');
        if ($kind === 'request') return $make('Ready for Production',($row['payment_method']??'card')==='cod'&&!$paid?'COD selected. Payment will be collected on delivery. VELTRA will start production.':'Full payment received. VELTRA will start production.');
        if ($row['fulfillment_status'] === 'packing') return $make('Preparing Order','VELTRA is packing your shoes.');
        if ($kind==='ready' && $row['fulfillment_status']==='confirmed') return $make('Order Confirmed','VELTRA is preparing your shoes for fulfillment.');
        return $make('Awaiting Confirmation',$status === 'cod_pending' ? 'VELTRA will confirm your delivery order. Pay in cash when it arrives.' : 'Your payment is confirmed. Waiting for VELTRA to confirm your order.');
    }

    /** Assigned financial work belongs in Staff's queue; Admin retains full oversight. */
    public static function staffFinancialCondition(PDO $db,string $alias='p'): string
    {
        if(!DeliveryWorkflow::installed($db))return '0';
        $cod="($alias.method='cod' AND $alias.entry_kind='payment' AND EXISTS(SELECT 1 FROM admin_order_work fw JOIN users fs ON fs.user_id=fw.assignee AND fs.role='staff' AND fs.active=1 WHERE fw.order_kind=$alias.order_kind AND fw.order_id=$alias.order_id AND fw.fulfillment='delivered' AND fw.delivered_at IS NOT NULL))";
        $refund=RefundRequests::installed($db)?"EXISTS(SELECT 1 FROM refund_requests fr LEFT JOIN admin_order_work rw ON rw.order_kind=fr.order_kind AND rw.order_id=fr.order_id JOIN users rs ON rs.user_id=COALESCE(fr.assignee,rw.assignee) AND rs.role='staff' AND rs.active=1 WHERE fr.payment_id=$alias.id)":'0';
        return "($cod OR $refund)";
    }
    private static function source(PDO $db, ?int $owner): array
    {
        $where = $owner === null ? '' : ' WHERE o.user_id=?';
        $payments = AdminOperations::enabled($db);
        $staffFinancial=self::staffFinancialCondition($db,'ap');
        $join = $payments ? " LEFT JOIN admin_order_work w ON w.order_kind=k.kind AND w.order_id=k.id LEFT JOIN (SELECT ap.order_kind,ap.order_id,SUM(ap.status='pending' AND ap.entry_kind='payment') AS pending_payments,SUM(ap.status='pending' AND NOT ($staffFinancial)) AS pending_financial FROM admin_payments ap GROUP BY ap.order_kind,ap.order_id) p ON p.order_kind=k.kind AND p.order_id=k.id LEFT JOIN admin_payments latest ON latest.id=(SELECT MAX(lp.id) FROM admin_payments lp WHERE lp.order_kind=k.kind AND lp.order_id=k.id AND lp.entry_kind='payment')" : '';
        $extras = $payments ? "COALESCE(w.fulfillment,'unconfirmed') AS fulfillment_status,COALESCE(p.pending_payments,0) AS pending_payments,COALESCE(p.pending_financial,0) AS pending_financial,latest.status AS latest_payment_status,latest.reason AS latest_payment_reason" : "'unconfirmed' AS fulfillment_status,0 AS pending_payments,0 AS pending_financial,NULL AS latest_payment_status,NULL AS latest_payment_reason";
        $extras.=$payments?",w.assignee AS assignee":",NULL AS assignee";
        $extras.=($payments&&DeliveryWorkflow::exceptionsInstalled($db))?",w.exception_status,w.exception_type":",NULL AS exception_status,NULL AS exception_type";
        $workflow=DeliveryWorkflow::installed($db)?'o.workflow_version,o.payment_method,':"0 AS workflow_version,'card' AS payment_method,";
        $sql = "SELECT k.*, $extras FROM (
          SELECT $workflow o.id,'request' AS kind,o.user_id,o.shoe_source AS source,o.shoe_snapshot AS snapshot,o.status,o.payment_verified,o.shoes_received,o.shoes_inspected,o.created_at,o.updated_at,CONCAT_WS(' ',u.firstname,u.lastname) AS customer_name,q.customization_centavos+q.shoe_centavos+q.delivery_centavos AS total_centavos,NULL AS pair_quantity,NULL AS line_count
          FROM custom_design_requests o JOIN users u ON u.user_id=o.user_id LEFT JOIN custom_request_quotes q ON q.request_id=o.id $where
          UNION ALL
          SELECT $workflow o.id,'ready' AS kind,o.user_id,'ready' AS source,o.product_snapshot AS snapshot,o.status,0,0,0,o.created_at,o.updated_at,CONCAT_WS(' ',u.firstname,u.lastname),o.total_centavos,o.quantity,(SELECT COUNT(*) FROM ready_pair_order_items oi WHERE oi.order_id=o.id)
          FROM ready_pair_orders o JOIN users u ON u.user_id=o.user_id $where
        ) k $join";
        return [$sql,$owner===null?[]:[$owner,$owner]];
    }
    public static function listing(PDO $db, ?int $owner): array {
        [$sql,$params]=self::source($db,$owner);$q=$db->prepare($sql.' ORDER BY k.created_at DESC,k.id DESC,k.kind');$q->execute($params);return self::hydrate($q->fetchAll(PDO::FETCH_ASSOC));
    }
    public static function page(PDO $db,?int $owner,array $filters=[],int $size=20): array {
        [$base,$params]=self::source($db,$owner);$admin=$owner===null;$size=max(1,min(100,$size));
        $closed="(z.status IN ('cancelled','rejected') OR (z.status='declined' AND z.source<>'studio'))";
        $completed="(z.status='completed' OR (z.kind='ready' AND z.fulfillment_status='completed'))";
        $paid="(CASE WHEN z.kind='request' THEN z.payment_verified=1 ELSE z.status='paid' END)";
        $action="CASE WHEN $closed OR $completed OR z.exception_status IN ('pending','returning','returned') THEN 0 WHEN z.status='changes_requested' THEN 1 WHEN z.source='studio' AND z.status IN ('under_review','quoted','declined') THEN 1 WHEN z.status='quoted' THEN 1 WHEN z.status IN ('under_review','shipped','in_production','quality_check') OR (z.kind='ready' AND z.fulfillment_status='shipped') THEN 0 WHEN z.status='ready_for_pickup' OR (z.kind='ready' AND z.fulfillment_status='pickup') THEN 1 WHEN NOT $paid AND z.pending_payments>0 THEN 0 WHEN NOT $paid AND z.status<>'cod_pending' AND z.payment_method<>'cod' THEN 1 WHEN z.kind='request' AND z.source='own' AND z.shoes_received=0 THEN 1 ELSE 0 END";
        $review="(z.kind='request' AND z.source<>'studio' AND z.status='under_review')";
        $adminAction="CASE WHEN z.pending_financial>0 THEN 1 WHEN $closed OR $completed THEN 0 WHEN $review THEN 1 WHEN z.workflow_version=1 THEN CASE WHEN z.exception_status IN ('pending','returned') OR (z.assignee IS NULL AND z.fulfillment_status<>'unconfirmed' AND ($action)=0) OR (z.fulfillment_status='unconfirmed' AND (z.status='accepted' OR z.kind='ready') AND (z.payment_method='cod' OR $paid)) THEN 1 ELSE 0 END WHEN z.kind='request' AND (z.status IN ('in_production','quality_check','shipped','ready_for_pickup') OR (z.status='accepted' AND z.payment_verified=1 AND (z.source<>'own' OR z.shoes_received=1))) THEN 1 WHEN z.kind='ready' AND ((z.fulfillment_status IN ('unconfirmed','confirmed','packing') AND z.status IN ('paid','cod_pending')) OR (z.fulfillment_status IN ('shipped','pickup') AND z.status='paid')) THEN 1 ELSE 0 END";
        $staffAction="(z.workflow_version=1 AND z.assignee IS NOT NULL AND NOT $closed AND NOT $completed AND ($adminAction)=0 AND ($action)=0 AND z.fulfillment_status<>'unconfirmed')";
        $sql="SELECT z.*,CASE WHEN $closed THEN 'closed' WHEN $completed THEN 'completed' ELSE 'progress' END AS flow_group,$action AS flow_action,$review AS flow_review,$adminAction AS flow_admin,$staffAction AS flow_staff FROM ($base) z";
        $where=[];$type=is_string($filters['type']??null)?$filters['type']:'all';
        if($type==='studio')$where[]="f.source='studio'";elseif($type==='ready')$where[]="f.kind='ready'";elseif($type==='reference')$where[]="f.kind='request' AND f.source IN ('own','catalog')";
        $search=is_string($filters['q']??null)?mb_substr(trim($filters['q']),0,100):'';
        if($search!==''){$where[]="LOCATE(?,CONCAT_WS(' ',CONCAT(IF(f.kind='ready','VP-','VR-'),LPAD(f.id,GREATEST(5,CHAR_LENGTH(f.id)),'0')),f.customer_name,COALESCE(JSON_UNQUOTE(JSON_EXTRACT(f.snapshot,'$.name')),'Customer-owned shoes'),IF(f.source='studio','3D Design',IF(f.kind='ready','Ready-to-wear','Reference Design'))))>0";$params[]=$search;}
        $context='SELECT * FROM ('.$sql.') f'.($where?' WHERE '.implode(' AND ',$where):'');
        $q=$db->prepare("SELECT COUNT(*) AS all_count,COALESCE(SUM(flow_action),0) AS action_count,COALESCE(SUM(flow_review),0) AS review_count,COALESCE(SUM(flow_admin),0) AS admin_count,COALESCE(SUM(flow_staff),0) AS staff_count,COALESCE(SUM(flow_group='progress'),0) AS progress_all,COALESCE(SUM(flow_group='progress' AND flow_action=0),0) AS progress_count,COALESCE(SUM(flow_group='completed'),0) AS completed_count,COALESCE(SUM(flow_group='closed'),0) AS closed_count FROM ($context) c");$q->execute($params);$counts=$q->fetch(PDO::FETCH_ASSOC);
        $counts=array_map('intval',$counts);$stage=is_string($filters['stage']??null)?$filters['stage']:'all';
        $conditions=['all'=>'1=1','action'=>'flow_action=1','review'=>'flow_review=1','admin'=>'flow_admin=1','staff'=>'flow_staff=1','progress'=>$admin?"flow_group='progress'":"flow_group='progress' AND flow_action=0",'completed'=>"flow_group='completed'",'closed'=>"flow_group='closed'"];
        if(!isset($conditions[$stage]))$stage='all';
        $total=$counts[$stage==='progress'&&$admin?'progress_all':$stage.'_count']??$counts['all_count'];
        $pages=max(1,(int)ceil($total/$size));$page=max(1,min($pages,(int)($filters['p']??1)));$offset=($page-1)*$size;
        $q=$db->prepare("SELECT * FROM ($context) page_rows WHERE {$conditions[$stage]} ORDER BY created_at DESC,id DESC,kind LIMIT $size OFFSET $offset");$q->execute($params);
        return ['rows'=>self::hydrate($q->fetchAll(PDO::FETCH_ASSOC)),'total'=>$total,'counts'=>$counts,'page'=>$page,'pages'=>$pages,'size'=>$size];
    }
    public static function paymentPage(PDO $db,array $filters=[],int $size=25): array {
        [$base,$params]=self::source($db,null);
        $sql="SELECT z.*,CASE WHEN status IN ('cancelled','rejected','declined') THEN 'closed' WHEN payment_method='cod' AND NOT ((kind='ready' AND status='paid') OR (kind='request' AND payment_verified=1)) THEN 'cod' WHEN (kind='ready' AND status='paid') OR (kind='request' AND payment_verified=1) THEN 'verified' ELSE 'awaiting' END AS payment_state FROM ($base) z WHERE kind='ready' OR status IN ('accepted','in_production','quality_check','shipped','ready_for_pickup','completed')";
        $search=is_string($filters['q']??null)?mb_substr(trim($filters['q']),0,100):'';
        if($search!==''){$sql="SELECT * FROM ($sql) s WHERE LOCATE(?,CONCAT_WS(' ',CONCAT(IF(kind='ready','VP-','VR-'),LPAD(id,GREATEST(5,CHAR_LENGTH(id)),'0')),customer_name))>0";$params[]=$search;}
        $q=$db->prepare("SELECT COUNT(*) AS all_count,COALESCE(SUM(payment_state='awaiting'),0) AS awaiting,COALESCE(SUM(payment_state='verified'),0) AS verified,COALESCE(SUM(payment_state='cod'),0) AS cod FROM ($sql) c");$q->execute($params);$counts=array_map('intval',$q->fetch(PDO::FETCH_ASSOC));$counts['all']=$counts['all_count'];
        $state=in_array($filters['status']??'', ['awaiting','verified','cod'],true)?$filters['status']:'';
        $total=$counts[$state?:'all'];$size=max(1,min(100,$size));$pages=max(1,(int)ceil($total/$size));$page=max(1,min($pages,(int)($filters['p']??1)));$offset=($page-1)*$size;
        $where=$state!==''?' WHERE payment_state=?':'';if($state!=='')$params[]=$state;
        $q=$db->prepare("SELECT * FROM ($sql) rows_page$where ORDER BY updated_at DESC,id DESC,kind LIMIT $size OFFSET $offset");$q->execute($params);
        return ['rows'=>self::hydrate($q->fetchAll(PDO::FETCH_ASSOC)),'total'=>$total,'counts'=>$counts,'page'=>$page,'pages'=>$pages,'size'=>$size];
    }
    private static function hydrate(array $rows): array {
        foreach ($rows as &$row) {
            $row['stage']=self::stage($row);
            $row['shoe']=json_decode($row['snapshot'] ?? 'null', true) ?? [];
            $row['number']=($row['kind']==='ready'?'VP-':'VR-').str_pad((string)$row['id'],5,'0',STR_PAD_LEFT);
            $row['type']=$row['kind']==='ready'?'Ready-to-wear':($row['source']==='studio'?'3D Design':'Reference Design');
        }
        return $rows;
    }
}
