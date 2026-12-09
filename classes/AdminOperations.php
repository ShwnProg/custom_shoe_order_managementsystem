<?php

/** Shared operational records supplement, rather than replace, the existing orders. */
final class AdminOperations
{
    public const QC = ['design'=>'Design matches approval','size'=>'Size and pair match','finish'=>'Finish and construction checked','clean'=>'Clean and ready for handover'];
    public function __construct(public PDO $db) {}
    public static function enabled(PDO $db): bool
    {
        static $known=[]; $key=spl_object_id($db);
        return $known[$key] ??= (bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='admin_order_work'")->fetchColumn();
    }
    public function query(string $sql,array $args=[]): PDOStatement { $s=$this->db->prepare($sql);$s->execute($args);return $s; }
    public function can(int $actor,string $cap): bool
    {
        if($cap==='inventory'&&DeliveryWorkflow::staff($this->db,$actor))return true;
        return in_array($cap,['full','review','payments','production','inventory'],true)&&AdminAccess::allowed($this->db,$actor);
    }
    public function require(int $actor,string $cap): void { if(!$this->can($actor,$cap))throw new DomainException('You do not have permission for this action.'); }
    public static function money(mixed $input): int
    {
        if(!is_string($input)||!preg_match('/^(0|[1-9]\d{0,7})(?:\.(\d{1,2}))?$/D',$input,$m))throw new DomainException('Enter a valid amount with up to two decimal places.');
        return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
    }
    public static function text(array $in,string $key,int $max=1500,bool $required=false): string
    {
        $v=is_string($in[$key]??null)?trim($in[$key]):'';
        if(mb_strlen($v)>$max||($required&&$v===''))throw new DomainException('Enter a valid '.str_replace('_',' ',$key).'.');return $v;
    }
    public function order(string $kind,int $id,?int $owner=null,bool $lock=false): array
    {
        if(!in_array($kind,['request','ready'],true)||$id<1)throw new DomainException('Order not found.');
        $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';
        $r=$this->query("SELECT * FROM $table WHERE id=?".($lock?' FOR UPDATE':''),[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$r||($owner!==null&&(int)$r['user_id']!==$owner))throw new DomainException('Order not found.');
        $r['due_centavos']=$kind==='ready'?(int)$r['total_centavos']:$this->query('SELECT customization_centavos+shoe_centavos+delivery_centavos FROM custom_request_quotes WHERE request_id=?',[$id])->fetchColumn();
        return $r;
    }
    public function work(string $kind,array $order,bool $create=false): array
    {
        $legacy=$kind==='request'?!empty($order['payment_verified']):$order['status']==='paid';
        $stock=$kind==='ready'?($order['status']==='cod_pending'?'reserved':($order['status']==='awaiting_payment'?'none':'unknown')):'none';
        if($create)$this->query('INSERT IGNORE INTO admin_order_work(order_kind,order_id,stock_state,legacy_verified) VALUES(?,?,?,?)',[$kind,$order['id'],$stock,(int)$legacy]);
        return $this->query('SELECT * FROM admin_order_work WHERE order_kind=? AND order_id=?',[$kind,$order['id']])->fetch(PDO::FETCH_ASSOC)
            ?:['version'=>1,'fulfillment'=>'unconfirmed','stock_state'=>$stock,'legacy_verified'=>$legacy,'assignee'=>null,'assigned_at'=>null,'due_date'=>null,'internal_notes'=>'','receipt_notes'=>'','qc_state'=>'pending','qc_checks'=>'[]','qc_notes'=>'','courier'=>'','tracking'=>'','confirmed_at'=>null,'delivered_at'=>null];
    }
    public function totals(string $kind,int $id): array
    {
        $r=$this->query("SELECT COALESCE(SUM(CASE WHEN entry_kind='payment' AND status='verified' THEN amount_centavos ELSE 0 END),0) AS received,
          COALESCE(SUM(CASE WHEN entry_kind='refund' AND status='verified' THEN amount_centavos ELSE 0 END),0) AS refunded,
          COALESCE(SUM(CASE WHEN entry_kind='refund' AND status='pending' THEN amount_centavos ELSE 0 END),0) AS refund_pending FROM admin_payments WHERE order_kind=? AND order_id=?",[$kind,$id])->fetch(PDO::FETCH_ASSOC);
        return array_map('intval',$r);
    }
    public function audit(int $actor,string $kind,int $id,string $action,mixed $before=null,mixed $after=null): void
    {
        $this->query('INSERT INTO admin_audit(actor_id,order_kind,order_id,action,before_data,after_data) VALUES(?,?,?,?,?,?)',[$actor,$kind,$id,$action,json_encode($before),json_encode($after)]);
        if(in_array($kind,['request','ready'],true)){
            $event=(string)$this->db->lastInsertId();$owner=(int)$this->order($kind,$id)['user_id'];
            $users=$this->query("SELECT user_id FROM users WHERE role='admin' OR user_id=?",[$owner])->fetchAll(PDO::FETCH_COLUMN);
            foreach($users as $user){
                if((int)$user!==$owner&&!($this->can((int)$user,'review')||$this->can((int)$user,'payments')||$this->can((int)$user,'production')))continue;
                if((int)$user===$owner&&in_array($action,['work save','work notes','reassign','qc fail','rework'],true))continue;
                $refundId=is_array($after)?(int)($after['refund_request']??0):0;
                $this->query('INSERT IGNORE INTO admin_notifications(user_id,event_key,order_kind,order_id,message) VALUES(?,?,?,?,?)',[$user,'audit:'.$event,$refundId&&(int)$user!==$owner?'refund':$kind,$refundId&&(int)$user!==$owner?$refundId:$id,mb_substr($action.' / '.($kind==='ready'?'Ready-to-wear order':'Customization').' #'.$id,0,250)]);
            }
        }
    }
    public function proof(?array $file): ?array
    {
        if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)return null;
        if(($file['error']??null)!==UPLOAD_ERR_OK||($file['size']??0)>2*1024*1024||!is_uploaded_file($file['tmp_name']??''))throw new DomainException('Use a payment image up to 2 MB.');
        $info=@getimagesize($file['tmp_name']);if(!$info||!in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)||$info[0]>6000||$info[1]>6000)throw new DomainException('Use a JPG, PNG or WebP payment image.');
        return ['mime'=>$info['mime'],'content'=>file_get_contents($file['tmp_name'])];
    }
    public function act(string $kind,int $id,int $actor,bool $admin,string $action,array $in,?array $proof=null): void
    {
        $this->db->beginTransaction();
        try{
            $order=$this->order($kind,$id,$admin?null:$actor,true);$work=$this->work($kind,$order,true);
            if(RefundRequests::blocked($this->db,$kind,$id)&&!in_array($action,['payment_verify','payment_reject','work_save'],true))throw new DomainException('Resolve the active return/refund request before changing this order.');
            if(!$admin&&$action==='cancel'&&$this->totals($kind,$id)['received']>0&&RefundRequests::installed($this->db))throw new DomainException(($order['payment_method']??'card')==='card'?'Use Cancel & request refund for a paid order.':'This order has recorded collections. Contact VELTRA for cancellation/refund review.');
            $rules=OrderManagement::rules($kind,$order,$work,$this->totals($kind,$id)['received']);
            if(in_array($action,['payment_entry','payment_verify','cod_collect','refund_record','payment_reconcile','cancel','reject','switch_payment_method'],true))StripePayments::guardManual($this->db,$kind,$id);
            if($admin&&!AdminAccess::allowed($this->db,$actor))throw new DomainException('Administrator access required.');
            if(in_array($action,['payment_entry','cod_collect','refund_record','payment_reconcile'],true)&&preg_match('/^[a-f0-9]{32}$/D',(string)($in['submission_key']??''))&&($priorEntry=$this->query('SELECT * FROM admin_payments WHERE submission_key=?',[$in['submission_key']])->fetch(PDO::FETCH_ASSOC))){if($priorEntry['order_kind']!==$kind||(int)$priorEntry['order_id']!==$id||(int)$priorEntry['submitted_by']!==$actor)throw new DomainException('This submission key belongs to another operation.');if((int)$priorEntry['amount_centavos']!==self::money($in['amount']??null)||$priorEntry['entry_kind']!==($action==='refund_record'?'refund':($in['entry_kind']??'payment')))throw new DomainException('This form was already used for a different amount or entry.');$this->db->commit();return;}
            if((string)$work['version']!==($in['work_version']??null))throw new DomainException('This order changed. Reload before continuing.');
            if(DeliveryWorkflow::managed($order)&&!in_array($action,['payment_entry','payment_verify','payment_reject','refund_record','payment_reconcile','cancel','reject','quote_amend','switch_payment_method'],true))throw new DomainException('Use the assigned delivery workflow.');
            if(DeliveryWorkflow::managed($order)&&in_array($action,['payment_entry','payment_reconcile'],true))throw new DomainException('Use Stripe for Card payments or the COD collection report for cash.');
            $before=$work;
            if(in_array($action,['cod_collect','refund_record','payment_reconcile'],true)){
                $this->require($actor,'payments');
                if(($in['external_completed']??'')!=='1')throw new DomainException('Confirm that the collection or refund actually completed. This form does not transfer money.');
                self::text($in,'reason',1500,true);
                if($action==='cod_collect'){
                    if($kind!=='ready'||$order['payment_method']!=='cod'||$order['fulfillment']!=='delivery'||$work['fulfillment']!=='shipped')throw new DomainException('Record COD collection after shipping an eligible delivery order.');
                    $in['method']='cod';$in['entry_kind']='payment';
                }elseif($action==='refund_record'){
                    $in['entry_kind']='refund';self::text($in,'reference',120,true);
                }else{
                    $in['entry_kind']='payment';self::text($in,'reference',120,true);
                }
                $this->entry($kind,$order,$actor,true,$in,$proof);
                $paymentId=(int)$this->db->lastInsertId();
                $this->verify($kind,$order,$actor,array_replace($in,['payment_id'=>(string)$paymentId,'refund_date'=>$in['payment_date']??'','refund_method'=>$in['method']??'','refund_reference'=>$in['reference']??'']),true);
            }elseif($action==='payment_entry')$this->entry($kind,$order,$actor,$admin,$in,$proof);
            elseif(in_array($action,['payment_verify','payment_reject'],true)){
                $this->require($actor,'payments');$this->verify($kind,$order,$actor,$in,$action==='payment_verify');
            }elseif(in_array($action,['cancel','reject'],true)){
                if($action==='reject'&&(!$admin||$kind!=='request'||$order['shoe_source']==='studio'||!in_array($order['status'],['under_review','changes_requested','quoted'],true)))throw new DomainException('Only an unaccepted reference request can be rejected.');
                if($admin)$this->require($actor,'review');
                $this->cancel($kind,$order,$work,['_actor'=>$actor]+$in,$admin);
                if($action==='reject')$this->query("UPDATE custom_design_requests SET status='rejected' WHERE id=?",[$id]);
            }elseif($action==='switch_payment_method'){
                $this->switchPaymentMethod($kind,$order,$work,$actor,$admin,$in);
            }elseif($admin&&$action==='quote_amend'){
                if($kind==='request'&&$order['shoe_source']==='studio')throw new DomainException('3D order prices are confirmed at checkout and cannot be manually quoted.');
                $this->require($actor,'review');if($kind!=='request'||!in_array($order['status'],['quoted','declined'],true))throw new DomainException('Only an unaccepted quote can be withdrawn.');
                $reason=self::text($in,'reason',1500,true);$quote=$this->query('SELECT * FROM custom_request_quotes WHERE request_id=?',[$id])->fetch(PDO::FETCH_ASSOC);
                $this->audit($actor,$kind,$id,'Unaccepted quote withdrawn',$quote,['reason'=>$reason]);
                $this->query("UPDATE custom_design_requests SET status='under_review',version=version+1 WHERE id=?",[$id]);
                $this->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'Quote withdrawn for revision',?)",[$id,$actor,$reason]);
            }elseif($admin&&$action==='work_save'){
                $this->require($actor,'production');
                if(!$rules['workEditable'])throw new DomainException('Workshop details can only be edited for active, placed orders.');
                if(!$rules['own']&&trim((string)($in['receipt_notes']??''))!=='')throw new DomainException('Shoe receipt and inspection notes apply only to customer-owned shoes.');
                $due=self::text($in,'due_date',10);if($due!==''&&!self::validDate($due))throw new DomainException('Enter a valid target date.');
                if(array_key_exists('assignee',$in))throw new DomainException('Use the delivery workflow to assign Staff for current orders. Historical workshop forms do not change assignments.');
                $this->query('UPDATE admin_order_work SET due_date=?,internal_notes=?,receipt_notes=? WHERE order_kind=? AND order_id=?',[$due?:null,self::text($in,'internal_notes',3000),$rules['own']?self::text($in,'receipt_notes',3000):($work['receipt_notes']??''),$kind,$id]);
            }elseif($admin&&in_array($action,['qc_pass','qc_fail','rework'],true)){
                $this->require($actor,'production');if($kind!=='request'||$order['status']!=='quality_check')throw new DomainException('This order is not in quality control.');
                $notes=self::text($in,'qc_notes',1500,true);$checks=$in['checks']??[];
                if(!is_array($checks)||array_diff($checks,array_keys(self::QC)))throw new DomainException('Choose valid QC checks.');
                if($action==='qc_pass'&&count(array_unique($checks))!==count(self::QC))throw new DomainException('Complete every QC check before passing.');
                if($action==='rework'&&$work['qc_state']!=='fail')throw new DomainException('Record a failed QC inspection before rework.');
                $this->query('UPDATE admin_order_work SET qc_state=?,qc_checks=?,qc_notes=? WHERE order_kind=? AND order_id=?',[$action==='qc_pass'?'pass':($action==='qc_fail'?'fail':'pending'),json_encode($checks),$notes,$kind,$id]);
                if($action==='rework')$this->query("UPDATE custom_design_requests SET status='in_production',version=version+1 WHERE id=?",[$id]);
            }elseif($admin&&$action==='ready_stage'){
                $this->require($actor,'production');if($kind!=='ready'||$order['status']==='cancelled')throw new DomainException('This order is unavailable for fulfillment.');
                $next=self::text($in,'stage',24);$allowed=['unconfirmed'=>['confirmed'],'confirmed'=>['packing'],'packing'=>['shipped','pickup'],'shipped'=>['completed'],'pickup'=>['completed']];
                if($rules['nextReady']===null)throw new DomainException($rules['next']);
                if($next!==$rules['nextReady'])throw new DomainException('Use the next stage and fulfillment method selected for this order.');
                if(!in_array($next,$allowed[$work['fulfillment']]??[],true))throw new DomainException('That fulfillment transition is unavailable.');
                if($next==='confirmed'){
                    if($order['payment_method']!=='cod'&&$this->totals($kind,$id)['received']<(int)$order['due_centavos'])throw new DomainException('Verify the full payment before confirming a prepaid order.');
                    $this->reserve($order,$work,$in,$actor);
                }
                if($next==='shipped'&&$order['fulfillment']!=='delivery'||$next==='pickup'&&$order['fulfillment']!=='pickup')throw new DomainException('Use the fulfillment method selected by the customer.');
                if($next==='completed'&&$this->totals($kind,$id)['received']<(int)$order['due_centavos'])throw new DomainException('Record and verify collection before completing the order.');
                $courier=self::text($in,'courier',100,$next==='shipped');$tracking=self::text($in,'tracking',160,$next==='shipped');
                $this->query('UPDATE admin_order_work SET fulfillment=?,courier=?,tracking=? WHERE order_kind=? AND order_id=?',[$next,$courier?:$work['courier'],$tracking?:$work['tracking'],$kind,$id]);
            }else throw new DomainException('This action is unavailable.');
            $this->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$kind,$id]);
            $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';$this->query("UPDATE $table SET updated_at=NOW() WHERE id=?",[$id]);
            $actionLabel=['cod_collect'=>'COD collection recorded','refund_record'=>'Completed external refund recorded','payment_reconcile'=>'External payment reconciled','switch_payment_method'=>'Payment method changed'][$action]??str_replace('_',' ',$action);
            $this->audit($actor,$kind,$id,$actionLabel,$before,$this->work($kind,$order));
            if($action==='payment_verify'&&($payout=$this->query("SELECT id FROM admin_payments WHERE id=? AND order_kind=? AND order_id=? AND method='cod' AND entry_kind='payment' AND status='verified'",[$in['payment_id']??0,$kind,$id])->fetchColumn()))(new DeliveryWorkflow($this->db))->notifyCompletionReady($kind,$id,(int)$payout);
            $this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
    public static function validDate(string $date): bool { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d&&$d->format('Y-m-d')===$date; }
    /** Stock and its audit movement commit in the same order transaction. */
    public function stock(int $actor,int $variant,int $delta,string $reason,array $context=[]): void
    {
        if(!$this->db->inTransaction())throw new LogicException('Stock changes require a transaction.');
        $before=$this->query('SELECT stock_quantity FROM product_variants WHERE id=? FOR UPDATE',[$variant])->fetchColumn();
        if($before===false||(int)$before+$delta<0)throw new DomainException('Insufficient stock. Resolve availability before fulfillment.');
        $this->query('UPDATE product_variants SET stock_quantity=stock_quantity+? WHERE id=?',[$delta,$variant]);
        Inventory::record($this->db,$variant,(int)$before,(int)$before+$delta,$actor,'order',$reason,$context);
        $this->audit($actor,'inventory',$variant,$reason,['quantity'=>(int)$before],['quantity'=>(int)$before+$delta]+$context);
    }
    private function entry(string $kind,array $order,int $actor,bool $admin,array $in,?array $proof): void
    {
        if (!$admin) throw new DomainException('Pay by card from your order details. Cash on Delivery is available for delivery orders.');
        if(!in_array($in['entry_kind']??'payment',['payment','refund'],true))throw new DomainException('Choose an available entry type.');
        $refund=($in['entry_kind']??'payment')==='refund';if($admin)$this->require($actor,'payments');elseif($refund)throw new DomainException('Only Admin can record a refund request.');
        if($refund&&RefundRequests::blocked($this->db,$kind,(int)$order['id']))throw new DomainException('Handle this refund from Returns & Refunds to avoid duplicate payouts.');
        if($refund&&!in_array($order['status'],['cancelled','rejected','completed'],true)&&$this->work($kind,$order)['fulfillment']!=='completed')throw new DomainException('Refunds require a cancelled or completed order and a recorded reason.');
        if(!$order['due_centavos']||in_array($order['status'],['under_review','changes_requested','quoted','declined'],true))throw new DomainException($kind==='request'&&$order['shoe_source']==='studio'?'The customer must complete 3D checkout before payment can be recorded.':'The customer must accept the quote before payment can be recorded.');
        if(!$refund&&in_array($order['status'],['cancelled','rejected'],true))throw new DomainException('This order is closed. New payments cannot be recorded.');
        $amount=self::money($in['amount']??null);$t=$this->totals($kind,(int)$order['id']);
        if($amount<1||($refund&&$amount>$t['received']-$t['refunded']-$t['refund_pending']))throw new DomainException('Enter a valid amount within the refundable balance.');
        if(!$refund&&$amount>(int)$order['due_centavos']-$t['received'])throw new DomainException('This payment exceeds the outstanding balance.');
        $method=self::text($in,'method',40,true);if(!in_array($method,['cash','cod','gcash','card','bank'],true))throw new DomainException('Choose an available payment method.');
        if(!$refund&&$method==='cod'&&($order['payment_method']??'card')!=='cod')throw new DomainException('COD collection applies only to ready-to-wear cash-on-delivery orders.');
        $ref=self::text($in,'reference',120,!$refund&&!in_array($method,['cash','cod'],true));
        $date=$refund?null:self::text($in,'payment_date',10,true);if(!$refund&&(!self::validDate($date)||$date>date('Y-m-d')))throw new DomainException('Choose a valid payment date, not a future date.');
        $key=$in['submission_key']??'';if(!is_string($key)||!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Reopen the payment form.');
        $hash=$ref!==''?hash('sha256',($refund?'refund':'payment').':'.$method.':'.mb_strtolower(preg_replace('/\s+/u','',$ref))):null;
        try{$this->query('INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,reference,reference_key,payment_date,submitted_by,reason,proof_mime,proof,submission_key) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',[$kind,$order['id'],$refund?'refund':'payment',$amount,$method,$ref,$hash,$date,$actor,self::text($in,'reason',1500,$refund),$proof['mime']??null,$proof['content']??null,$key]);}
        catch(PDOException $e){if($e->getCode()==='23000')throw new DomainException('That payment reference was already submitted.');throw $e;}
    }
    /** Review only a pending COD collection on an assigned, delivered order. */
    public function reviewAssignedCod(string $kind,int $id,int $actor,array $in,bool $accept): void
    {
        $this->db->beginTransaction();
        try{
            $order=$this->order($kind,$id,null,true);$work=$this->work($kind,$order,true);
            $admin=AdminAccess::allowed($this->db,$actor);
            if(!$admin&&(!DeliveryWorkflow::staff($this->db,$actor)||(int)$work['assignee']!==$actor))throw new DomainException('This order is not assigned to you.');
            if(DeliveryWorkflow::paused($work)||RefundRequests::blocked($this->db,$kind,$id))throw new DomainException('Resolve the issue or return request before reviewing this COD collection.');
            if(!DeliveryWorkflow::managed($order)||($order['payment_method']??'card')!=='cod'||$work['fulfillment']!=='delivered'||empty($work['delivered_at'])||in_array($order['status'],['cancelled','rejected'],true))throw new DomainException('Verify COD only after the order has been delivered.');
            if((string)$work['version']!==($in['work_version']??null))throw new DomainException('This order changed. Reload before continuing.');
            $payment=$this->query("SELECT * FROM admin_payments WHERE id=? AND order_kind=? AND order_id=? FOR UPDATE",[(int)($in['payment_id']??0),$kind,$id])->fetch(PDO::FETCH_ASSOC);
            if(!$payment||$payment['entry_kind']!=='payment'||$payment['method']!=='cod'||$payment['status']!=='pending')throw new DomainException('Choose a pending COD collection for this order.');
            StripePayments::guardManual($this->db,$kind,$id);
            self::text($in,'reason',1500,true);
            if($accept&&($in['received_confirmed']??'')!=='1')throw new DomainException('Confirm that the COD money was actually received.');
            $this->verify($kind,$order,$actor,$in,$accept);
            $this->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$kind,$id]);
            $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';$this->query("UPDATE $table SET updated_at=NOW() WHERE id=?",[$id]);
            $executionMode = $admin ? ($work['assignee'] ? 'admin_backup' : 'admin_handled') : 'assigned_staff';
            $prefix = $admin ? ($work['assignee'] ? 'Admin backup: ' : 'Admin handled: ') : '';
            $this->audit($actor,$kind,$id,$prefix.'COD collection '.($accept?'verified':'rejected'),$payment,['payment_id'=>(int)$payment['id'],'reason'=>$in['reason'],'execution_mode'=>$executionMode]);
            if($accept)(new DeliveryWorkflow($this->db))->notifyCompletionReady($kind,$id,(int)$payment['id']);
            $this->db->commit();
        }catch(Throwable $error){$this->db->rollBack();throw $error;}
    }
    private function verify(string $kind,array $order,int $actor,array $in,bool $accept): void
    {
        $p=$this->query('SELECT * FROM admin_payments WHERE id=? AND order_kind=? AND order_id=? FOR UPDATE',[(int)($in['payment_id']??0),$kind,$order['id']])->fetch(PDO::FETCH_ASSOC);
        if(!$p||$p['status']!=='pending')throw new DomainException('This payment entry was already reviewed.');
        if(RefundRequests::installed($this->db)&&$this->query('SELECT 1 FROM refund_requests WHERE payment_id=?',[$p['id']])->fetchColumn())throw new DomainException('Handle this refund from Returns & Refunds.');
        $t=$this->totals($kind,(int)$order['id']);
        $gatewayException=false;
        if($p['entry_kind']==='payment'&&$p['method']==='card'){
            foreach(['stripe_card_payments','stripe_demo_checkouts'] as $attemptTable){
                $available=$attemptTable==='stripe_card_payments'?StripeCardPayments::installed($this->db):StripePayments::installed($this->db);
                if($available&&$this->query("SELECT 1 FROM $attemptTable WHERE id=? AND order_kind=? AND order_id=? AND state='attention' AND amount_centavos=?",[$p['submission_key'],$kind,$order['id'],$p['amount_centavos']])->fetchColumn())$gatewayException=true;
            }
        }
        if($accept&&$p['entry_kind']==='payment'&&!$gatewayException&&(in_array($order['status'],['cancelled','rejected'],true)||$t['received']+(int)$p['amount_centavos']>(int)$order['due_centavos']))throw new DomainException('This payment cannot be credited to the current balance.');
        if(!$accept&&$gatewayException)throw new DomainException('Stripe confirmed this collection. Reconcile it; record any completed refund separately.');
        if($accept&&$gatewayException)self::text($in,'reason',1500,true);
        if($accept&&$p['entry_kind']==='refund'&&(int)$p['amount_centavos']>$t['received']-$t['refunded'])throw new DomainException('The refund exceeds verified collections.');
        $reason=self::text($in,'reason',1500,!$accept||$p['entry_kind']==='refund');
        if($accept&&$p['entry_kind']==='refund'){
            $date=self::text($in,'refund_date',10,true);$method=self::text($in,'refund_method',40,true);$ref=self::text($in,'refund_reference',120,!in_array($method,['cash','cod'],true));
            if(!self::validDate($date)||$date>date('Y-m-d')||!in_array($method,['cash','cod','bank','gcash','card'],true))throw new DomainException('Enter the actual refund method, date and reference.');
            $hash=$ref!==''?hash('sha256','refund:'.$method.':'.mb_strtolower(preg_replace('/\s+/u','',$ref))):null;
            try{$this->query('UPDATE admin_payments SET payment_date=?,method=?,reference=?,reference_key=? WHERE id=?',[$date,$method,$ref,$hash,$p['id']]);}catch(PDOException $e){if($e->getCode()==='23000')throw new DomainException('That completed refund reference is already recorded.');throw $e;}
        }
        $this->query('UPDATE admin_payments SET status=?,verified_by=?,verified_at=NOW(),reason=?,reference_key=IF(?=1,reference_key,NULL) WHERE id=?',[$accept?'verified':'rejected',$actor,$reason,(int)$accept,$p['id']]);
        $t=$this->totals($kind,(int)$order['id']);
        if($accept&&$p['entry_kind']==='payment'&&!in_array($order['status'],['cancelled','rejected'],true)){
            if($kind==='request'||$order['status']==='awaiting_payment')(new OrderReservations($this->db))->ensure($kind,$order,$actor);
            if($t['received']>=(int)$order['due_centavos'])(new OrderReservations($this->db))->deadline($kind,(int)$order['id'],false);
        }
        if($t['received']>=(int)$order['due_centavos']&&!in_array($order['status'],['cancelled','rejected'],true)){
            if($kind==='request')$this->query('UPDATE custom_design_requests SET payment_verified=1,version=version+1 WHERE id=?',[$order['id']]);
            else $this->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?",[$order['id']]);
        }
    }
    private function reserve(array $order,array $work,array $in,int $actor): void
    {
        if($work['stock_state']==='unknown'){
            if(($in['stock_reconciliation']??'')!=='already_reserved')throw new DomainException('Historical stock is unknown. Confirm an existing reservation with a reconciliation reason, or adjust inventory first.');
            self::text($in,'reason',1500,true);
        }elseif($work['stock_state']==='none'){
            foreach((new ReadyPairOrders($this->db))->orderItems($order) as $line)$this->stock($actor,(int)$line['variant_id'],-(int)$line['quantity'],'Ready-to-wear reservation',['ready_order_id'=>$order['id']]);
        }elseif($work['stock_state']!=='reserved')throw new DomainException('This stock reservation is unavailable.');
        $this->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind='ready' AND order_id=?",[$order['id']]);
    }
    private function cancel(string $kind,array $order,array $work,array $in,bool $admin): void
    {
        $reason=self::text($in,'reason',1500,true);
        if($order['status']==='cancelled')throw new DomainException('This order was already cancelled.');
        if($kind==='ready'&&$work['stock_state']==='unknown')throw new DomainException('Reconcile this historical stock reservation before cancellation.');
        if($work['legacy_verified']&&$this->totals($kind,(int)$order['id'])['received']===0)throw new DomainException('Record the actual historical collection before cancelling an order with an unquantified verified-payment flag.');
        $allowed=$kind==='request'?['under_review','changes_requested','quoted','declined','accepted']:['awaiting_payment','cod_pending','paid'];
        if($admin&&DeliveryWorkflow::managed($order))$allowed=array_merge($allowed,['in_production','quality_check']);
        $stages=$admin&&DeliveryWorkflow::managed($order)?['unconfirmed','confirmed','production','quality_check','packing']:['unconfirmed','confirmed','packing'];
        $returned=$admin&&DeliveryWorkflow::managed($order)&&($work['exception_status']??'')==='returned'&&!empty($work['return_received_at']);
        if($returned){$allowed[]='shipped';$stages=array_merge($stages,['shipped','delivered']);}
        if(!in_array($order['status'],$allowed,true)||!in_array($work['fulfillment'],$stages,true))throw new DomainException('This order has progressed too far for cancellation.');
        if(!$admin&&((!DeliveryWorkflow::managed($order)&&$order['status']==='accepted')||(!DeliveryWorkflow::managed($order)&&$order['status']==='paid')||$work['fulfillment']!=='unconfirmed'))throw new DomainException('Contact VELTRA to request cancellation at this stage.');
        $shoeReturn='';
        if($kind==='request'&&$order['shoe_source']==='own'&&!empty($order['shoes_received'])){
            $shoeReturn=self::text($in,'return_details',1500,true);
            $this->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'Shoe return arrangements',?)",[$order['id'],$in['_actor'],$shoeReturn]);
        }
        if($returned&&$work['stock_state']==='reserved')$this->query("UPDATE admin_order_work SET stock_state='consumed' WHERE order_kind=? AND order_id=?",[$kind,$order['id']]);
        if($kind==='request'){
            if($order['shoe_source']==='catalog'&&$order['status']==='accepted'&&$work['stock_state']==='none')$this->query("UPDATE admin_order_work SET stock_state='reserved' WHERE order_kind='request' AND order_id=?",[$order['id']]);
            (new OrderReservations($this->db))->release($kind,$order,(int)$in['_actor'],'Cancelled customization reservation');
            $this->query("UPDATE custom_design_requests SET status='cancelled',version=version+1 WHERE id=?",[$order['id']]);
        }else{
            (new OrderReservations($this->db))->release($kind,$order,(int)$in['_actor'],'Cancelled ready-to-wear reservation');
            $this->query("UPDATE ready_pair_orders SET status='cancelled',cancelled_at=NOW() WHERE id=?",[$order['id']]);
        }
        $this->query("UPDATE admin_order_work SET fulfillment='cancelled',stock_state=IF(stock_state='consumed','consumed','released'),internal_notes=CONCAT(COALESCE(internal_notes,''),?) WHERE order_kind=? AND order_id=?",["\nCancellation: ".$reason.($shoeReturn!==''?"\nShoe return: ".$shoeReturn:''),$kind,$order['id']]);
    }
    /** Called only inside the request approval transaction, after locking the order. */
    public function cancelForRefund(string $kind,array $order,int $actor,array $in): void
    {
        if(!$this->db->inTransaction())throw new LogicException('Refund approval requires a transaction.');
        $refunds=new RefundRequests($this->db);$request=$refunds->latest($kind,(int)$order['id']);
        if(!$request||$request['request_type']!=='cancellation'||$request['status']!=='under_review')throw new DomainException('An active cancellation/refund request is required.');
        $refunds->requireHandler((int)$request['id'],$actor,true);
        StripePayments::guardManual($this->db,$kind,(int)$order['id']);
        $work=$this->work($kind,$order,true);
        $this->cancel($kind,$order,$work,['_actor'=>$actor,'reason'=>$in['decision'],'return_details'=>$in['return_details']??''],true);
    }
    private function switchPaymentMethod(string $kind,array $order,array $work,int $actor,bool $admin,array $in): void
    {
        if($admin)throw new DomainException('Customers choose their own payment method from My Orders.');
        $method=self::text($in,'payment_method',20,true);
        $allowedMethods=ReadyPairOrders::checkoutMethods($this->db);
        if(!isset($allowedMethods[$method]))throw new DomainException('Choose an available payment method.');
        if($method==='card'&&!StripeCardPayments::available($this->db))throw new DomainException('Card payments are temporarily unavailable.');
        if($work['fulfillment']!=='unconfirmed'||!empty($work['confirmed_at'])||DeliveryWorkflow::paused($work)||!empty($work['legacy_verified']))throw new DomainException('Payment method can only be changed before the order is confirmed.');
        $totals=$this->totals($kind,(int)$order['id']);
        $pending=(bool)$this->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND entry_kind='payment' AND status='pending'",[$kind,$order['id']])->fetchColumn();
        if($totals['received']>0||$pending)throw new DomainException('Payment method cannot be changed after a payment has been submitted or received.');
        if($kind==='ready'){
            if(!in_array($order['status'],['awaiting_payment','cod_pending'],true))throw new DomainException('This order is no longer awaiting payment.');
            if($method==='cod'&&($order['fulfillment']??'')!=='delivery')throw new DomainException('Cash on Delivery is available only for delivery orders.');
            $current=$order['payment_method']??'card';
            if($current===$method)return;
            $reservations=new OrderReservations($this->db);
            if($method==='cod'){
                $reservations->ensure('ready',$order,$actor);
                $reservations->deadline('ready',(int)$order['id'],false);
                $this->query("UPDATE ready_pair_orders SET payment_method='cod',status='cod_pending' WHERE id=?",[$order['id']]);
            }else{
                $this->query("UPDATE ready_pair_orders SET payment_method='card',status='awaiting_payment' WHERE id=?",[$order['id']]);
                if($work['stock_state']==='reserved')$reservations->deadline('ready',(int)$order['id'],true);
            }
        }else{
            if(!DeliveryWorkflow::installed($this->db))throw new DomainException('Apply the delivery workflow migration before switching payment methods.');
            if($order['status']!=='accepted'||!empty($order['payment_verified']))throw new DomainException('Payment method can only be changed while this accepted order is awaiting payment.');
            $shoe=json_decode($order['shoe_snapshot']??'null',true);
            $fulfillment=$shoe['request_details']['fulfillment']??'delivery';
            if($method==='cod'&&$fulfillment==='pickup')throw new DomainException('Cash on Delivery is available only for delivery orders.');
            $current=$order['payment_method']??'card';
            if($current===$method)return;
            $reservations=new OrderReservations($this->db);
            if($method==='cod'){
                if(($order['shoe_source']??'')==='catalog'){
                    $reservations->ensure('request',$order,$actor);
                    $reservations->deadline('request',(int)$order['id'],false);
                }
                $this->query("UPDATE custom_design_requests SET payment_method='cod',version=version+1 WHERE id=?",[$order['id']]);
                $this->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'Payment method updated','Switched to Cash on Delivery (COD).')",[$order['id'],$actor]);
            }else{
                $this->query("UPDATE custom_design_requests SET payment_method='card',version=version+1 WHERE id=?",[$order['id']]);
                if(in_array($order['shoe_source']??'',['catalog','studio'],true)&&$work['stock_state']==='reserved')$reservations->deadline('request',(int)$order['id'],true);
                $this->query("INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,'Payment method updated','Switched to Credit or debit card.')",[$order['id'],$actor]);
            }
        }
    }
}
