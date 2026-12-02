<?php

/** Card details remain inside Stripe Elements; the application handles only Intent IDs. */
final class StripeCardPayments
{
    public const INSTRUCTIONS = 'Pay securely by card through Stripe in My Orders. Payment is confirmed automatically.';
    private AdminOperations $ops;
    private StripePayments $stripe;
    public function __construct(private PDO $db, ?Closure $transport=null)
    {
        $this->ops=new AdminOperations($db); $this->stripe=new StripePayments($db,$transport);
    }
    public static function installed(PDO $db): bool
    {
        return AdminOperations::enabled($db) && (bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='stripe_card_payments'")->fetchColumn();
    }
    public static function publishableKey(): string
    {
        return PaymentEnvironment::configured(true)?(string)getenv('STRIPE_PUBLISHABLE_KEY'):'';
    }
    public static function available(PDO $db): bool
    {
        return self::installed($db) && PaymentEnvironment::configured() && self::publishableKey()!=='';
    }
    public function active(string $kind,int $id): ?array
    {
        if (!self::installed($this->db)) return null;
        return $this->ops->query("SELECT * FROM stripe_card_payments WHERE order_kind=? AND order_id=? AND state NOT IN ('succeeded','canceled','attention') ORDER BY created_at DESC LIMIT 1",[$kind,$id])->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function attempt(string $id,?int $owner=null): array
    {
        $row=$this->ops->query('SELECT * FROM stripe_card_payments WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
        if (!$row || ($owner!==null && (int)$row['user_id']!==$owner)) throw new DomainException('Payment not found.');
        PaymentEnvironment::check($row);
        return $row;
    }
    public function start(string $kind,int $id,int $owner): array
    {
        if (!self::available($this->db)) throw new DomainException('Card payments are temporarily unavailable.');
        $this->ops->order($kind,$id,$owner);
        if ((new StripePayments($this->db))->active($kind,$id)) throw new DomainException('Close the previous checkout in Payments before starting a new card payment.');
        $prior=$this->active($kind,$id);
        if ($prior && $prior['intent_id']) $this->refresh($prior['id'],$owner);
        $this->db->beginTransaction();
        try {
            $order=$this->ops->order($kind,$id,$owner,true);
            if(DeliveryWorkflow::managed($order)&&($order['payment_method']??'card')==='cod')throw new DomainException('This order uses Cash on Delivery.');
            if((new StripePayments($this->db))->active($kind,$id))throw new DomainException('Close the previous checkout before starting another payment.');
            $work=$this->ops->work($kind,$order,true);
            if (($kind==='request'?$order['status']!=='accepted':$order['status']!=='awaiting_payment') || $work['legacy_verified']) throw new DomainException('This order is not awaiting payment.');
            if ($kind==='ready' && $order['payment_method']!=='card') $this->ops->query("UPDATE ready_pair_orders SET payment_method='card' WHERE id=?",[$id]);
            if ($this->ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND entry_kind='payment' AND status='pending'",[$kind,$id])->fetchColumn()) throw new DomainException('A payment is already awaiting review.');
            $amount=(int)$order['due_centavos']-$this->ops->totals($kind,$id)['received'];
            if ($amount<1) throw new DomainException('This order is already paid.');
            (new OrderReservations($this->db))->ensure($kind,$order,$owner);
            $attempt=$this->active($kind,$id);
            if (!$attempt) {
                $attempt=['id'=>bin2hex(random_bytes(16)),'amount_centavos'=>$amount,'intent_id'=>null,'environment'=>PaymentEnvironment::mode()];
                $this->ops->query('INSERT INTO stripe_card_payments(id,order_kind,order_id,user_id,amount_centavos,environment) VALUES(?,?,?,?,?,?)',[$attempt['id'],$kind,$id,$owner,$amount,$attempt['environment']]);
            }
            PaymentEnvironment::check($attempt);
            if ((int)$attempt['amount_centavos']!==$amount) throw new DomainException('Close the previous payment before paying the updated balance.');
            $this->db->commit();
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
        try {
            $intent=$attempt['intent_id']?$this->stripe->api('GET','payment_intents/'.rawurlencode($attempt['intent_id'])):$this->stripe->api('POST','payment_intents',[
                'amount'=>$amount,'currency'=>'php','payment_method_types'=>['card'],
                'metadata'=>['veltra_card'=>$attempt['id']],'description'=>'VELTRA '.($kind==='ready'?'VP-':'VR-').str_pad((string)$id,5,'0',STR_PAD_LEFT),
            ],'card-'.$attempt['id']);
        } catch (DomainException $e) {
            if (!$attempt['intent_id'] && in_array($e->getCode(),[400,401,403,404,422],true)) $this->ops->query("UPDATE stripe_card_payments SET state='canceled' WHERE id=? AND intent_id IS NULL",[$attempt['id']]);
            throw $e;
        }
        $this->validate($attempt,$intent);
        $this->ops->query('UPDATE stripe_card_payments SET intent_id=? WHERE id=? AND intent_id IS NULL',[$intent['id'],$attempt['id']]);
        $state=$this->settle($attempt['id'],$intent);
        if (in_array($state,['succeeded','canceled','attention'],true)) throw new DomainException($state==='succeeded'?'Payment already confirmed.':'This payment is closed. Reload the order to continue.');
        if (!is_string($intent['client_secret']??null)) throw new DomainException('Card payment could not be prepared. Retry safely.');
        return ['client_secret'=>$intent['client_secret'],'return_url'=>$this->stripe->baseUrl().'/controllers/card_payment.php?action=return&attempt='.$attempt['id'],
            'order_url'=>app_url('views/customer/orders.php').'?'.($kind==='ready'?'ready':'request').'='.$id,'attempt'=>$attempt['id']];
    }
    private function validate(array $attempt,array $intent): void
    {
        PaymentEnvironment::check($attempt);
        if (($intent['livemode']??null)!==PaymentEnvironment::live() || ($intent['currency']??'')!=='php' || (int)($intent['amount']??0)!==(int)$attempt['amount_centavos']
            || ($intent['metadata']['veltra_card']??'')!==$attempt['id'] || !preg_match('/^pi_[A-Za-z0-9]+$/D',(string)($intent['id']??''))
            || (!empty($attempt['intent_id']) && $attempt['intent_id']!==$intent['id'])) throw new DomainException('Card payment details do not match this order.');
    }
    public function refresh(string $id,?int $owner=null): string
    {
        $attempt=$this->attempt($id,$owner);
        if (in_array($attempt['state'],['succeeded','attention'],true)) return $attempt['state'];
        if (!$attempt['intent_id']) throw new DomainException('Payment preparation was interrupted. Retry card payment to recover it safely.');
        return $this->settle($id,$this->stripe->api('GET','payment_intents/'.rawurlencode($attempt['intent_id'])));
    }
    private function settle(string $id,array $intent): string
    {
        $initial=$this->attempt($id); $this->validate($initial,$intent);
        $this->db->beginTransaction();
        try {
            $kind=$initial['order_kind']; $orderId=(int)$initial['order_id']; $owner=(int)$initial['user_id'];
            $order=$this->ops->order($kind,$orderId,null,true);
            $attempt=$this->ops->query('SELECT * FROM stripe_card_payments WHERE id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);
            if (in_array($attempt['state'],['succeeded','attention'],true)) { $this->db->commit(); return $attempt['state']; }
            $this->validate($attempt,$intent);
            $state=(string)($intent['status']??'');
            if (!in_array($state,['requires_payment_method','requires_confirmation','requires_action','processing','requires_capture','succeeded','canceled'],true)) throw new DomainException('Unrecognized card payment status.');
            if ($state==='succeeded') {
                if ((int)($intent['amount_received']??0)!==(int)$attempt['amount_centavos']) throw new DomainException('The received card amount does not match the order.');
                $balance=(int)$order['due_centavos']-$this->ops->totals($kind,$orderId)['received'];
                $credit=($kind==='ready'?$order['status']==='awaiting_payment':$order['status']==='accepted') && $balance===(int)$attempt['amount_centavos'];
                if ($credit) { try { (new OrderReservations($this->db))->ensure($kind,$order,$owner); } catch (DomainException) { $credit=false; } }
                $this->ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,reference,reference_key,status,payment_date,submitted_by,verified_at,reason,submission_key) VALUES(?,?,'payment',?,'card',?,?,?,CURRENT_DATE(),?,IF(?=1,NOW(),NULL),?,?)",[
                    $kind,$orderId,$attempt['amount_centavos'],$intent['id'],hash('sha256','stripe-card:'.$intent['id']),$credit?'verified':'pending',$owner,(int)$credit,
                    $credit?'Card payment confirmed automatically by Stripe.':'Card payment requires admin reconciliation.',$id]);
                if ($credit) {
                    (new OrderReservations($this->db))->deadline($kind,$orderId,false);
                    if ($kind==='ready') $this->ops->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?",[$orderId]);
                    else $this->ops->query('UPDATE custom_design_requests SET payment_verified=1,version=version+1 WHERE id=?',[$orderId]);
                }
                $this->ops->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$kind,$orderId]);
                $this->ops->audit($owner,$kind,$orderId,$credit?'Card payment confirmed':'Card payment needs reconciliation',null,['intent'=>$intent['id'],'test_mode'=>!PaymentEnvironment::live(),'centavos'=>(int)$attempt['amount_centavos']]);
                if (!$credit) $state='attention';
            }
            $this->ops->query('UPDATE stripe_card_payments SET state=? WHERE id=?',[$state,$id]);
            if ($state==='canceled' && $this->ops->totals($kind,$orderId)['received']===0 && ($kind==='ready'?$order['status']==='awaiting_payment':$order['status']==='accepted') && !(new StripePayments($this->db))->active($kind,$orderId) && !$this->active($kind,$orderId)) (new OrderReservations($this->db))->release($kind,$order,$owner,'Closed unpaid card payment');
            $this->db->commit(); return $state;
        } catch (Throwable $e) { $this->db->rollBack(); throw $e; }
    }
    public function close(string $id,int $owner): string
    {
        $attempt=$this->attempt($id,$owner);
        if (!$attempt['intent_id']) { $this->start($attempt['order_kind'],(int)$attempt['order_id'],$owner); $attempt=$this->attempt($id,$owner); }
        $state=$this->refresh($id,$owner);
        if (in_array($state,['succeeded','attention','canceled'],true)) return $state;
        try { $intent=$this->stripe->api('POST','payment_intents/'.rawurlencode($attempt['intent_id']).'/cancel'); }
        catch (DomainException $e) { $state=$this->refresh($id,$owner); if (!in_array($state,['succeeded','canceled','attention'],true)) throw $e; return $state; }
        return $this->settle($id,$intent);
    }
    public function handleEvent(array $event): void
    {
        if (!in_array($event['type']??'',['payment_intent.succeeded','payment_intent.payment_failed','payment_intent.canceled','payment_intent.processing'],true)) return;
        $intent=$event['data']['object']??[]; $id=$intent['metadata']['veltra_card']??'';
        if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) return;
        $attempt=$this->attempt($id);
        $remote=$this->stripe->api('GET','payment_intents/'.rawurlencode((string)($intent['id']??''))); $this->validate($attempt,$remote);
        if (!$attempt['intent_id']) $this->ops->query('UPDATE stripe_card_payments SET intent_id=? WHERE id=? AND intent_id IS NULL',[$remote['id'],$id]);
        $this->settle($id,$remote);
    }
}
