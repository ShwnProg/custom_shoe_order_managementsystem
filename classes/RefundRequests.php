<?php

/** Customer requests, physical returns and payouts have a lifecycle separate from the order. */
final class RefundRequests
{
    public const REASONS = ['damaged'=>'Damaged item','defective'=>'Defective item','wrong_item'=>'Wrong item, color or size delivered','design'=>'Customization differs from approved design','changed_mind'=>'Changed my mind (before shipment)','other'=>'Other'];
    public const STATES = ['under_review'=>'Under review','awaiting_return'=>'Awaiting return','inspecting'=>'Inspecting return','approved'=>'Ready to refund','processing'=>'Refund processing','failed'=>'Refund needs attention','refunded'=>'Refunded','rejected'=>'Rejected'];
    private AdminOperations $ops;
    private StripePayments $stripe;
    public function __construct(private PDO $db, ?Closure $transport=null) { $this->ops=new AdminOperations($db);$this->stripe=new StripePayments($db,$transport); }

    public static function step(array $request): string {
        if ($request['status']==='inspecting' && trim((string)$request['inspection'])!=='') {
            return 'decision';
        }
        return $request['status'];
    }

    public static function statusLabel(array $request): string {
        $step=self::step($request);
        return $step==='decision'?'Inspection complete':(self::STATES[$step]??'Request update');
    }
    public static function installed(PDO $db): bool {
        return (bool)$db->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='refund_requests'")->fetchColumn();
    }
    public static function blocked(PDO $db,string $kind,int $id): bool {
        return self::installed($db)&&(bool)(new AdminOperations($db))->query("SELECT 1 FROM refund_requests WHERE order_kind=? AND order_id=? AND status NOT IN ('rejected','refunded')",[$kind,$id])->fetchColumn();
    }
    public function latest(string $kind,int $id): ?array {
        return $this->ops->query('SELECT * FROM refund_requests WHERE order_kind=? AND order_id=? ORDER BY id DESC LIMIT 1',[$kind,$id])->fetch(PDO::FETCH_ASSOC)?:null;
    }
    public function listing(int $actor,string $search,string $filter,int $page,string $type='all'): array {
        $admin=AdminAccess::allowed($this->db,$actor);
        if(!$admin&&!DeliveryWorkflow::staff($this->db,$actor))throw new DomainException('Staff or Admin access required.');
        $where=$admin?'1=1':'COALESCE(r.assignee,w.assignee)=?';$args=$admin?[]:[$actor];
        if(in_array($type,['return','cancellation'],true)){$where.=' AND r.request_type=?';$args[]=$type;}
        if($search!==''){$where.=" AND LOCATE(?,CONCAT_WS(' ',CONCAT('RF-',LPAD(r.id,GREATEST(5,CHAR_LENGTH(r.id)),'0')),CONCAT(IF(r.order_kind='ready','VP-','VR-'),LPAD(r.order_id,GREATEST(5,CHAR_LENGTH(r.order_id)),'0')),u.firstname,u.lastname,u.email))>0";$args[]=$search;}
        $base=' FROM refund_requests r JOIN users u ON u.user_id=r.customer_id LEFT JOIN admin_order_work w ON w.order_kind=r.order_kind AND w.order_id=r.order_id LEFT JOIN ready_pair_orders ro ON r.order_kind=\'ready\' AND ro.id=r.order_id LEFT JOIN custom_design_requests co ON r.order_kind=\'request\' AND co.id=r.order_id LEFT JOIN users h ON h.user_id=COALESCE(r.assignee,w.assignee) WHERE '.$where;
        $counts=$this->ops->query("SELECT COUNT(*) AS all_count,COALESCE(SUM(r.status NOT IN ('rejected','refunded')),0) AS open_count,COALESCE(SUM(r.status='refunded'),0) AS refunded_count,COALESCE(SUM(r.status='rejected'),0) AS rejected_count".$base,$args)->fetch(PDO::FETCH_ASSOC) ?: ['all_count'=>0,'open_count'=>0,'refunded_count'=>0,'rejected_count'=>0];
        $counts=array_map('intval',$counts);
        $filterWhere='';
        $filterArgs=$args;
        if($filter==='open')$filterWhere=" AND r.status NOT IN ('rejected','refunded')";
        elseif(isset(self::STATES[$filter])){$filterWhere=' AND r.status=?';$filterArgs[]=$filter;}
        $count=(int)$this->ops->query('SELECT COUNT(*)'.$base.$filterWhere,$filterArgs)->fetchColumn();$pages=max(1,(int)ceil($count/20));$page=max(1,min($page,$pages));
        $rows=$this->ops->query("SELECT r.*,u.firstname,u.lastname,COALESCE(ro.product_snapshot,co.shoe_snapshot) AS item_snapshot,co.shoe_source,NULLIF(TRIM(CONCAT_WS(' ',h.firstname,h.lastname)),'') AS handler_name".$base.$filterWhere.' ORDER BY r.created_at DESC,r.id DESC LIMIT 20 OFFSET '.(($page-1)*20),$filterArgs)->fetchAll(PDO::FETCH_ASSOC);
        return ['rows'=>$rows,'pages'=>$pages,'page'=>$page,'total'=>$count,'counts'=>$counts];
    }
    public function access(int $id,int $actor,bool $lock=false): array {
        $r=$this->ops->query('SELECT * FROM refund_requests WHERE id=?'.($lock?' FOR UPDATE':''),[$id])->fetch(PDO::FETCH_ASSOC);
        if(!$r)throw new DomainException('Return/refund request not found.');
        if(!$r['assignee'])$r['assignee']=$this->ops->query('SELECT assignee FROM admin_order_work WHERE order_kind=? AND order_id=?',[$r['order_kind'],$r['order_id']])->fetchColumn()?:null;
        $role=$this->ops->query('SELECT role FROM users WHERE user_id=? AND active=1',[$actor])->fetchColumn();
        if(!AdminAccess::allowed($this->db,$actor)&&!($role==='customer'&&(int)$r['customer_id']===$actor)&&!($role==='staff'&&(int)$r['assignee']===$actor))throw new DomainException('Return/refund request not found.');
        return $r;
    }
    /** Financial access stays scoped to this request, never all customer payments. */
    public function requireHandler(int $id,int $actor,bool $lock=false): array {
        $r=$this->access($id,$actor,$lock);
        if(!AdminAccess::allowed($this->db,$actor)&&(!DeliveryWorkflow::staff($this->db,$actor)||(int)$r['assignee']!==$actor))throw new DomainException('Only assigned Staff or Admin backup can handle this refund.');
        return $r;
    }
    public function eligibility(string $kind,array $order): array {
        $work=$this->ops->work($kind,$order);$totals=$this->ops->totals($kind,(int)$order['id']);
        $balance=max(0,$totals['received']-$totals['refunded']-$totals['refund_pending']);
        $delivered=$work['delivered_at']??null;
        // Delivery timestamps use the database clock; PHP's default timezone can differ.
        $now=new DateTimeImmutable((string)$this->db->query('SELECT NOW()')->fetchColumn());
        $deadline=$delivered?(new DateTimeImmutable($delivered))->modify('+7 days'):null;
        $type=null;
        if($balance>0 && $deadline && $now<=$deadline && in_array($work['fulfillment'],['delivered','completed'],true))$type='return';
        elseif($balance>0 && ($order['payment_method']??'card')==='card' && in_array($work['fulfillment'],['unconfirmed','confirmed','production','quality_check','packing'],true) && !in_array($order['status'],['cancelled','rejected','completed'],true))$type='cancellation';
        return ['type'=>$type,'balance'=>$balance,'deadline'=>$deadline?->format('M j, Y · g:i a'),'expired'=>$deadline&&$now>$deadline];
    }
    /** One to three private images. Validation happens before entering the transaction. */
    public static function photos(?array $files,bool $required): array {
        $result=[];
        foreach((array)($files['error']??[]) as $i=>$error){
            if($error===UPLOAD_ERR_NO_FILE)continue;
            $file=['error'=>$error,'size'=>$files['size'][$i]??0,'tmp_name'=>$files['tmp_name'][$i]??''];
            if($error!==UPLOAD_ERR_OK||$file['size']>2*1024*1024||!is_uploaded_file($file['tmp_name']))throw new DomainException('Upload JPG, PNG or WebP photos up to 2 MB each.');
            $info=@getimagesize($file['tmp_name']);
            if(!$info||!in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)||$info[0]>6000||$info[1]>6000)throw new DomainException('Use a clear JPG, PNG or WebP photo.');
            $result[]=['mime'=>$info['mime'],'content'=>file_get_contents($file['tmp_name'])];
        }
        if(count($result)>3||($required&&!$result))throw new DomainException('Attach one to three supporting photos (up to 2 MB each).');
        return $result;
    }
    private function images(int $id,string $phase,array $photos): void {
        foreach($photos as $photo)$this->ops->query('INSERT INTO refund_request_images(request_id,phase,mime,content) VALUES(?,?,?,?)',[$id,$phase,$photo['mime'],$photo['content']]);
    }
    public function submit(string $kind,int $id,int $actor,array $in,array $photos): int {
        if($this->ops->query('SELECT role FROM users WHERE user_id=? AND active=1',[$actor])->fetchColumn()!=='customer')throw new DomainException('Customer access required.');
        $this->db->beginTransaction();
        try{
            $order=$this->ops->order($kind,$id,$actor,true);
            $key=AdminOperations::text($in,'submission_key',32,true);
            if(!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Reload the request form.');
            $prior=$this->ops->query('SELECT * FROM refund_requests WHERE submission_key=?',[$key])->fetch(PDO::FETCH_ASSOC);
            if($prior){if((int)$prior['customer_id']!==$actor||$prior['order_kind']!==$kind||(int)$prior['order_id']!==$id)throw new DomainException('This form belongs to a different order.');$this->db->commit();return (int)$prior['id'];}
            if(self::blocked($this->db,$kind,$id))throw new DomainException('An active return/refund request already exists.');
            StripePayments::guardManual($this->db,$kind,$id);
            $e=$this->eligibility($kind,$order);if(!$e['type'])throw new DomainException('This order is not eligible for an online refund request. Contact VELTRA for help.');
            $reason=AdminOperations::text($in,'reason',50,true);$description=AdminOperations::text($in,'description',1500,$e['type']==='return'||$reason==='other');
            if(!isset(self::REASONS[$reason])||($e['type']==='return'&&$reason==='changed_mind'))throw new DomainException('Choose an applicable reason.');
            if($e['type']==='return'&&!$photos)throw new DomainException('Attach supporting photos for your return request.');
            $this->ops->query('INSERT INTO refund_requests(order_kind,order_id,customer_id,request_type,reason,description,submission_key) VALUES(?,?,?,?,?,?,?)',[$kind,$id,$actor,$e['type'],$reason,$description,$key]);
            $request=(int)$this->db->lastInsertId();$this->images($request,'customer',$photos);
            $work=$this->ops->work($kind,$order,true);
            if(!empty($work['assignee'])){
                $this->ops->query('UPDATE refund_requests SET assignee=? WHERE id=?',[$work['assignee'],$request]);
                if(DeliveryWorkflow::staff($this->db,(int)$work['assignee']))(new DeliveryWorkflow($this->db))->notify((int)$work['assignee'],'refund',$request,'Review the return/refund request for your order','refund-submitted:'.$request);
            }
            $this->ops->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$kind,$id]);
            $this->ops->audit($actor,$kind,$id,'Return/refund requested',null,['refund_request'=>$request]);
            $this->db->commit();return $request;
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
    /** Reserve the approved amount in the existing ledger before any external payout. */
    private function reserve(array $r,int $actor,array $in): void {
        $amount=AdminOperations::money($in['amount']??null);$t=$this->ops->totals($r['order_kind'],(int)$r['order_id']);
        if($amount<1||$amount>$t['received']-$t['refunded']-$t['refund_pending'])throw new DomainException('Amount exceeds the remaining refundable balance.');
        $this->ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,submitted_by,reason,submission_key) VALUES(?,?,'refund',?,'pending',?,?,?)",[$r['order_kind'],$r['order_id'],$amount,$actor,$in['decision'],bin2hex(random_bytes(16))]);
        $payment=(int)$this->db->lastInsertId();
        $this->ops->query('UPDATE refund_requests SET amount_centavos=?,payment_id=? WHERE id=?',[$amount,$payment,$r['id']]);
    }
    public function act(int $id,int $actor,string $action,array $in,array $photos=[]): void {
        // External requests have their own durable, idempotent processing path.
        if(in_array($action,['process','retry'],true)){$this->process($id,$actor,$action==='retry');return;}
        if($action==='reconcile'){
            $r=$this->requireHandler($id,$actor);
            if(!in_array($r['status'],['processing','failed'],true))throw new DomainException('Only an unresolved Stripe refund needs reconciliation.');
            $provider=AdminOperations::text($in,'provider_id',255,true);
            if(!preg_match('/^re_[a-zA-Z0-9]+$/D',$provider))throw new DomainException('Enter the Stripe refund ID beginning with re_.');
            $refund=$this->stripe->api('GET','refunds/'.rawurlencode($provider));
            $part=$this->ops->query('SELECT * FROM refund_request_parts WHERE id=? AND request_id=?',[$refund['metadata']['veltra_refund_part']??'',$id])->fetch(PDO::FETCH_ASSOC);
            if(!$part)throw new DomainException('This Stripe refund is not linked to this request.');
            $this->settlePart($part,$refund,$actor);return;
        }
        $initial=$this->access($id,$actor);
        $this->db->beginTransaction();
        try{
            $order=$this->ops->order($initial['order_kind'],(int)$initial['order_id'],null,true);
            $r=$this->access($id,$actor,true);$admin=AdminAccess::allowed($this->db,$actor);
            if((string)$r['version']!==($in['version']??''))throw new DomainException('This request changed. Reload before continuing.');
            $status=$r['status'];$next=$status;
            $step=self::step($r);
            if($action==='receive'){
                if(!$admin&&(!DeliveryWorkflow::staff($this->db,$actor)||(int)$r['assignee']!==$actor))throw new DomainException('Only assigned Staff or Admin can receive this return.');
                if($status!=='awaiting_return')throw new DomainException('This return is not awaiting receipt.');
                $this->ops->query('UPDATE refund_requests SET received_at=NOW() WHERE id=?',[$id]);$next='inspecting';
            }elseif($action==='inspect'){
                if(!$admin&&(!DeliveryWorkflow::staff($this->db,$actor)||(int)$r['assignee']!==$actor))throw new DomainException('Only assigned Staff or Admin can inspect this return.');
                if($step==='decision')throw new DomainException('Inspection is already saved. Review the findings and record a refund decision.');
                if($status!=='inspecting'||!$photos)throw new DomainException('Receive the return and attach inspection photos first.');
                $notes=AdminOperations::text($in,'inspection',1500,true);
                $this->ops->query('UPDATE refund_requests SET inspection=? WHERE id=?',[$notes,$id]);$this->images($id,'inspection',$photos);
                // The assigned handler reviews the findings; inspection never restocks shoes automatically.
            }else{
                $this->requireHandler($id,$actor);
                if($action==='reassign'){
                    if(!$admin)throw new DomainException('Only Admin can reassign a refund request.');
                    if(in_array($status,['refunded','rejected'],true))throw new DomainException('Only an open request can be reassigned.');
                    $staff=(int)($in['assignee']??0);$user=$this->ops->query('SELECT role,active FROM users WHERE user_id=? FOR UPDATE',[$staff])->fetch(PDO::FETCH_ASSOC);
                    if(!$user||$user['role']!=='staff'||!$user['active'])throw new DomainException('Choose active Staff.');
                    $this->ops->query('UPDATE refund_requests SET assignee=? WHERE id=?',[$staff,$id]);
                    (new DeliveryWorkflow($this->db))->notify($staff,'refund',$id,'Return assigned to you','refund-assignment:'.$id.':'.$r['version']);
                }elseif(in_array($action,['reject','approve_return','approve_refund'],true)){
                    $decision=AdminOperations::text($in,'decision',1500,true);$in['decision']=$decision;
                    if($step==='inspecting')throw new DomainException('Save the return inspection before recording a decision.');
                    if(!in_array($step,['under_review','decision'],true))throw new DomainException('This request is no longer awaiting a decision.');
                    if($action==='reject')$next='rejected';
                    elseif($action==='approve_return'){
                        if($r['request_type']!=='return'||$status!=='under_review')throw new DomainException('Only a new return request can require a return.');
                        $newAssignee = $in['assignee'] ?? '';
                        $returnAssignee = (int)$r['assignee'];
                        if ($admin && $newAssignee !== '') {
                            $staff = filter_var($newAssignee, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                            if (!$staff) throw new DomainException('Choose active Staff for the return.');
                            $active = $this->ops->query('SELECT role,active FROM users WHERE user_id=? FOR UPDATE',[$staff])->fetch(PDO::FETCH_ASSOC);
                            if (!$active || $active['role'] !== 'staff' || !$active['active']) throw new DomainException('Choose active Staff for the return.');
                            $this->ops->query('UPDATE refund_requests SET assignee=? WHERE id=?',[$staff,$id]);
                            $returnAssignee = $staff;
                        }
                        $shopAddress = AdminSettings::shippingAddress($this->db);
                        if ($shopAddress !== '') {
                            $notes = AdminOperations::text($in, 'return_instructions', 1050);
                            $instructions = ($notes !== '' && str_starts_with($notes, $shopAddress))
                                ? $notes
                                : $shopAddress . ($notes !== '' ? "\n\n" . $notes : '');
                        } else {
                            $instructions = AdminOperations::text($in, 'return_instructions', 1500, true);
                        }
                        $this->ops->query('UPDATE refund_requests SET return_instructions=? WHERE id=?',[$instructions,$id]);$next='awaiting_return';
                        if ($returnAssignee) {
                            (new DeliveryWorkflow($this->db))->notify($returnAssignee,'refund',$id,'Return approved. Record receipt when the shoes arrive.','refund-assignment:'.$id.':'.$r['version']);
                        }
                    }else{
                        if($r['request_type']==='cancellation')$this->ops->cancelForRefund($r['order_kind'],$order,$actor,$in);
                        $this->reserve($r,$actor,$in);$next='approved';
                    }
                    $this->ops->query('UPDATE refund_requests SET decision=? WHERE id=?',[$decision,$id]);
                }elseif($action==='cod_paid'){
                    if($status!=='approved'||($order['payment_method']??'card')!=='cod'||($in['external_completed']??'')!=='1')throw new DomainException('Confirm the approved COD refund has actually been paid.');
                    $method=AdminOperations::text($in,'method',20,true);$reference=AdminOperations::text($in,'reference',120,true);$date=AdminOperations::text($in,'payment_date',10,true);
                    if(!in_array($method,['bank','gcash','cash'],true)||!AdminOperations::validDate($date)||$date>(string)$this->db->query('SELECT CURRENT_DATE()')->fetchColumn())throw new DomainException('Enter a valid payout method and actual date.');
                    $this->completeLedger($r,$actor,$method,$reference,$date);$next='refunded';
                }else throw new DomainException('Choose an available request action.');
            }
            $this->ops->query('UPDATE refund_requests SET status=?,version=version+1 WHERE id=?',[$next,$id]);
            $this->ops->query('UPDATE admin_order_work SET version=version+1 WHERE order_kind=? AND order_id=?',[$r['order_kind'],$r['order_id']]);
            $executionMode = !$admin ? 'assigned_staff' : ($action === 'reassign' ? 'admin_decision' : ($r['assignee'] ? 'admin_backup' : 'admin_handled'));
            $this->ops->audit($actor,$r['order_kind'],(int)$r['order_id'],'Return/refund: '.($action==='inspect'?'inspection submitted':self::STATES[$next]),null,['refund_request'=>$id,'execution_mode'=>$executionMode]);
            $this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
    private function completeLedger(array $r,int $actor,string $method,string $ref,string $date): void {
        $this->ops->query("UPDATE admin_payments SET status='verified',method=?,reference=?,reference_key=?,payment_date=?,verified_by=?,verified_at=NOW() WHERE id=? AND status='pending'",[$method,$ref,hash('sha256','refund:'.$method.':'.mb_strtolower(preg_replace('/\s+/u','',$ref))),$date,$actor,$r['payment_id']]);
    }
    /** Provider calls run after the durable plan commits. A timeout reuses the same key. */
    public function process(int $id,int $actor,bool $retry=false): void {
        $r=$this->requireHandler($id,$actor);
        if($r['status']==='refunded')return;
        $this->db->beginTransaction();
        try{
            $order=$this->ops->order($r['order_kind'],(int)$r['order_id'],null,true);$r=$this->requireHandler($id,$actor,true);
            if(!in_array($r['status'],['approved','processing','failed'],true)||($order['payment_method']??'card')!=='card')throw new DomainException('This request is not ready for a card refund.');
            $parts=$this->ops->query('SELECT * FROM refund_request_parts WHERE request_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC);
            if(!$parts){
                $remaining=(int)$r['amount_centavos'];
                $payments=$this->ops->query("SELECT p.*,c.intent_id,c.environment,s.session_id,s.environment AS checkout_environment FROM admin_payments p LEFT JOIN stripe_card_payments c ON c.id=p.submission_key LEFT JOIN stripe_demo_checkouts s ON s.id=p.submission_key WHERE p.order_kind=? AND p.order_id=? AND p.entry_kind='payment' AND p.status='verified' AND p.method='card' ORDER BY p.id",[$r['order_kind'],$r['order_id']])->fetchAll(PDO::FETCH_ASSOC);
                foreach($payments as $p){
                    $used=(int)$this->ops->query("SELECT COALESCE(SUM(amount_centavos),0) FROM refund_request_parts WHERE collection_id=?",[$p['id']])->fetchColumn();
                    $amount=min($remaining,max(0,(int)$p['amount_centavos']-$used));if(!$amount)continue;
                    $intent=$p['intent_id'];
                    if(!$intent&&!empty($p['session_id'])){
                        PaymentEnvironment::check(['environment'=>$p['checkout_environment']]);
                        $session=$this->stripe->api('GET','checkout/sessions/'.rawurlencode($p['session_id']));$intent=$session['payment_intent']??null;
                    }
                    if(!is_string($intent)||!preg_match('/^pi_[a-zA-Z0-9]+$/D',$intent))throw new DomainException('This collection has no linked Stripe payment. Reconcile its provider reference before refunding.');
                    $environment=$p['environment']??$p['checkout_environment'];PaymentEnvironment::check(['environment'=>$environment]);
                    $this->ops->query('INSERT INTO refund_request_parts(id,request_id,collection_id,amount_centavos,intent_id,environment) VALUES(?,?,?,?,?,?)',[bin2hex(random_bytes(16)),$id,$p['id'],$amount,$intent,$environment]);
                    $remaining-=$amount;if(!$remaining)break;
                }
                if($remaining)throw new DomainException('Verified Stripe collections do not cover the approved refund. Reconcile the payment records.');
            }
            if($retry){
                foreach($this->ops->query("SELECT * FROM refund_request_parts WHERE request_id=? AND status IN ('failed','canceled') FOR UPDATE",[$id])->fetchAll(PDO::FETCH_ASSOC) as $failed){
                    // Only a provider-confirmed terminal failure permits a new payout attempt.
                    if(!$failed['provider_id'])continue;
                    $this->ops->audit($actor,$r['order_kind'],(int)$r['order_id'],'Retry failed Stripe refund',['provider_id'=>$failed['provider_id']],['refund_request'=>$id]);
                    $this->ops->query("UPDATE refund_request_parts SET id=?,provider_id=NULL,status='creating',started_at=NULL WHERE id=?",[bin2hex(random_bytes(16)),$failed['id']]);
                }
            }
            $this->ops->query("UPDATE refund_requests SET status='processing',version=version+1 WHERE id=?",[$id]);$this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
        foreach($this->ops->query('SELECT *, (started_at < DATE_SUB(NOW(),INTERVAL 23 HOUR)) AS retry_expired FROM refund_request_parts WHERE request_id=?',[$id])->fetchAll(PDO::FETCH_ASSOC) as $part){
            if($part['status']==='succeeded')continue;
            try{
                PaymentEnvironment::check($part);
                if(!$part['provider_id']&&!empty($part['retry_expired']))throw new DomainException('The refund outcome needs provider reconciliation before retrying. Do not issue another refund.');
                $this->ops->query('UPDATE refund_request_parts SET started_at=COALESCE(started_at,NOW()) WHERE id=?',[$part['id']]);
                $refund=$part['provider_id']?$this->stripe->api('GET','refunds/'.rawurlencode($part['provider_id'])):$this->stripe->api('POST','refunds',['payment_intent'=>$part['intent_id'],'amount'=>(int)$part['amount_centavos'],'reason'=>'requested_by_customer','metadata'=>['veltra_refund_part'=>$part['id']]],'refund-'.$part['id']);
                $this->settlePart($part,$refund,$actor);
            }catch(Throwable $e){
                $this->ops->query("UPDATE refund_requests SET status='failed',version=version+1 WHERE id=? AND status<>'refunded'",[$id]);throw $e;
            }
        }
    }
    private function settlePart(array $part,array $refund,int $actor): void {
        // Refund objects have no livemode field; environment belongs to the saved payment and event envelope.
        PaymentEnvironment::check($part);
        if(($refund['object']??'')!=='refund'||($refund['currency']??'')!=='php'||(int)($refund['amount']??0)!==(int)$part['amount_centavos']||($refund['payment_intent']??'')!==$part['intent_id']||($refund['metadata']['veltra_refund_part']??'')!==$part['id']||!preg_match('/^re_[a-zA-Z0-9]+$/D',(string)($refund['id']??'')))throw new DomainException('Stripe refund details do not match this request.');
        $state=$refund['status']??'';if(!in_array($state,['pending','requires_action','succeeded','failed','canceled'],true))throw new DomainException('Unrecognized Stripe refund status.');
        $this->db->beginTransaction();
        try{
            $r=$this->ops->query('SELECT * FROM refund_requests WHERE id=? FOR UPDATE',[$part['request_id']])->fetch(PDO::FETCH_ASSOC);
            $current=$this->ops->query('SELECT * FROM refund_request_parts WHERE id=? FOR UPDATE',[$part['id']])->fetch(PDO::FETCH_ASSOC);
            if($current['provider_id']&&$current['provider_id']!==$refund['id'])throw new DomainException('A different provider refund is already linked.');
            // Delayed webhooks cannot regress a confirmed payout.
            if($current['status']!=='succeeded')$this->ops->query('UPDATE refund_request_parts SET provider_id=?,status=? WHERE id=?',[$refund['id'],$state,$part['id']]);
            $pending=(int)$this->ops->query("SELECT COUNT(*) FROM refund_request_parts WHERE request_id=? AND status<>'succeeded'",[$r['id']])->fetchColumn();
            $failed=(int)$this->ops->query("SELECT COUNT(*) FROM refund_request_parts WHERE request_id=? AND status IN ('failed','canceled')",[$r['id']])->fetchColumn();
            $next=$pending?($failed?'failed':'processing'):'refunded';
            if($r['status']!==$next){
                if($next==='refunded')$this->completeLedger($r,$actor,'card','VELTRA-RF-'.$r['id'],(string)$this->db->query('SELECT CURRENT_DATE()')->fetchColumn());
                $this->ops->query('UPDATE refund_requests SET status=?,version=version+1 WHERE id=?',[$next,$r['id']]);
                $this->ops->audit($actor,$r['order_kind'],(int)$r['order_id'],'Return/refund: '.self::STATES[$next],null,['refund_request'=>$r['id']]);
            }
            $this->db->commit();
        }catch(Throwable $e){$this->db->rollBack();throw $e;}
    }
    public function handleEvent(array $event): void {
        if(!in_array($event['type']??'',['refund.created','refund.updated','refund.failed'],true))return;
        if(($event['livemode']??null)!==PaymentEnvironment::live())throw new DomainException('Refund event belongs to a different payment environment.');
        $refund=$event['data']['object']??[];$key=$refund['metadata']['veltra_refund_part']??'';
        $part=$this->ops->query('SELECT * FROM refund_request_parts WHERE id=?',[$key])->fetch(PDO::FETCH_ASSOC);if(!$part)return;
        PaymentEnvironment::check($part);
        $r=$this->ops->query('SELECT customer_id,payment_id FROM refund_requests WHERE id=?',[$part['request_id']])->fetch(PDO::FETCH_ASSOC);
        $actor=(int)$this->ops->query('SELECT submitted_by FROM admin_payments WHERE id=?',[$r['payment_id']])->fetchColumn();
        $this->settlePart($part,$refund,$actor);
    }
}
