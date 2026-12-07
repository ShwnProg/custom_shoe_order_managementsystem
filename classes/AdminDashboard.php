<?php

/** Read-only projections of existing orders; no workflow or financial writes. */
final class AdminDashboard
{
    private AdminOperations $ops;
    private bool $installed;

    public function __construct(private PDO $db, private int $actor)
    {
        $this->ops=new AdminOperations($db);
        $this->installed=AdminOperations::enabled($db);
        if(!(new CustomDesignRequests($db))->isAdmin($actor))throw new DomainException('Administrator access required.');
    }

    private function can(string $cap): bool { return !$this->installed||$this->ops->can($this->actor,$cap); }
    private function count(string $sql): int { return (int)$this->db->query($sql)->fetchColumn(); }

    public static function dispatchCondition(PDO $db): string
    {
        return "r.status='quality_check' AND r.shoe_source IN ('own','catalog','studio')".(AdminOperations::enabled($db)?" AND EXISTS(SELECT 1 FROM admin_order_work w WHERE w.order_kind='request' AND w.order_id=r.id AND w.qc_state='pass')":'');
    }

    public function summaries(): array
    {
        $cards=[];
        if($this->can('review')){
            $reference=$this->count("SELECT COUNT(*) FROM custom_design_requests WHERE status='under_review' AND shoe_source IN ('own','catalog')");
            $cards[]=['key'=>'review','label'=>'Needs review','count'=>$reference,'unit'=>'requests','links'=>[
                ['label'=>'Requests','count'=>$reference,'context'=>['status'=>'review']],
            ]];
        }
        if($this->can('payments')){
            $staffFinancial=OrderFlow::staffFinancialCondition($this->db);
            $count=$this->installed?$this->count("SELECT COUNT(*) FROM admin_payments p LEFT JOIN custom_design_requests r ON p.order_kind='request' AND r.id=p.order_id LEFT JOIN ready_pair_orders o ON p.order_kind='ready' AND o.id=p.order_id WHERE p.status='pending' AND NOT ($staffFinancial) AND (o.id IS NOT NULL OR r.shoe_source IN ('own','catalog','studio'))"):$this->count("SELECT COUNT(*) FROM custom_design_requests WHERE status='accepted' AND payment_verified=0");
            $cards[]=['key'=>'payments','label'=>'Payment review','count'=>$count,'unit'=>$this->installed?'entries':'orders','links'=>[
                ['label'=>$this->installed?'Review entries':'Awaiting payment','context'=>['view'=>'payments']+($this->installed?['status'=>'entries']:[])],
            ]];
        }
        if($this->can('production')){
            $cards[]=['key'=>'production','label'=>'In production','count'=>$this->count("SELECT COUNT(*) FROM custom_design_requests WHERE status='in_production' AND shoe_source IN ('own','catalog','studio')"),'unit'=>'orders','links'=>[
                ['label'=>'Workshop','context'=>['view'=>'production','status'=>'working']],
            ]];
            $custom=$this->count("SELECT COUNT(*) FROM custom_design_requests r WHERE r.shoe_source IN ('own','catalog','studio') AND ".self::dispatchCondition($this->db));
            $ready=$this->installed?$this->count("SELECT COUNT(*) FROM ready_pair_orders r JOIN admin_order_work w ON w.order_kind='ready' AND w.order_id=r.id WHERE r.status IN ('paid','cod_pending') AND w.fulfillment='packing'"):0;
            $links=[['label'=>'Custom orders','count'=>$custom,'context'=>['view'=>'fulfillment','status'=>'dispatch']]];
            if($this->installed)$links[]=['label'=>'Ready-to-wear','count'=>$ready,'context'=>['view'=>'ready','status'=>'stage_dispatch']];
            $cards[]=['key'=>'fulfillment','label'=>'Ready to fulfill','count'=>$custom+$ready,'unit'=>'orders','links'=>$links];
        }
        return $cards;
    }

