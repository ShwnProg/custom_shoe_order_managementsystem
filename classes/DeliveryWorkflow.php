<?php
/** New delivery-only orders share authorization, assignment and stage transitions. */
final class DeliveryWorkflow
{
    public function __construct(private PDO $db) {}
    public static function installed(PDO $db): bool {
        return (int)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND ((table_name='users' AND column_name='active') OR (table_name IN ('ready_pair_orders','custom_design_requests') AND column_name='workflow_version') OR (table_name='admin_order_work' AND column_name IN ('confirmed_at','delivered_at')) OR (table_name='custom_design_requests' AND column_name='payment_method'))")->fetchColumn()===6;
    }
    public static function staff(PDO $db,int $id): bool {
        if(!self::installed($db))return false;
        $q=$db->prepare("SELECT 1 FROM users WHERE user_id=? AND role='staff' AND active=1");$q->execute([$id]);return (bool)$q->fetchColumn();
    }
    public function staffAssignmentOptions(): array
    {
        $options = $this->db->query("
            SELECT u.user_id, CONCAT_WS(' ', u.firstname, u.lastname) AS name,
                   COALESCE(loads.active_orders, 0) AS active_orders
            FROM users u
            LEFT JOIN (
                SELECT w.assignee, COUNT(*) AS active_orders
                FROM admin_order_work w
                LEFT JOIN ready_pair_orders r ON w.order_kind='ready' AND r.id=w.order_id
                LEFT JOIN custom_design_requests c ON w.order_kind='request' AND c.id=w.order_id
                WHERE w.assignee IS NOT NULL
                  AND w.fulfillment NOT IN ('completed', 'cancelled')
                  AND (r.workflow_version=1 OR c.workflow_version=1)
                  AND COALESCE(r.status, c.status) NOT IN ('completed', 'cancelled', 'rejected')
                GROUP BY w.assignee
            ) loads ON loads.assignee=u.user_id
            WHERE u.role='staff' AND u.active=1
            ORDER BY u.firstname, u.lastname, u.user_id
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($options as &$person) {
            $count = (int)$person['active_orders'];
            $person['label'] = $person['name'] . ' — ' . $count . ($count === 1 ? ' active order' : ' active orders');
        }
        return $options;
    }
    public static function managed(array $order): bool {return (int)($order['workflow_version']??0)===1;}
    public function access(string $kind,int $id,int $actor): array {
        $ops=new AdminOperations($this->db);$order=$ops->order($kind,$id);$work=$ops->work($kind,$order);
        if(!AdminAccess::allowed($this->db,$actor)&&!(self::staff($this->db,$actor)&&(int)$work['assignee']===$actor&&self::managed($order)))throw new DomainException('This order is not assigned to you.');
        return $order;
    }
    public function begin(string $kind,int $id): void {
        if(!self::installed($this->db))return;
        $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';
        $q=$this->db->prepare("UPDATE $table SET workflow_version=1 WHERE id=?");$q->execute([$id]);
    }
    public static function payment(array $order): string {return $order['payment_method']??'card';}
    public static function exceptionsInstalled(PDO $db): bool {
        static $known=[];$key=spl_object_id($db);
        return $known[$key]??=(bool)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='admin_order_work' AND column_name='exception_status'")->fetchColumn();
    }
    public static function assignedAtInstalled(PDO $db): bool {
        static $known=[];$key=spl_object_id($db);
        return $known[$key]??=(bool)$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='admin_order_work' AND column_name='assigned_at'")->fetchColumn();
    }
    public static function paused(array $work): bool {return in_array($work['exception_status']??'', ['pending','returning','returned'],true);}
    /** Customer-safe wording: internal findings remain visible only in operational views. */
    public static function exceptionSummary(array $work): array {
        return match($work['exception_status']??'') {
            'pending'=>['label'=>'Awaiting Admin review','description'=>($work['exception_type']??'')==='inspection_issue'?'Shoe inspection needs review. VELTRA will confirm the next step before production.':'A delivery issue is being reviewed. VELTRA will confirm the next step.'],
            'returning'=>['label'=>'Returning to VELTRA','description'=>'The return is being arranged. VELTRA will record receipt before resolving the order.'],
            'returned'=>['label'=>'Return received','description'=>'VELTRA has received the returned shoes. Admin is reviewing the resolution.'],
            default=>['label'=>'','description'=>''],
        };
    }
    /** Insert in the same transaction as verification, so rollback also removes the notification. */
    public function notifyCompletionReady(string $kind,int $id,int $paymentId): void {
        $ops=new AdminOperations($this->db);$order=$ops->order($kind,$id);$work=$ops->work($kind,$order);
        if(!self::managed($order)||self::payment($order)!=='cod'||self::paused($work)||$work['fulfillment']!=='delivered'||empty($work['delivered_at'])||!self::staff($this->db,(int)$work['assignee']))return;
        if((int)$order['due_centavos']>0&&$ops->totals($kind,$id)['received']>=(int)$order['due_centavos'])$this->notify((int)$work['assignee'],$kind,$id,'Payment verified. This order is ready to complete.',"complete-ready:$kind:$id:$paymentId");
    }
    public function notify(int $actor,string $kind,int $id,string $message,string $key): void {
        $q=$this->db->prepare('INSERT IGNORE INTO admin_notifications(user_id,event_key,order_kind,order_id,message) VALUES(?,?,?,?,?)');$q->execute([$actor,$key,$kind,$id,$message]);
    }
    public function act(string $kind,int $id,int $actor,string $action,array $in): void {
        $ops=new AdminOperations($this->db);$this->db->beginTransaction();
        try {
            $order=$ops->order($kind,$id,null,true);$work=$ops->work($kind,$order,true);
            $admin=AdminAccess::allowed($this->db,$actor);$staff=self::staff($this->db,$actor);
            if(!self::managed($order)||(!$admin&&(!$staff||(int)$work['assignee']!==$actor)))throw new DomainException('This order is not assigned to you.');
            if((string)$work['version']!==($in['work_version']??''))throw new DomainException('This order changed. Reload before continuing.');
            if(RefundRequests::blocked($this->db,$kind,$id)&&!in_array($action,['work_notes','reassign'],true))throw new DomainException('An active return/refund request pauses this order. Review Returns & Refunds before continuing.');
            if(in_array($order['status'],['cancelled','rejected','completed'],true)||$work['fulfillment']==='completed')throw new DomainException('This order is closed.');
            $before=$work;$stage=$work['fulfillment'];$paid=$ops->totals($kind,$id)['received']>=(int)$order['due_centavos'];$deliveryMessage='';
            $cod=self::payment($order)==='cod';$next=$stage;
            if(self::paused($work)&&!in_array($action,['reassign','work_notes','exception_continue','exception_retry','exception_return','return_received'],true))throw new DomainException('This order is paused. Resolve the reported issue before continuing.');
            if(in_array($action,['confirm_assign','reassign'],true)){
                if(!$admin)throw new DomainException('Only Admin can assign Staff.');
                $adminHandles = $action === 'confirm_assign' && ($in['assignee'] ?? null) === 'admin';
                $assignee = $adminHandles ? null : filter_var($in['assignee']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                if (!$adminHandles) {
                    // Serialize account changes against assignment/deactivation.
                    $user = $ops->query('SELECT role,active FROM users WHERE user_id=? FOR UPDATE',[$assignee?:0])->fetch(PDO::FETCH_ASSOC);
                    if (!$user || $user['role'] !== 'staff' || !$user['active']) throw new DomainException('Choose an active Staff account.');
                }
                if($action==='confirm_assign'){
                    if($work['confirmed_at']||($kind==='request'&&$order['status']!=='accepted')||!$order['due_centavos'])throw new DomainException('The customer must place the order or accept its quote first.');
                    if(!$cod&&!$paid)throw new DomainException('Card payment must be verified before confirmation.');
                    if($kind==='ready'||($order['shoe_source']??'')==='catalog'){
                        if($work['stock_state']!=='reserved')throw new DomainException('Resolve the stock reservation before confirmation.');
                    }
                    $next='confirmed';
                    $ops->query('UPDATE admin_order_work SET confirmed_at=NOW() WHERE order_kind=? AND order_id=?',[$kind,$id]);
                    (new OrderReservations($this->db))->deadline($kind,$id,false);
                }else{
                    if(!$work['confirmed_at'])throw new DomainException('Confirm and assign this order first.');
                    AdminOperations::text($in,'reason',500,true);
                    if((int)$work['assignee']===$assignee)throw new DomainException('Choose a different Staff account.');
                }
                if(self::assignedAtInstalled($this->db)){
                    $ops->query('UPDATE admin_order_work SET assignee=?,assigned_at='.($assignee!==null?'NOW()':'NULL').' WHERE order_kind=? AND order_id=?',[$assignee,$kind,$id]);
                }else{
                    $ops->query('UPDATE admin_order_work SET assignee=? WHERE order_kind=? AND order_id=?',[$assignee,$kind,$id]);
                }
                if(RefundRequests::installed($this->db)){
                    $refunds=$ops->query("SELECT id FROM refund_requests WHERE order_kind=? AND order_id=? AND status NOT IN ('refunded','rejected') FOR UPDATE",[$kind,$id])->fetchAll(PDO::FETCH_COLUMN);
                    foreach($refunds as $refund){
                        $ops->query('UPDATE refund_requests SET assignee=?,version=version+1 WHERE id=?',[$assignee,$refund]);
                        $this->notify($assignee,'refund',(int)$refund,'Return/refund assigned with this order','refund-order-assignment:'.$refund.':'.$work['version']);
                    }
                }
                foreach(array_unique(array_filter([(int)$work['assignee'],$assignee])) as $recipient)$this->notify($recipient,$kind,$id,$recipient===$assignee?'Order assigned to you':'Order reassigned to another Staff member',"assignment:$kind:$id:".$work['version'].':'.$recipient);
            }else{
                if(!$work['confirmed_at'])throw new DomainException('Admin must confirm this order first.');
                if(!$cod&&!$paid)throw new DomainException('Card payment is not settled.');
                if(in_array($action,['inspection_issue','delivery_issue','exception_continue','exception_retry','exception_return','return_received'],true)){
                    if(!self::exceptionsInstalled($this->db))throw new DomainException('Apply the order-exception migration before recording this issue.');
                    $reason=AdminOperations::text($in,'reason',1500,true);$state=$work['exception_status']??'';
                    if(in_array($action,['inspection_issue','delivery_issue'],true)){
                        if($action==='inspection_issue'){
                            if($kind!=='request'||$order['shoe_source']!=='own'||$stage!=='confirmed'||!$order['shoes_received']||$order['shoes_inspected'])throw new DomainException('Report an inspection issue after receiving customer-owned shoes, before passing inspection.');
                            $type='inspection_issue';
                        }else{
                            $type=AdminOperations::text($in,'issue_type',32,true);
                            if(!in_array($type,['delivery_failed','delivery_refused','cod_uncollected'],true))throw new DomainException('Choose a delivery issue.');
                            if($type==='cod_uncollected'){
                                if(!$cod||$stage!=='delivered'||$paid)throw new DomainException('Use this issue only for a delivered COD order with money still uncollected.');
                                if($ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending' AND entry_kind='payment'",[$kind,$id])->fetchColumn())throw new DomainException('Ask Admin to review the pending collection first. Report an issue only for an actual collection failure.');
                            }elseif($stage!=='shipped')throw new DomainException('Report failed or refused delivery while the shipment is in transit.');
                        }
                        $ops->query("UPDATE admin_order_work SET exception_type=?,exception_status='pending',exception_notes=?,exception_resolution=NULL,return_received_at=NULL WHERE order_kind=? AND order_id=?",[$type,$reason,$kind,$id]);
                    }elseif($action==='return_received'){
                        if($state!=='returning')throw new DomainException('Admin must arrange the return before receipt can be recorded.');
                        $ops->query("UPDATE admin_order_work SET exception_status='returned',return_received_at=NOW(),exception_resolution=? WHERE order_kind=? AND order_id=?",[$reason,$kind,$id]);
                    }else{
                        if(!$admin)throw new DomainException('Only Admin can resolve the reported issue.');
                        if($action==='exception_continue'){
                            if($state!=='pending'||$work['exception_type']!=='inspection_issue')throw new DomainException('This order has no inspection issue awaiting a decision.');
                            $ops->query('UPDATE custom_design_requests SET shoes_inspected=0,version=version+1 WHERE id=?',[$id]);
                        }elseif($action==='exception_return'){
                            if($state!=='pending'||$work['exception_type']==='inspection_issue')throw new DomainException('Choose an active delivery issue to arrange a return.');
                        }else{
                            if(!in_array($state,['pending','returned'],true)||$work['exception_type']==='inspection_issue')throw new DomainException('This delivery issue cannot be retried at this stage.');
                            if($work['delivered_at']&&$state!=='returned')throw new DomainException('Arrange and record physical return before shipping a delivered order again.');
                            $next=$state==='returned'?'packing':'shipped';
                            $ops->query('UPDATE admin_order_work SET delivered_at=NULL WHERE order_kind=? AND order_id=?',[$kind,$id]);
                        }
                        $ops->query('UPDATE admin_order_work SET exception_status=?,exception_resolution=? WHERE order_kind=? AND order_id=?',[$action==='exception_return'?'returning':'resolved',$reason,$kind,$id]);
                    }
                    if(in_array($action,['exception_continue','exception_retry','exception_return'],true)&&self::staff($this->db,(int)$work['assignee']))$this->notify((int)$work['assignee'],$kind,$id,match($action){'exception_continue'=>'Admin approved continuation. Inspect the shoes before production.','exception_retry'=>'Admin approved a delivery retry. Review your next action.',default=>'Admin arranged a return. Record receipt when the shoes arrive.'},"exception:$kind:$id:".$work['version']);
                }elseif($action==='cod_report'){
                    if(!$cod||!$work['delivered_at'])throw new DomainException('Report COD collection after delivery.');
                    if($ops->query("SELECT 1 FROM admin_payments WHERE order_kind=? AND order_id=? AND entry_kind='payment' AND status='pending'",[$kind,$id])->fetchColumn())throw new DomainException('A collection is already awaiting verification.');
                    $amount=AdminOperations::money($in['amount']??null);$balance=(int)$order['due_centavos']-$ops->totals($kind,$id)['received'];
                    if($amount<1||$amount>$balance)throw new DomainException('Enter an amount within the outstanding balance.');
                    $date=AdminOperations::text($in,'payment_date',10,true);if(!AdminOperations::validDate($date)||$date>date('Y-m-d'))throw new DomainException('Enter the actual collection date.');
                    $key=AdminOperations::text($in,'submission_key',32,true);if(!preg_match('/^[a-f0-9]{32}$/D',$key))throw new DomainException('Reload the collection form.');
                    $reference=AdminOperations::text($in,'reference',120,true);$hash=hash('sha256','payment:cod:'.mb_strtolower(preg_replace('/\s+/u','',$reference)));
                    try {
                        $ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,reference,reference_key,payment_date,submitted_by,reason,submission_key) VALUES(?,?,'payment',?,'cod',?,?,?,?,?,?)",[$kind,$id,$amount,$reference,$hash,$date,$actor,AdminOperations::text($in,'reason',1500,true),$key]);
                    } catch(PDOException $e) {
                        if((int)($e->errorInfo[1]??0)===1062)throw new DomainException('This collection reference has already been submitted. Check the existing payment record or enter the correct unique courier reference.');
                        throw $e;
                    }
                }elseif($action==='work_notes'){
                    $date=AdminOperations::text($in,'due_date',10);if($date&&!AdminOperations::validDate($date))throw new DomainException('Enter a valid target date.');
                    $ops->query('UPDATE admin_order_work SET due_date=?,internal_notes=? WHERE order_kind=? AND order_id=?',[$date?:null,AdminOperations::text($in,'internal_notes',3000),$kind,$id]);
                }elseif($kind==='request'&&in_array($action,['receive_shoes','inspect_shoes'],true)){
                    if($order['shoe_source']!=='own'||$order['status']!=='accepted')throw new DomainException('Receipt applies to customer-owned shoes before production.');
                    $notes=AdminOperations::text($in,'receipt_notes',1500,true);
                    if($action==='inspect_shoes'&&!$order['shoes_received'])throw new DomainException('Receive the shoes before inspection.');
                    $field=$action==='receive_shoes'?'shoes_received':'shoes_inspected';
                    $ops->query("UPDATE custom_design_requests SET $field=1,version=version+1 WHERE id=?",[$id]);
                    $ops->query('UPDATE admin_order_work SET receipt_notes=? WHERE order_kind=? AND order_id=?',[$notes,$kind,$id]);
                }elseif($kind==='request'&&$action==='start_production'&&$stage==='confirmed'){
                    if($order['shoe_source']==='own'&&(!$order['shoes_received']||!$order['shoes_inspected']))throw new DomainException('Receive and inspect the customer’s shoes first.');
                    $next='production';if(in_array($order['shoe_source']??'',['catalog','studio'],true))$ops->query("UPDATE admin_order_work SET stock_state='consumed' WHERE order_kind=? AND order_id=?",[$kind,$id]);$ops->query("UPDATE custom_design_requests SET status='in_production',version=version+1 WHERE id=?",[$id]);
                }elseif($kind==='request'&&$action==='quality_check'&&$stage==='production'){
                    $next='quality_check';$ops->query("UPDATE custom_design_requests SET status='quality_check',version=version+1 WHERE id=?",[$id]);
                }elseif($kind==='request'&&in_array($action,['qc_pass','qc_fail'],true)&&$stage==='quality_check'){
                    $checks=$in['checks']??[];if(!is_array($checks)||array_diff($checks,array_keys(AdminOperations::QC)))throw new DomainException('Choose valid QC checks.');
                    if($action==='qc_pass'&&count(array_unique($checks))!==count(AdminOperations::QC))throw new DomainException('Complete every QC check before passing.');
                    $ops->query('UPDATE admin_order_work SET qc_state=?,qc_checks=?,qc_notes=? WHERE order_kind=? AND order_id=?',[$action==='qc_pass'?'pass':'fail',json_encode($checks),AdminOperations::text($in,'qc_notes',1500,true),$kind,$id]);
                    if($action==='qc_fail'){$next='production';$ops->query("UPDATE custom_design_requests SET status='in_production',version=version+1 WHERE id=?",[$id]);}
                    else $next='packing';
                }elseif($kind==='ready'&&$action==='pack'&&$stage==='confirmed')$next='packing';
                elseif($action==='ship'&&$stage==='packing'){
                    $ops->query('UPDATE admin_order_work SET courier=?,tracking=? WHERE order_kind=? AND order_id=?',[AdminOperations::text($in,'courier',100,true),AdminOperations::text($in,'tracking',160,true),$kind,$id]);$next='shipped';
                    if($kind==='request')$ops->query("UPDATE custom_design_requests SET status='shipped',version=version+1 WHERE id=?",[$id]);
                }elseif($action==='deliver'&&$stage==='shipped'){
                    $in['reason']=AdminOperations::text($in,'reason',500);
                    if(trim($work['courier'])===''||trim($work['tracking'])==='')throw new DomainException('Shipment details are missing. Ask Admin to correct the shipment record before confirming delivery.');
                    $now=(string)$ops->query('SELECT NOW()')->fetchColumn();
                    $inputDate=AdminOperations::text($in,'delivered_at',19);
                    $delivered=$inputDate===''?new DateTimeImmutable($now):DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$inputDate);
                    if(!$delivered||($inputDate!==''&&$delivered->format('Y-m-d\TH:i')!==$inputDate))throw new DomainException('Choose a valid delivery date and time.');
                    $shipped=$ops->query("SELECT MAX(created_at) FROM admin_audit WHERE order_kind=? AND order_id=? AND action IN ('Order shipped','Admin backup: Order shipped','Admin handled: Order shipped')",[$kind,$id])->fetchColumn();
                    $earliest=max((string)$order['created_at'],(string)$shipped);
                    if($delivered->format('Y-m-d H:i:s')>$now||$delivered->format('Y-m-d H:i')<substr($earliest,0,16))throw new DomainException('Delivery must be after shipment and cannot be in the future.');
                    $next='delivered';$ops->query('UPDATE admin_order_work SET delivered_at=? WHERE order_kind=? AND order_id=?',[$delivered->format('Y-m-d H:i:s'),$kind,$id]);
                    $deliveryMessage='Delivered '.$delivered->format('M j, Y g:i a').' · '.$work['courier'].' · Tracking '.$work['tracking'].($in['reason']!==''?' · '.$in['reason']:'');
                }elseif($action==='complete'&&$stage==='delivered'&&!empty($work['delivered_at'])&&$paid)$next='completed';
                else throw new DomainException('This action is unavailable at the current stage.');
            }
            if($next==='completed'&&$kind==='request')$ops->query("UPDATE custom_design_requests SET status='completed',version=version+1 WHERE id=?",[$id]);
            $ops->query('UPDATE admin_order_work SET fulfillment=?,version=version+1 WHERE order_kind=? AND order_id=?',[$next,$kind,$id]);
            $table=$kind==='ready'?'ready_pair_orders':'custom_design_requests';$ops->query("UPDATE $table SET updated_at=NOW() WHERE id=?",[$id]);
            $label=['inspection_issue'=>'Inspection issue reported','delivery_issue'=>'Delivery issue reported','exception_continue'=>'Inspection continuation approved','exception_retry'=>'Delivery retry approved','exception_return'=>'Return arranged','return_received'=>'Return received','confirm_assign'=>($in['assignee']??null)!=='admin' ? 'Order confirmed and assigned' : 'Order confirmed for Admin handling','receive_shoes'=>'Shoes received','inspect_shoes'=>'Shoes inspected','start_production'=>'Production started','quality_check'=>'Quality check started','qc_pass'=>'Quality check passed','qc_fail'=>'qc fail','pack'=>'Packing started','ship'=>'Order shipped','deliver'=>'Order delivered','complete'=>'Order completed','cod_report'=>'COD collection reported'][$action]??str_replace('_',' ',$action);
            if($kind==='request'&&!in_array($action,['work_notes','reassign'],true))$ops->query('INSERT INTO custom_request_events(request_id,actor_id,label,message) VALUES(?,?,?,?)',[$id,$actor,$label==='qc fail'?'Rework recorded':$label,$deliveryMessage]);
            $backup=$admin&&in_array($action,['receive_shoes','inspect_shoes','start_production','quality_check','qc_pass','qc_fail','pack','ship','deliver','complete','cod_report','inspection_issue','delivery_issue','return_received'],true);
            $executionMode = $backup ? ($work['assignee'] ? 'admin_backup' : 'admin_handled') : ($admin ? 'admin_decision' : 'assigned_staff');
            $prefix = $backup ? ($work['assignee'] ? 'Admin backup: ' : 'Admin handled: ') : '';
            $ops->audit($actor,$kind,$id,$prefix.$label,$before,$ops->work($kind,$order)+['reason'=>$in['reason']??'','execution_mode'=>$executionMode]);
            $this->db->commit();
        }catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
}
