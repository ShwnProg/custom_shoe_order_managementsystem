<?php
final class Inventory
{
    public function __construct(private PDO $db) {}
    public static function installed(PDO $db): bool {
        return (bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='inventory_movements'")->fetchColumn();
    }
    public static function record(PDO $db,int $variant,int $before,int $after,?int $actor,string $source,string $reason,array $context=[],?string $key=null): void {
        if(!self::installed($db))return;
        if(!$db->inTransaction())throw new LogicException('Inventory history requires the stock transaction.');
        if($before===$after&&$source!=='initial')return;
        $q=$db->prepare('INSERT INTO inventory_movements(variant_id,actor_id,source,before_quantity,after_quantity,reason,order_kind,order_id,submission_key) VALUES(?,?,?,?,?,?,?,?,?)');
        $kind=isset($context['ready_order'])||isset($context['ready_order_id'])?'ready':(isset($context['request_id'])?'request':null);
        $q->execute([$variant,$actor,$source,$before,$after,$reason,$kind,$context['ready_order']??$context['ready_order_id']??$context['request_id']??null,$key]);
    }
    public function move(int $actor,array $in): int {
        if(!AdminAccess::allowed($this->db,$actor)&&!DeliveryWorkflow::staff($this->db,$actor))throw new DomainException('Administrator access required.');
        if(!self::installed($this->db))throw new DomainException('Apply the inventory migration before adjusting stock.');
        $variant=filter_var($in['variant_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $quantity=filter_var($in['quantity']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99999]]);
        $before=filter_var($in['expected_stock']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        $direction=$in['direction']??'';$key=$in['submission_key']??'';
        $reason=AdminOperations::text($in,'reason',1500,true);
        if(!$variant||!$quantity||$before===false||!in_array($direction,['in','out'],true)||!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Choose a variant, stock movement, and whole quantity.');
        $ops=new AdminOperations($this->db);$this->db->beginTransaction();
        try {
            $row=$ops->query('SELECT v.* FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND v.deleted_at IS NULL AND p.deleted_at IS NULL FOR UPDATE',[$variant])->fetch(PDO::FETCH_ASSOC);
            if(!$row)throw new DomainException('This variant is no longer available.');
            $prior=$ops->query('SELECT * FROM inventory_movements WHERE submission_key=?',[$key])->fetch(PDO::FETCH_ASSOC);
            $delta=$direction==='in'?$quantity:-$quantity;
            if($prior){
                if((int)$prior['actor_id']!==$actor||(int)$prior['variant_id']!==$variant||(int)$prior['after_quantity']-(int)$prior['before_quantity']!==$delta||$prior['reason']!==$reason)throw new DomainException('This form was already used. Reload before recording another movement.');
                $this->db->commit();return (int)$prior['id'];
            }
            if((int)$row['stock_quantity']!==$before)throw new DomainException('Stock changed while you were editing. Review the latest available quantity before trying again.');
            $after=$before+$delta;
            if($after<0)throw new DomainException('Stock out cannot exceed the available quantity.');
            if($after>99999)throw new DomainException('Available stock cannot exceed 99,999 pairs per variant.');
            $ops->query('UPDATE product_variants SET stock_quantity=?,version=version+1 WHERE id=?',[$after,$variant]);
            self::record($this->db,$variant,$before,$after,$actor,'manual',$reason,[],$key);
            $movement=(int)$this->db->lastInsertId();
            $ops->audit($actor,'inventory',$variant,'Stock '.$direction,['quantity'=>$before],['quantity'=>$after,'reason'=>$reason]);
            $this->db->commit();return $movement;
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
