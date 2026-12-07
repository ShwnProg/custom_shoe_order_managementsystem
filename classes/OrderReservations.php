<?php
/** Available stock is deducted once per reservation; all methods run under the order lock. */
final class OrderReservations
{
    public function __construct(private PDO $db) {}
    private function ops(): AdminOperations { return new AdminOperations($this->db); }
    public function hasExpiry(): bool {
        static $known=[];$key=spl_object_id($this->db);
        return $known[$key]??=(bool)$this->db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='admin_order_work' AND column_name='reservation_expires_at'")->fetchColumn();
    }
    public function deadline(string $kind,int $id,bool $active): void {
        if($this->hasExpiry())$this->ops()->query('UPDATE admin_order_work SET reservation_expires_at='.($active?'DATE_ADD(NOW(), INTERVAL 60 MINUTE)':'NULL').' WHERE order_kind=? AND order_id=?',[$kind,$id]);
    }
    private static function studioOrderSpec(array $order): ?array {
        if (($order['shoe_source'] ?? '') !== 'studio') return null;
        $shoe = json_decode((string) ($order['shoe_snapshot'] ?? ''), true);
        if (!is_array($shoe)) return null;
        $templateId = (int) ($shoe['template_id'] ?? ($shoe['configuration']['templateId'] ?? 0));
        $euSize = (int) ($shoe['eu_size'] ?? ($shoe['configuration']['size'] ?? 0));
        $qty = (int) ($shoe['quantity'] ?? ($shoe['configuration']['quantity'] ?? 1));
        if ($templateId < 1 || $euSize < 20 || $qty < 1) return null;
        return ['template_id' => $templateId, 'eu_size' => $euSize, 'quantity' => $qty];
    }
    public function ensure(string $kind,array $order,int $actor): void {
        if(!$this->db->inTransaction())throw new LogicException('Reservation requires an order transaction.');
        $isStudio = $kind === 'request' && ($order['shoe_source'] ?? '') === 'studio' && TemplateInventory::installed($this->db);
        if($kind!=='ready'&&($order['shoe_source']??'')!=='catalog'&&!$isStudio)return;
        $ops=$this->ops();$work=$ops->work($kind,$order,true);
        if(in_array($work['stock_state'],['reserved','consumed'],true))return;
        if($work['stock_state']==='unknown')throw new DomainException('This historical reservation needs Admin reconciliation before payment.');
        if ($isStudio) {
            $spec = self::studioOrderSpec($order);
            if (!$spec) return;
            TemplateInventory::adjustForOrder($this->db, $spec['template_id'], $spec['eu_size'], -$spec['quantity'], $actor, '3D template order stock reserved', (int) $order['id']);
            $ops->query("UPDATE admin_order_work SET stock_state='reserved',version=version+1 WHERE order_kind=? AND order_id=?", [$kind, $order['id']]);
            $this->deadline($kind, (int) $order['id'], ($order['payment_method'] ?? 'card') !== 'cod');
            return;
        }
        if($kind==='request'&&$work['stock_state']==='none'&&$order['status']==='accepted'){
            // Older accepted catalog quotes already deducted their pair on acceptance.
            $ops->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind=? AND order_id=?",[$kind,$order['id']]);return;
        }
        $lines=$kind==='ready'?(new ReadyPairOrders($this->db))->orderItems($order):[['variant_id'=>$order['variant_id'],'quantity'=>1]];
        usort($lines,static fn($a,$b)=>(int)$a['variant_id']<=>(int)$b['variant_id']);
        // Validate every locked variant before changing any quantity (settlement may catch a stock exception).
        foreach($lines as $line){
            $v=$ops->query('SELECT v.stock_quantity,v.deleted_at,p.deleted_at AS product_deleted FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? FOR UPDATE',[$line['variant_id']])->fetch(PDO::FETCH_ASSOC);
            if(!$v||$v['deleted_at']!==null||$v['product_deleted']!==null||(int)$v['stock_quantity']<(int)$line['quantity'])throw new DomainException('This size is no longer available. No payment can be started.');
        }
        foreach($lines as $line)$ops->stock($actor,(int)$line['variant_id'],-(int)$line['quantity'],'Order stock reserved',[$kind==='ready'?'ready_order_id':'request_id'=>$order['id']]);
        $ops->query("UPDATE admin_order_work SET stock_state='reserved',version=version+1 WHERE order_kind=? AND order_id=?",[$kind,$order['id']]);
        $this->deadline($kind,(int)$order['id'],$kind!=='ready'||$order['payment_method']!=='cod');
    }
    public function release(string $kind,array $order,int $actor,string $reason): void {
        if(!$this->db->inTransaction())throw new LogicException('Release requires an order transaction.');
        $ops=$this->ops();$work=$ops->work($kind,$order,true);
        if($work['stock_state']!=='reserved')return;
        if ($kind === 'request' && ($order['shoe_source'] ?? '') === 'studio' && TemplateInventory::installed($this->db)) {
            $spec = self::studioOrderSpec($order);
            if ($spec) {
                TemplateInventory::adjustForOrder($this->db, $spec['template_id'], $spec['eu_size'], $spec['quantity'], $actor, $reason, (int) $order['id']);
            }
            $ops->query("UPDATE admin_order_work SET stock_state='released',version=version+1 WHERE order_kind=? AND order_id=?", [$kind, $order['id']]);
            $this->deadline($kind, (int) $order['id'], false);
            return;
        }
        $lines=$kind==='ready'?(new ReadyPairOrders($this->db))->orderItems($order):(($order['shoe_source']??'')==='catalog'?[['variant_id'=>$order['variant_id'],'quantity'=>1]]:[]);
        usort($lines,static fn($a,$b)=>(int)$a['variant_id']<=>(int)$b['variant_id']);
        foreach($lines as $line)$ops->stock($actor,(int)$line['variant_id'],(int)$line['quantity'],$reason,[$kind==='ready'?'ready_order_id':'request_id'=>$order['id']]);
        $ops->query("UPDATE admin_order_work SET stock_state='released',version=version+1 WHERE order_kind=? AND order_id=?",[$kind,$order['id']]);
        $this->deadline($kind,(int)$order['id'],false);
    }
    /** Only call after provider attempts have been closed/reconciled outside this transaction. */
    public function expire(string $kind,int $id): bool {
        $ops=$this->ops();$this->db->beginTransaction();
        try{
            $order=$ops->order($kind,$id,null,true);$work=$ops->work($kind,$order,true);
            $due=$work['reservation_expires_at']??null;
            $expired=$due&&(bool)$ops->query('SELECT reservation_expires_at<=NOW() FROM admin_order_work WHERE order_kind=? AND order_id=?',[$kind,$id])->fetchColumn();
            $unpaid=$kind==='ready'
                ? $order['status']==='awaiting_payment'&&$order['payment_method']!=='cod'
                : $order['status']==='accepted'&&empty($order['payment_verified'])&&($order['payment_method']??'card')!=='cod';
            $hasCollection=$ops->totals($kind,$id)['received']>0;
            $pending=(bool)$ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'",[$kind,$id])->fetchColumn();
            $providerOpen=(new StripeCardPayments($this->db))->active($kind,$id)||(new StripePayments($this->db))->active($kind,$id);
            if(!$expired||$work['stock_state']!=='reserved'||!$unpaid||$hasCollection||$pending||$providerOpen){
                $this->db->commit();return false;
            }
            $this->release($kind,$order,(int)$order['user_id'],'Unpaid reservation expired');
            $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';
            $closing=$kind==='ready'?"cancelled_at=NOW()":"version=version+1";
            $ops->query("UPDATE $table SET status='cancelled',updated_at=NOW(),$closing WHERE id=?",[$id]);
            if($kind==='request')$ops->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'Reservation expired','Payment was not completed within the reservation period. No further payment is due.')",[$id,$order['user_id']]);
            $ops->query("UPDATE admin_order_work SET fulfillment='cancelled' WHERE order_kind=? AND order_id=?",[$kind,$id]);
            $ops->audit((int)$order['user_id'],$kind,$id,'Unpaid reservation expired',null,['reason'=>'Payment was not completed within the reservation period.']);
            $this->db->commit();return true;
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }

    /** Provider failures never release an uncertain payment's reservation. */
    public function reconcileExpired(int $limit=100,?Closure $transport=null): array {
        if(!$this->hasExpiry())throw new DomainException('Apply migration 029 before expiring reservations.');
        $ops=$this->ops();$limit=max(1,min(1000,$limit));$result=['released_or_cancelled'=>0,'retained'=>0];
        $rows=$ops->query("SELECT order_kind,order_id FROM admin_order_work WHERE reservation_expires_at<=NOW() AND stock_state='reserved' ORDER BY reservation_expires_at LIMIT $limit")->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $row){
            $kind=$row['order_kind'];$id=(int)$row['order_id'];$order=$ops->order($kind,$id);$owner=(int)$order['user_id'];
            try{
                $card=new StripeCardPayments($this->db,$transport);$legacy=new StripePayments($this->db,$transport);
                if($attempt=$card->active($kind,$id))$card->close($attempt['id'],$owner);
                if($attempt=$legacy->active($kind,$id))$legacy->close($attempt['id'],$owner);
                $expired=$this->expire($kind,$id);$current=$ops->work($kind,$ops->order($kind,$id));
                $result[$expired||$current['stock_state']==='released'?'released_or_cancelled':'retained']++;
            }catch(DomainException){$result['retained']++;}
        }
        return $result;
    }
}