    public function paymentEntries(string $search='',int $limit=25,int $offset=0): array
    {
        if(!$this->can('payments')||!$this->installed)return [];
        $limit=max(1,min(100,$limit));$offset=max(0,$offset);
        $orders = OrderDirectory::source($this->db);
        $where="p.status='pending' AND (o.order_kind='ready' OR o.shoe_source IN ('own','catalog','studio'))";$args=[];
        if(RefundRequests::installed($this->db))$where.=' AND NOT EXISTS(SELECT 1 FROM refund_requests rf WHERE rf.payment_id=p.id)';
        if($search!==''){
            $where.=" AND (LOCATE(?,CONCAT(IF(p.order_kind='ready','VP-','VR-'),LPAD(p.order_id,GREATEST(5,CHAR_LENGTH(p.order_id)),'0')))>0 OR LOCATE(?,CONCAT_WS(' ',u.firstname,u.lastname))>0 OR LOCATE(?,p.reference)>0)";
            $args=[$search,$search,$search];
        }
        return $this->ops->query("SELECT p.id AS payment_id, p.order_kind AS kind, p.order_id AS id,
            p.entry_kind, p.amount_centavos, p.created_at AS relevant_date, o.shoe_source AS source, u.firstname, u.lastname
            FROM admin_payments p
            JOIN $orders o ON o.order_kind = p.order_kind AND o.order_id = p.order_id
            JOIN users u ON u.user_id = o.user_id
            WHERE $where ORDER BY p.created_at, p.id LIMIT $limit OFFSET $offset", $args)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function attention(int $limit=5): array
    {
        $limit=max(1,min(10,$limit));$items=[];
        if(DeliveryWorkflow::installed($this->db)){
            foreach(OrderFlow::page($this->db,null,['stage'=>'admin'],$limit)['rows'] as $row){
                $action=match(true){
                    (int)($row['pending_financial']??0)>0=>'Review payment',
                    in_array($row['exception_status']??'', ['pending','returned'],true)=>'Resolve reported issue',
                    $row['status']==='under_review'=>'Review design',
                    $row['fulfillment_status']==='unconfirmed'=>'Confirm order',
                    default=>'Review order',
                };
                $items[]=$row+['relevant_date'=>$row['updated_at'],'action'=>$action];
            }
            return $items;
        }
        if($this->can('review')){
            $items=$this->ops->query("SELECT 'request' AS kind,id,shoe_source AS source,created_at AS relevant_date,'Review design' AS action,2 AS priority FROM custom_design_requests WHERE status='under_review' AND shoe_source IN ('own','catalog') ORDER BY created_at,id LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
        }
        if($this->can('payments'))foreach($this->paymentEntries('',$limit) as $payment)$items[]=$payment+['action'=>$payment['entry_kind']==='refund'?'Review refund':'Review payment','priority'=>1];
        if($this->can('production')){
            $work=$this->installed?"LEFT JOIN admin_order_work w ON w.order_kind='request' AND w.order_id=r.id":'';
            $overdue=$this->installed?"w.due_date<CURRENT_DATE()":'0=1';
            $qualityAction=$this->installed?"IF(w.qc_state='pass','Dispatch order','Complete QC')":"'Complete QC'";
            $date=$this->installed?"CASE WHEN $overdue THEN w.due_date ELSE r.updated_at END":'r.updated_at';
            $custom=$this->ops->query("SELECT 'request' AS kind,r.id,r.shoe_source AS source,$date AS relevant_date,CASE WHEN $overdue THEN 'Overdue' WHEN r.status='quality_check' THEN $qualityAction WHEN r.shoe_source='own' AND r.shoes_received=1 AND r.shoes_inspected=0 THEN 'Inspect shoes' WHEN r.shoe_source='own' AND r.shoes_received=0 THEN 'Receive shoes' ELSE 'Start production' END AS action,CASE WHEN $overdue THEN 0 ELSE 3 END AS priority FROM custom_design_requests r $work WHERE r.shoe_source IN ('own','catalog','studio') AND (r.status='quality_check' OR (r.status='accepted' AND ($overdue OR r.payment_verified=1 OR (r.shoe_source='own' AND (r.shoes_received=0 OR r.shoes_inspected=0)))) OR (r.status='in_production' AND $overdue)) ORDER BY priority,relevant_date,r.id LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
            $items=[...$items,...$custom];
            if($this->installed){
                $ready=$this->ops->query("SELECT 'ready' AS kind,r.id,NULL AS source,r.updated_at AS relevant_date,CASE COALESCE(w.fulfillment,'unconfirmed') WHEN 'unconfirmed' THEN 'Confirm order' WHEN 'confirmed' THEN 'Pack order' ELSE 'Dispatch order' END AS action,3 AS priority FROM ready_pair_orders r LEFT JOIN admin_order_work w ON w.order_kind='ready' AND w.order_id=r.id WHERE r.status IN ('paid','cod_pending') AND COALESCE(w.fulfillment,'unconfirmed') IN ('unconfirmed','confirmed','packing') ORDER BY r.updated_at,r.id LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
                $items=[...$items,...$ready];
            }
        }
        usort($items,static fn($a,$b)=>[$a['priority'],$a['relevant_date'],$a['kind'],(int)$a['id']]<=>[$b['priority'],$b['relevant_date'],$b['kind'],(int)$b['id']]);
        return array_slice($items,0,$limit);
    }

    public function recent(int $limit=5): array
    {
        if(!$this->can('review')&&!$this->can('payments')&&!$this->can('production'))return [];
        $limit=max(1,min(10,$limit));
        $fulfillment=$this->installed?"(SELECT fulfillment FROM admin_order_work w WHERE w.order_kind='ready' AND w.order_id=o.id)":'NULL';
        return $this->ops->query("SELECT 'request' AS kind,r.id,r.shoe_source AS source,r.status,r.updated_at AS relevant_date,u.firstname,u.lastname,NULL AS fulfillment FROM custom_design_requests r JOIN users u ON u.user_id=r.user_id WHERE r.shoe_source IN ('own','catalog','studio') UNION ALL SELECT 'ready',o.id,NULL,o.status,o.updated_at,u.firstname,u.lastname,$fulfillment FROM ready_pair_orders o JOIN users u ON u.user_id=o.user_id ORDER BY relevant_date DESC,kind,id DESC LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function status(array $row): string
    {
        if($row['kind']==='request')return CustomDesignRequests::statusLabel($row['status'],$row['source']??'');
        if(!in_array($row['status'],['cancelled','awaiting_payment'],true)&&!empty($row['fulfillment']))return ['unconfirmed'=>'Awaiting confirmation','confirmed'=>'Confirmed','packing'=>'Packing','shipped'=>'Shipped','pickup'=>'Ready for pickup','completed'=>'Completed','cancelled'=>'Cancelled'][$row['fulfillment']]??$row['fulfillment'];
        return ReadyPairOrders::STATUSES[$row['status']]??$row['status'];
    }

    public static function type(array $row): string { return $row['kind']==='ready'?'Ready-to-wear':($row['source']==='studio'?'3D design':'Custom request'); }
    public static function reference(array $row): string { return $row['kind']==='ready'?ready_order_number((int)$row['id']):request_number((int)$row['id']); }
    public static function context(array $row): array { return ['view'=>$row['kind']==='ready'?'ready':($row['source']==='studio'?'studio':'requests')]; }
}
