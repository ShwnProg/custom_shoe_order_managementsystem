<?php
/** @var PDO $conn */
$ops=new AdminOperations($conn);$checks=0;
$check=static function(bool $ok,string $message)use(&$checks):void{if(!$ok)throw new RuntimeException($message);$checks++;};
$deny=static function(Closure $fn)use($check):void{try{$fn();}catch(DomainException){$check(true,'denied');return;}throw new RuntimeException('Expected a denied action.');};
$conn->exec("UPDATE users SET role='staff' WHERE user_id=3");
$staffB=(new StaffAccounts($conn))->create(1,['firstname'=>'Return','lastname'=>'Inspector','email'=>'returns@example.test','password'=>getenv('FIXTURE_PASSWORD'),'confirm_password'=>getenv('FIXTURE_PASSWORD')]);
$conn->exec('UPDATE product_variants SET stock_quantity=80 WHERE id IN (10036,10136)');
$details=['contact_name'=>'Test customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Test delivery address'];
$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/white-court-pair-preview.png')];
$make=function(string $source='ready',string $method='card',bool $delivered=false)use($conn,$ops,$details,$image):array{
 $key=bin2hex(random_bytes(16));$kind=$source==='ready'?'ready':'request';$requests=new CustomDesignRequests($conn);
 if($source==='ready')$id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>$key,'payment_method'=>$method,'delivery_centavos'=>'12500'],12500);
 elseif($source==='studio'){
  $shoe=StudioCatalog::snapshot(json_decode(getenv('REFUND_CONFIG'),true),1);$id=StudioOrders::place($conn,2,['user'=>2,'key'=>$key,'quantities'=>[],'designs'=>['refund'=>['source'=>'studio','shoe'=>$shoe,'images'=>['reference'=>$image],'notes'=>'Refund test']]],$details+['checkout_key'=>$key,'payment_method'=>$method,'delivery_centavos'=>'12500','design_prices'=>['refund'=>(string)$shoe['pricing']['lineCentavos']]],12500)[0];
 }else{
  $shoe=$source==='own'?[]:array_values(array_filter($requests->catalog(),fn($v)=>(int)$v['id']===10136))[0];$id=$requests->submit(2,$key,['source'=>$source,'shoe'=>$shoe+['request_details'=>$details],'notes'=>'Refund test','images'=>['reference'=>$image]]);
  $o=$requests->find($id,null);$requests->change($id,1,true,$o['version'],'quote',['customization_cost'=>'500','delivery_cost'=>'125','shoe_instructions'=>'Send your shoes for inspection.']);$o=$requests->find($id,null);$requests->change($id,2,false,$o['version'],'accept',['payment_method'=>$method]);
 }
 $order=$ops->order($kind,$id);$amount=(int)$order['due_centavos'];$paykey=bin2hex(random_bytes(16));
 if($method==='card'){
  $conn->beginTransaction();(new OrderReservations($conn))->ensure($kind,$order,2);$conn->commit();
  $ops->query("INSERT INTO stripe_card_payments(id,order_kind,order_id,user_id,amount_centavos,intent_id,state,environment) VALUES(?,?,?,2,?,?,'succeeded','test')",[$paykey,$kind,$id,$amount,'pi_fixture'.$paykey]);
 }
 $ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,status,payment_date,submitted_by,verified_by,verified_at,submission_key) VALUES(?,?,'payment',?,?,'verified',CURRENT_DATE(),1,1,NOW(),?)",[$kind,$id,$amount,$method,$paykey]);
 if($kind==='ready')$ops->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?",[$id]);else $ops->query('UPDATE custom_design_requests SET payment_verified=1 WHERE id=?',[$id]);
 $ops->work($kind,$ops->order($kind,$id),true);
 if($delivered)$ops->query("UPDATE admin_order_work SET fulfillment='completed',confirmed_at=NOW(),delivered_at=NOW(),stock_state='consumed',assignee=3 WHERE order_kind=? AND order_id=?",[$kind,$id]);
 return [$kind,$id,$amount];
};
$provider=[];$calls=0;$pending=false;$fail=false;$timeout=false;
$transport=function($method,$path,$fields,$key)use(&$provider,&$calls,&$pending,&$fail,&$timeout):array{
 if($method==='POST'){
  $calls++;$id='re_'.substr(hash('sha256',$key),0,20);
  $provider[$id]??=['id'=>$id,'object'=>'refund','currency'=>'php','amount'=>$fields['amount'],'payment_intent'=>$fields['payment_intent'],'metadata'=>$fields['metadata'],'status'=>$pending?'pending':($fail?'failed':'succeeded')];
  if($timeout){$timeout=false;throw new DomainException('Simulated connection timeout.');}return $provider[$id];
 }
 return $provider[basename($path)];
};
$service=new RefundRequests($conn,$transport);
$act=function($id,$action,$input=[],$actor=1,$photos=[])use($service):void{$r=$service->access($id,$actor);$service->act($id,$actor,$action,$input+['version'=>(string)$r['version']],$photos);};
$submit=function($order,$photos=[])use($service):int{return $service->submit($order[0],$order[1],2,['submission_key'=>bin2hex(random_bytes(16)),'reason'=>'defective','description'=>'Customer reports a visible defect'],$photos);};
$orders=[];
foreach(['ready','studio','own','catalog'] as $source){
 $o=$make($source);$orders[]=$o;$r=$submit($o);$check(RefundRequests::blocked($conn,$o[0],$o[1]),'request blocks shipment for '.$source);
 $deny(fn()=>$submit($o));$deny(fn()=>$service->access($r,3));$deny(fn()=>$act($r,'approve_refund',['amount'=>'1','decision'=>'Not Staff authority'],3));
 $w=$ops->work($o[0],$ops->order($o[0],$o[1]));$deny(fn()=>(new DeliveryWorkflow($conn))->act($o[0],$o[1],1,'confirm_assign',['work_version'=>(string)$w['version'],'assignee'=>'3']));
 $ops->query('UPDATE admin_order_work SET assignee=3 WHERE order_kind=? AND order_id=?',[$o[0],$o[1]]);
 $deny(fn()=>$act($r,'approve_refund',['amount'=>'1','decision'=>'Wrong Staff'],$staffB));
 $deny(fn()=>$act($r,'approve_refund',['amount'=>'1','decision'=>'Customer cannot approve'],2));
 $act($r,'approve_refund',['amount'=>number_format($o[2]/100,2,'.',''),'decision'=>'Cancellation accepted.'],3);
 $check($ops->order($o[0],$o[1])['status']==='cancelled','approval cancels '.$source);$check($ops->totals($o[0],$o[1])['refund_pending']===$o[2],'approved payout reserved');
 $deny(fn()=>$service->process($r,$staffB));$service->process($r,3);$check($service->access($r,3)['status']==='refunded','Assigned Staff processes Stripe refund');$service->process($r,3);
 $check($ops->totals($o[0],$o[1])['refunded']===$o[2],'refund credited once');
}
$check($calls===4,'repeat processing never repeats a succeeded provider call');
$delivered=$make('ready','cod',true);$deny(fn()=>$submit($delivered));$r=$submit($delivered,[$image]);
$deny(fn()=>$act($r,'approve_return',['decision'=>'Return first.','assignee'=>'2','return_instructions'=>'Return address']));
$check((int)$service->access($r,3)['assignee']===3,'request automatically assigned to order Staff');
$act($r,'approve_return',['decision'=>'Return first.','return_instructions'=>'Return to the test shop.'],3);
$deny(fn()=>$act($r,'receive',[], $staffB));$act($r,'receive',[],3);
$deny(fn()=>$act($r,'approve_refund',['amount'=>'100','decision'=>'Inspect first.']));
$act($r,'inspect',['inspection'=>'PRIVATE_INSPECTION: defect confirmed'],3,[$image]);
$beforeStock=$conn->query('SELECT SUM(stock_quantity) FROM product_variants')->fetchColumn();
$act($r,'approve_refund',['amount'=>'100','decision'=>'Partial refund approved after inspection.'],3);
$deny(fn()=>$act($r,'process',[],3));$deny(fn()=>$act($r,'cod_paid',['method'=>'bank','reference'=>'COD-PAYOUT','payment_date'=>date('Y-m-d')]));
$act($r,'cod_paid',['method'=>'bank','reference'=>'COD-PAYOUT','payment_date'=>date('Y-m-d'),'external_completed'=>'1'],3);
$check($ops->totals($delivered[0],$delivered[1])['refunded']===10000,'COD payout recorded');$check($conn->query('SELECT SUM(stock_quantity) FROM product_variants')->fetchColumn()===$beforeStock,'refund never restocks a physical return');
$check($ops->work($delivered[0],$ops->order($delivered[0],$delivered[1]))['fulfillment']==='completed','completed fulfillment preserved');
$adminReturn=$make('ready','cod',true);
$ops->query("UPDATE admin_order_work SET assignee=NULL WHERE order_kind=? AND order_id=?",[$adminReturn[0],$adminReturn[1]]);
$adminRequest=$submit($adminReturn,[$image]);
$act($adminRequest,'approve_return',['assignee'=>'','decision'=>'Return approved.','return_instructions'=>'Return the shoes to VELTRA.']);
$check($service->access($adminRequest,1)['assignee']===null,'Admin can approve a return without assigning Staff');
$deny(fn()=>$act($adminRequest,'receive',[],3));
$act($adminRequest,'receive');
$act($adminRequest,'inspect',['inspection'=>'Admin verified the condition.'],1,[$image]);
$act($adminRequest,'approve_refund',['amount'=>'50','decision'=>'Inspection confirmed.']);
$act($adminRequest,'cod_paid',['method'=>'bank','reference'=>'ADMIN-REFUND','payment_date'=>date('Y-m-d'),'external_completed'=>'1']);
$check($service->access($adminRequest,1)['status']==='refunded','Admin can complete an unassigned return and refund');
$deny(fn()=>$act($r,'cod_paid',['method'=>'bank','reference'=>'COD-PAYOUT-2','payment_date'=>date('Y-m-d'),'external_completed'=>'1']));
$old=$make('ready','card',true);$ops->query("UPDATE admin_order_work SET delivered_at=DATE_SUB(NOW(),INTERVAL 8 DAY) WHERE order_kind=? AND order_id=?",[$old[0],$old[1]]);$deny(fn()=>$submit($old,[$image]));
$boundary=$make('ready','card',true);$ops->query("UPDATE admin_order_work SET delivered_at=DATE_SUB(DATE_SUB(NOW(),INTERVAL 7 DAY),INTERVAL 1 MINUTE) WHERE order_kind=? AND order_id=?",[$boundary[0],$boundary[1]]);$deny(fn()=>$submit($boundary,[$image]));
$inside=$make('ready','card',true);$ops->query("UPDATE admin_order_work SET delivered_at=DATE_ADD(DATE_SUB(NOW(),INTERVAL 7 DAY),INTERVAL 1 MINUTE) WHERE order_kind=? AND order_id=?",[$inside[0],$inside[1]]);$check($service->eligibility($inside[0],$ops->order($inside[0],$inside[1]))['type']==='return','seven-day window uses database delivery clock');
$onTime=$make('ready','card',true);$pending=true;$rPending=$submit($onTime,[$image]);$act($rPending,'approve_refund',['amount'=>'100','decision'=>'Refund without requiring return.']);$service->process($rPending,1);
$check($service->access($rPending,1)['status']==='processing','pending Stripe refund is not marked paid');$check($ops->totals($onTime[0],$onTime[1])['refunded']===0,'pending refund not credited early');
$part=$ops->query('SELECT * FROM refund_request_parts WHERE request_id=?',[$rPending])->fetch(PDO::FETCH_ASSOC);$provider[$part['provider_id']]['status']='succeeded';
$event=['type'=>'refund.updated','livemode'=>false,'data'=>['object'=>$provider[$part['provider_id']]]];$service->handleEvent($event);$service->handleEvent($event);
$check($service->access($rPending,1)['status']==='refunded','signed handler event settles pending refund once');
$event['data']['object']['status']='pending';$service->handleEvent($event);$check($service->access($rPending,1)['status']==='refunded','old event cannot regress success');
$pending=false;$uncertain=$make();$rTimeout=$submit($uncertain);$act($rTimeout,'approve_refund',['amount'=>'100','decision'=>'Cancel approved.']);$timeout=true;$deny(fn()=>$service->process($rTimeout,1));$service->process($rTimeout,1);$check($service->access($rTimeout,1)['status']==='refunded','timeout recovers with same provider key');
$terminal=$make();$rFailed=$submit($terminal);$act($rFailed,'approve_refund',['amount'=>'100','decision'=>'Cancellation approved.']);$fail=true;$service->process($rFailed,1);$check($service->access($rFailed,1)['status']==='failed','provider failure stays unresolved');$fail=false;$service->process($rFailed,1,true);$check($service->access($rFailed,1)['status']==='refunded','confirmed terminal failure permits a fresh attempt');
$unknown=$make();$rUnknown=$submit($unknown);$act($rUnknown,'approve_refund',['amount'=>'100','decision'=>'Cancellation approved.']);$timeout=true;$deny(fn()=>$service->process($rUnknown,1));$ops->query('UPDATE refund_request_parts SET started_at=DATE_SUB(NOW(),INTERVAL 24 HOUR) WHERE request_id=?',[$rUnknown]);$oldCalls=$calls;$deny(fn()=>$service->process($rUnknown,1,true));$check($oldCalls===$calls,'uncertain outcome cannot repeat payout after idempotency window');
$badEvent=$event;$badEvent['livemode']=true;$deny(fn()=>$service->handleEvent($badEvent));
$unknownPart=$ops->query('SELECT id FROM refund_request_parts WHERE request_id=?',[$rUnknown])->fetchColumn();$remoteId=null;foreach($provider as $remote){if(($remote['metadata']['veltra_refund_part']??'')===$unknownPart)$remoteId=$remote['id'];}$check(is_string($remoteId),'provider created refund before interrupted response');$act($rUnknown,'reconcile',['provider_id'=>$remoteId]);$check($service->access($rUnknown,1)['status']==='refunded','provider reconciliation recovers an expired uncertain outcome without a new payout');
$rejected=$make();$rRejected=$submit($rejected);$act($rRejected,'reject',['decision'=>'Please contact support for clarification.']);$check(!RefundRequests::blocked($conn,$rejected[0],$rejected[1]),'rejection resumes order');
$overflow=$make();$rOverflow=$submit($overflow);$deny(fn()=>$act($rOverflow,'approve_refund',['amount'=>'999999','decision'=>'Too much.']));$check($ops->order($overflow[0],$overflow[1])['status']!=='cancelled','failed approval rolls cancellation back');
$act($rOverflow,'reassign',['assignee'=>'3']);
$deny(fn()=>$act($rOverflow,'reassign',['assignee'=>(string)$staffB],3));
$act($rOverflow,'reassign',['assignee'=>(string)$staffB]);
$deny(fn()=>$act($rOverflow,'approve_refund',['amount'=>'1','decision'=>'Former handler'],3));
$check((int)$service->requireHandler($rOverflow,$staffB)['assignee']===$staffB,'reassignment transfers financial responsibility');
$accountVersion=(string)$ops->query('SELECT session_version FROM users WHERE user_id=?',[$staffB])->fetchColumn();
$deny(fn()=>(new StaffAccounts($conn))->change(1,['staff_id'=>(string)$staffB,'account_action'=>'deactivate','account_version'=>$accountVersion]));
$act($rOverflow,'reassign',['assignee'=>'3']);
$expected=(int)$ops->query('SELECT COUNT(*) FROM refund_requests r LEFT JOIN admin_order_work w ON w.order_kind=r.order_kind AND w.order_id=r.order_id WHERE COALESCE(r.assignee,w.assignee)=3')->fetchColumn();
$check($service->listing(3,'','all',1)['total']===$expected&&$service->listing($staffB,'','all',1)['total']===0,'Staff sees assigned requests only');
$check($service->listing(3,'VP-'.str_pad((string)$delivered[1],5,'0',STR_PAD_LEFT),'all',1)['total']===1,'Staff can find a return by the displayed order reference');
$httpOrder=$make('ready','cod',true);
echo json_encode(['checks'=>$checks,'orders'=>$orders,'delivered'=>$delivered,'old'=>$old,'return_id'=>$r,'staff_b'=>$staffB,'rejected'=>$rRejected,'http_order'=>$httpOrder,'real_money'=>false]);
