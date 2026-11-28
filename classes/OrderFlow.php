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
        if ($status === 'shipped' || ($kind === 'ready' && $row['fulfillment_status'] === 'shipped')) return $make('Shipped','Your shoes are on the way. Check the delivery details.');
        if ($status === 'ready_for_pickup' || ($kind === 'ready' && $row['fulfillment_status'] === 'pickup')) return $make('Ready for Pickup','Your shoes are ready. Check the pickup instructions.',true,'View Pickup Details');
        if ($status === 'in_production') return $make('In Production','VELTRA is working on your shoes.');
        if ($status === 'quality_check') return $make('Quality Check','Your shoes are being checked before fulfillment.');
        $paid = $kind === 'request' ? (bool)$row['payment_verified'] : $status === 'paid';
        if (!$paid && (int)$row['pending_payments'] > 0) return $make('Payment Under Review','Your payment record is awaiting review. Check the details for updates.');
        if (!$paid && $status !== 'cod_pending') return $make('Awaiting Payment',($row['latest_payment_status']??null)==='rejected'?'Your payment needs attention: '.($row['latest_payment_reason']??'Please check the payment details.').' Choose a payment option to continue.':'Choose a payment option in the order details to continue.',true,'View Payment Options');
        if ($kind === 'request' && $row['source'] === 'own' && (!$row['shoes_received'] || !$row['shoes_inspected'])) return $make('Awaiting Shoe Inspection','Follow the drop-off instructions. Production starts after receipt and inspection.',true,'View Drop-off Details');
        if ($kind === 'request') return $make('Ready for Production','Payment requirements are satisfied. VELTRA will start production.');
        if ($row['fulfillment_status'] === 'packing') return $make('Preparing Order','VELTRA is packing your shoes.');
        if ($kind==='ready' && $row['fulfillment_status']==='confirmed') return $make('Order Confirmed','VELTRA is preparing your shoes for fulfillment.');
        return $make('Awaiting Confirmation',$status === 'cod_pending' ? 'VELTRA will confirm your delivery order. Pay in cash when it arrives.' : 'Your payment is confirmed. Waiting for VELTRA to confirm your order.');
    }

    public static function listing(PDO $db, ?int $owner): array
    {
        $where = $owner === null ? '' : ' WHERE o.user_id=?';
        $payments = AdminOperations::enabled($db);
        $join = $payments ? " LEFT JOIN admin_order_work w ON w.order_kind=k.kind AND w.order_id=k.id LEFT JOIN (SELECT order_kind,order_id,SUM(status='pending' AND entry_kind='payment') AS pending_payments FROM admin_payments GROUP BY order_kind,order_id) p ON p.order_kind=k.kind AND p.order_id=k.id LEFT JOIN admin_payments latest ON latest.id=(SELECT MAX(lp.id) FROM admin_payments lp WHERE lp.order_kind=k.kind AND lp.order_id=k.id AND lp.entry_kind='payment')" : '';
        $extras = $payments ? "COALESCE(w.fulfillment,'unconfirmed') AS fulfillment_status,COALESCE(p.pending_payments,0) AS pending_payments,latest.status AS latest_payment_status,latest.reason AS latest_payment_reason" : "'unconfirmed' AS fulfillment_status,0 AS pending_payments,NULL AS latest_payment_status,NULL AS latest_payment_reason";
        $sql = "SELECT k.*, $extras FROM (
          SELECT o.id,'request' AS kind,o.user_id,o.shoe_source AS source,o.shoe_snapshot AS snapshot,o.status,o.payment_verified,o.shoes_received,o.shoes_inspected,o.created_at,o.updated_at,CONCAT_WS(' ',u.firstname,u.lastname) AS customer_name,q.customization_centavos+q.shoe_centavos+q.delivery_centavos AS total_centavos,NULL AS pair_quantity,NULL AS line_count
          FROM custom_design_requests o JOIN users u ON u.user_id=o.user_id LEFT JOIN custom_request_quotes q ON q.request_id=o.id $where
          UNION ALL
          SELECT o.id,'ready' AS kind,o.user_id,'ready' AS source,o.product_snapshot AS snapshot,o.status,0,0,0,o.created_at,o.updated_at,CONCAT_WS(' ',u.firstname,u.lastname),o.total_centavos,o.quantity,(SELECT COUNT(*) FROM ready_pair_order_items oi WHERE oi.order_id=o.id)
          FROM ready_pair_orders o JOIN users u ON u.user_id=o.user_id $where
        ) k $join ORDER BY k.updated_at DESC,k.id DESC";
        $query=$db->prepare($sql); $query->execute($owner === null ? [] : [$owner,$owner]);
        $rows=$query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['stage']=self::stage($row);
            $row['shoe']=json_decode($row['snapshot'] ?? 'null', true) ?? [];
            $row['number']=($row['kind']==='ready'?'VP-':'VR-').str_pad((string)$row['id'],5,'0',STR_PAD_LEFT);
            $row['type']=$row['kind']==='ready'?'Ready-to-wear':($row['source']==='studio'?'3D Design':'Reference Design');
        }
        return $rows;
    }
}
