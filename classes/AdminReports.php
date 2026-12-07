<?php
final class AdminReports
{
    public function __construct(private AdminOperations $ops) {}
    public static function dates(array $in): array
    {
        $from=$in['from']??date('Y-m-01');$to=$in['to']??date('Y-m-d');
        if(!is_string($from)||!is_string($to)||!AdminOperations::validDate($from)||!AdminOperations::validDate($to)||$from>$to)throw new DomainException('Choose a valid date range.');
        return [$from,$to];
    }
    public function rows(string $type,string $from,string $to,int $limit=201): array
    {
        $limit=max(1,min(10001,$limit));$dates=[$from,$to.' 23:59:59'];
        $orders = in_array($type, ['balances', 'orders'], true) ? OrderDirectory::source($this->ops->db) : '';
        $source = OrderDirectory::LABEL;
        return match($type){
            'balances' => $this->ops->query(
                "SELECT $source AS source, o.order_id AS id, o.status, o.due_centavos,
                    COALESCE(p.received, 0) AS recorded_collections_centavos,
                    CASE WHEN o.legacy_verified = 1 AND p.received IS NULL THEN NULL
                        ELSE GREATEST(0, o.due_centavos - COALESCE(p.received, 0)) END AS outstanding_centavos,
                    CASE WHEN o.legacy_verified = 1 AND p.received IS NULL THEN 'Historical received amount unrecorded'
                        ELSE 'Based on recorded collections' END AS reconciliation
                FROM $orders o
                LEFT JOIN (SELECT order_kind, order_id, SUM(amount_centavos) AS received FROM admin_payments
                    WHERE entry_kind = 'payment' AND status = 'verified' GROUP BY order_kind, order_id) p
                    ON p.order_kind = o.order_kind AND p.order_id = o.order_id
                WHERE o.created_at BETWEEN ? AND ?
                    AND ((o.order_kind = 'ready' AND o.status <> 'cancelled')
                        OR (o.order_kind = 'request' AND o.has_quote = 1
                            AND o.status IN ('accepted','in_production','quality_check','shipped','ready_for_pickup','completed')))
                ORDER BY o.created_at DESC, o.order_id DESC, o.order_kind LIMIT $limit", $dates
            )->fetchAll(PDO::FETCH_ASSOC),
            'payments'=>$this->ops->query("SELECT p.id,p.order_kind,p.order_id,p.entry_kind,p.amount_centavos,p.method,p.reference,p.status,p.payment_date,p.verified_at FROM admin_payments p WHERE p.created_at BETWEEN ? AND ? ORDER BY p.id DESC LIMIT $limit",$dates)->fetchAll(PDO::FETCH_ASSOC),
            'inventory'=>$this->ops->query("SELECT id,actor_id,order_id AS variant_id,action,before_data,after_data,created_at FROM admin_audit WHERE order_kind='inventory' AND created_at BETWEEN ? AND ? ORDER BY id DESC LIMIT $limit",$dates)->fetchAll(PDO::FETCH_ASSOC),
            'orders' => $this->ops->query(
                "SELECT $source AS source, o.order_id AS id, o.status, o.created_at,
                    CONCAT_WS(' ', u.firstname, u.lastname) AS customer, o.due_centavos AS quoted_or_order_centavos
                FROM $orders o JOIN users u ON u.user_id = o.user_id
                WHERE o.created_at BETWEEN ? AND ?
                ORDER BY o.created_at DESC, o.order_id DESC, o.order_kind LIMIT $limit", $dates
            )->fetchAll(PDO::FETCH_ASSOC),
            default=>throw new DomainException('Choose an available report.')
        };
    }
    public function financial(string $from,string $to): array
    {
        return $this->ops->query("SELECT COALESCE(SUM(CASE WHEN entry_kind='payment' THEN amount_centavos ELSE 0 END),0) AS collected,COALESCE(SUM(CASE WHEN entry_kind='refund' THEN amount_centavos ELSE 0 END),0) AS refunded FROM admin_payments WHERE status='verified' AND verified_at BETWEEN ? AND ?",[$from,$to.' 23:59:59'])->fetch(PDO::FETCH_ASSOC);
    }
}
