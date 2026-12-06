<?php
/**
 * Fixture database connection supplied by the test runner.
 * @var PDO $conn
 */
$ops=new AdminOperations($conn);$workflow=new DeliveryWorkflow($conn);$requests=new CustomDesignRequests($conn);$checks=0;
$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$deny=function($fn)use($check){try{$fn();}catch(DomainException){$check(true,'denied');return;}throw new RuntimeException('Expected rejection');};
$conn->exec("UPDATE product_variants SET stock_quantity=100 WHERE id=10036");
$account=new StaffAccounts($conn);
$staffInput=['firstname'=>'Created','lastname'=>'Staff','email'=>'created-staff@example.test','password'=>'Staff-password-47','confirm_password'=>'Staff-password-47'];
$deny(fn()=>$account->create(2,$staffInput));
$deny(fn()=>$account->create(1,array_replace($staffInput,['confirm_password'=>'wrong'])));
$created=$account->create(1,$staffInput);
$createdUser=$ops->query('SELECT * FROM users WHERE user_id=?',[$created])->fetch(PDO::FETCH_ASSOC);
$check($createdUser['role']==='staff'&&(int)$createdUser['active']===1&&password_verify($staffInput['password'],$createdUser['password']),'Admin creates hashed dedicated Staff login');
$deny(fn()=>$account->create(1,$staffInput));
$deny(fn()=>$account->create(1,array_replace($staffInput,['email'=>'customer@example.test'])));
$deny(fn()=>$account->change(1,['staff_id'=>'2','account_action'=>'grant','account_version'=>'1']));
$check($ops->query('SELECT role FROM users WHERE user_id=2')->fetchColumn()==='customer','Customer stays Customer');
$account->change(1,['staff_id'=>(string)$created,'account_action'=>'deactivate','account_version'=>(string)$createdUser['session_version']]);
$check(!DeliveryWorkflow::staff($conn,$created),'deactivated Staff denied');
$account->change(1,['staff_id'=>(string)$created,'account_action'=>'activate','account_version'=>(string)((int)$createdUser['session_version']+1)]);
$check(DeliveryWorkflow::staff($conn,$created),'Staff reactivated');
$conn->exec("UPDATE users SET role='staff',session_version=2 WHERE user_id=3");
$conn->exec("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) SELECT 'Second','Staff','second@example.test',password,'09123456789','2000-01-01','staff' FROM users WHERE user_id=3");$second=(int)$conn->lastInsertId();
$details=['contact_name'=>'Workflow Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Demo street, Maasin'];
$act=function($kind,$id,$action,$in=[],$actor=3)use($ops,$workflow){$work=$ops->work($kind,$ops->order($kind,$id));$workflow->act($kind,$id,$actor,$action,$in+['work_version'=>(string)$work['version']]);};
$renderWorkflow=function($kind,$id,$actor=3)use($conn,$ops){$wfKind=$kind;$wfOrder=$ops->order($kind,$id);$currentUser=['user_id'=>$actor];ob_start();require 'views/customer/components/delivery-workflow-panel.php';return ob_get_clean();};
$remote=[];$serial=0;
$transport=function($method,$path,$fields,$key)use(&$remote,&$serial){
 if($method==='POST'&&$path==='payment_intents'){$id='pi_delivery'.(++$serial);return $remote[$id]=['id'=>$id,'livemode'=>false,'currency'=>'php','amount'=>$fields['amount'],'amount_received'=>0,'metadata'=>$fields['metadata'],'status'=>'requires_payment_method','client_secret'=>'test_secret'];}
 $id=explode('/',$path)[1];if($method==='POST')$remote[$id]['status']='canceled';return $remote[$id];
};$gateway=new StripeCardPayments($conn,$transport);
$config=json_decode(getenv('DELIVERY_CONFIG'),true);$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/white-court-pair-preview.png')];$orders=[];
foreach(['ready','studio','reference','catalog'] as $category)foreach(['card','cod'] as $method){
 $kind=$category==='ready'?'ready':'request';$key=bin2hex(random_bytes(16));
 if($category==='ready'){
  $in=$details+['checkout_key'=>$key,'payment_method'=>$method,'delivery_centavos'=>'12500'];$ready=new ReadyPairOrders($conn);$id=$ready->createLines(2,[10036=>1],[10036=>'820000'],$in,12500);
  $check($id===$ready->createLines(2,[10036=>1],[10036=>'820000'],$in,12500),'checkout retry reuses order');
 }elseif($category==='studio'){
  $shoe=StudioCatalog::snapshot($config,1);$draft=['user'=>2,'key'=>$key,'quantities'=>[],'designs'=>['test'=>['source'=>'studio','shoe'=>$shoe,'notes'=>'Exact design','images'=>['reference'=>$image]]]];
  $in=$details+['checkout_key'=>$key,'payment_method'=>$method,'delivery_centavos'=>'12500','design_prices'=>['test'=>(string)$shoe['pricing']['lineCentavos']]];
  $id=StudioOrders::place($conn,2,$draft,$in,12500)[0];$check(StudioOrders::place($conn,2,$draft,$in,12500)[0]===$id,'3D retry reuses order');
 }else{
  $id=$requests->submit(2,$key,['source'=>$category==='catalog'?'catalog':'own','shoe'=>$category==='catalog'?array_replace(array_values(array_filter($requests->catalog(),fn($v)=>(int)$v['id']===10036))[0],['request_details'=>$details]):['request_details'=>$details],'notes'=>'Reference details','images'=>['reference'=>$image]]);
  $r=$requests->find($id,null);$requests->change($id,1,true,$r['version'],'quote',['customization_cost'=>'1000','delivery_cost'=>'125','shoe_instructions'=>'Customer ships shoes to VELTRA; customer pays inbound postage.','message'=>'Accepted scope']);
  $r=$requests->find($id,null);$requests->change($id,2,false,$r['version'],'accept',['payment_method'=>$method]);
 }
 $orders[]=[$kind,$id];$check(DeliveryWorkflow::managed($ops->order($kind,$id)),'new workflow marker');
 $deny(fn()=>$act($kind,$id,'confirm_assign',['assignee'=>'3'],3));
 if($method==='card'){
  $deny(fn()=>$act($kind,$id,'confirm_assign',['assignee'=>'3'],1));
  $attempt=$gateway->start($kind,$id,2);$again=$gateway->start($kind,$id,2);$check($attempt['attempt']===$again['attempt'],'same payment attempt');
  $intent=$gateway->attempt($attempt['attempt'])['intent_id'];$remote[$intent]['status']='succeeded';$remote[$intent]['amount_received']=$remote[$intent]['amount'];$gateway->refresh($attempt['attempt'],2);$gateway->refresh($attempt['attempt'],2);
  $check($ops->totals($kind,$id)['received']===(int)$ops->order($kind,$id)['due_centavos'],'exactly one Stripe collection');
 }else $deny(fn()=>$gateway->start($kind,$id,2));
 $act($kind,$id,'confirm_assign',['assignee'=>'3'],1);
 $deny(fn()=>$account->change(1,['staff_id'=>'3','account_action'=>'deactivate','account_version'=>'2']));
 $work=$ops->work($kind,$ops->order($kind,$id));$workflow->act($kind,$id,1,'reassign',['assignee'=>(string)$second,'reason'=>'Cover workshop shift','work_version'=>(string)$work['version']]);
 $deny(fn()=>$workflow->access($kind,$id,3));$check((int)$workflow->access($kind,$id,$second)['id']===$id,'new assignee gets access');
 $deny(fn()=>$workflow->act($kind,$id,1,'reassign',['assignee'=>'3','reason'=>'stale','work_version'=>(string)$work['version']]));
 $act($kind,$id,'reassign',['assignee'=>'3','reason'=>'Return to original Staff'],1);
 if($category==='reference'){
  $deny(fn()=>$act($kind,$id,'start_production'));$act($kind,$id,'receive_shoes',['receipt_notes'=>'Pair received in good condition']);$act($kind,$id,'inspect_shoes',['receipt_notes'=>'Suitable for agreed customization']);
 }
 if($kind==='request'){
  $act($kind,$id,'start_production');$act($kind,$id,'quality_check');
  $deny(fn()=>$act($kind,$id,'ship',['courier'=>'Demo courier','tracking'=>'demo']));
  $deny(fn()=>$act($kind,$id,'qc_pass',['checks'=>['size'],'qc_notes'=>'Incomplete']));
  $act($kind,$id,'qc_fail',['checks'=>['size'],'qc_notes'=>'Rework finish']);$act($kind,$id,'quality_check');$act($kind,$id,'qc_pass',['checks'=>array_keys(AdminOperations::QC),'qc_notes'=>'All checks passed']);
 }else $act($kind,$id,'pack');
 $act($kind,$id,'ship',['courier'=>'Demo courier','tracking'=>'TRACK-'.$kind.$id]);
 $screen=$renderWorkflow($kind,$id);$check(str_contains($screen,'Completion requirements')&&str_contains($screen,'disabled aria-describedby="completion-help"'),'completion stays visible with delivery blocker');
 $future=(new DateTimeImmutable((string)$conn->query('SELECT NOW()')->fetchColumn()))->modify('+1 day')->format('Y-m-d\TH:i');
 $deny(fn()=>$act($kind,$id,'deliver',['delivered_at'=>$future]));
 $deny(fn()=>$act($kind,$id,'deliver',['delivered_at'=>'invalid-date']));
 $check(str_contains($screen,'data-delivery-dialog')&&str_contains($screen,'Notes (optional)')&&!str_contains($screen,'Actual delivery date and courier confirmation'),'delivery confirmation reuses shipment details');
 $act($kind,$id,'deliver');
 $deliveredWork=$ops->work($kind,$ops->order($kind,$id));
 $check(!empty($deliveredWork['delivered_at'])&&$deliveredWork['tracking']==='TRACK-'.$kind.$id,'delivery stores automatic date and retains tracking without notes');
 if($method==='cod'){
  $screen=$renderWorkflow($kind,$id);$check(str_contains($screen,'Report COD collection')&&str_contains($screen,'Payment pending'),'unpaid delivery explains collection next step');
  $deny(fn()=>$act($kind,$id,'complete'));$amount=number_format($ops->order($kind,$id)['due_centavos']/100,2,'.','');
  $report=['amount'=>$amount,'payment_date'=>date('Y-m-d'),'reference'=>'COD-'.$kind.$id,'reason'=>'Courier cash collection report','submission_key'=>bin2hex(random_bytes(16))];$act($kind,$id,'cod_report',$report);
  $screen=$renderWorkflow($kind,$id);$check(str_contains($screen,'Verify COD receipt')&&str_contains($screen,'COD reported'),'Staff can verify the reported collection');
  $flowRows=OrderFlow::page($conn,null,[],100)['rows'];$flowRow=array_values(array_filter($flowRows,static fn($row)=>$row['kind']===$kind&&(int)$row['id']===$id))[0];
  $check((int)$flowRow['flow_admin']===0&&(int)$flowRow['flow_staff']===1,'assigned COD verification belongs to Staff queue');
  $adminScreen=$renderWorkflow($kind,$id,1);$check(str_contains($adminScreen,'Admin backup actions')&&str_contains($adminScreen,'value="cod_verify"'),'Admin retains backup verification');
  $deny(fn()=>$act($kind,$id,'cod_report',$report));$check($ops->totals($kind,$id)['received']===0,'report does not verify money');
  $pid=$ops->query("SELECT id FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'",[$kind,$id])->fetchColumn();
  if($kind==='ready'){
   $reviewWork=$ops->work($kind,$ops->order($kind,$id));
   $ops->reviewAssignedCod($kind,$id,3,['payment_id'=>(string)$pid,'work_version'=>(string)$reviewWork['version'],'reason'=>'Courier remittance reference needs correction'],false);
   $check($ops->totals($kind,$id)['received']===0,'rejected COD never credits money');
   $report['submission_key']=bin2hex(random_bytes(16));$act($kind,$id,'cod_report',$report);
   $pid=$ops->query("SELECT id FROM admin_payments WHERE order_kind=? AND order_id=? AND status='pending'",[$kind,$id])->fetchColumn();
  }
  $work=$ops->work($kind,$ops->order($kind,$id));$deny(fn()=>$ops->act($kind,$id,3,true,'payment_verify',['payment_id'=>(string)$pid,'work_version'=>(string)$work['version']]));
  $deny(fn()=>$ops->reviewAssignedCod($kind,$id,2,['payment_id'=>(string)$pid,'work_version'=>(string)$work['version'],'reason'=>'Not authorized','received_confirmed'=>'1'],true));
  $deny(fn()=>$ops->reviewAssignedCod($kind,$id,$second,['payment_id'=>(string)$pid,'work_version'=>(string)$work['version'],'reason'=>'Wrong Staff','received_confirmed'=>'1'],true));
  $deny(fn()=>$ops->reviewAssignedCod($kind,$id,3,['payment_id'=>(string)$pid,'work_version'=>(string)$work['version'],'reason'=>'Not received'],true));
  $ops->reviewAssignedCod($kind,$id,3,['payment_id'=>(string)$pid,'reason'=>'Remittance received','received_confirmed'=>'1','work_version'=>(string)$work['version']],true);
  $deny(fn()=>$ops->reviewAssignedCod($kind,$id,3,['payment_id'=>(string)$pid,'reason'=>'Duplicate','received_confirmed'=>'1','work_version'=>(string)$work['version']],true));
 }
 $screen=$renderWorkflow($kind,$id);$check(str_contains($screen,'value="complete"')&&!str_contains($screen,'disabled aria-describedby="completion-help"'),'settled delivered order has actionable completion');
 $act($kind,$id,'complete');$check($ops->work($kind,$ops->order($kind,$id))['fulfillment']==='completed','delivered and settled completes');
}
$deny(fn()=>RequestDetails::validate(array_replace($details,['fulfillment'=>'pickup'])));
$deny(fn()=>(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],array_replace($details,['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'pickup','payment_method'=>'cod','delivery_centavos'=>'0']),12500));
$check((int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===96,'two ready orders and two catalog-reference orders deduct stock once');
// Catalog-reference COD reserves once and does not expire awaiting prepayment.
$catalog=$requests->submit(2,bin2hex(random_bytes(16)),['source'=>'catalog','shoe'=>['id'=>10036,'name'=>'Catalog reference','request_details'=>$details],'notes'=>'Catalog COD','images'=>['reference'=>$image]]);
$r=$requests->find($catalog,null);$requests->change($catalog,1,true,$r['version'],'quote',['customization_cost'=>'100','delivery_cost'=>'125']);
$r=$requests->find($catalog,null);$requests->change($catalog,2,false,$r['version'],'accept',['payment_method'=>'cod']);
$check($ops->work('request',$ops->order('request',$catalog))['reservation_expires_at']===null,'COD catalog hold does not expire awaiting payment');
$act('request',$catalog,'confirm_assign',['assignee'=>'3'],1);$act('request',$catalog,'start_production');
$work=$ops->work('request',$ops->order('request',$catalog));$ops->act('request',$catalog,1,true,'cancel',['work_version'=>(string)$work['version'],'reason'=>'Admin approved after reviewing production']);
$check((int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===95,'production cancellation does not restore consumed shoes');
$check($ops->totals('request',$catalog)['refunded']===0,'unpaid COD cancellation does not invent a refund');
$ready=new ReadyPairOrders($conn);$cancelled=$ready->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500'],12500);
$ready->cancel(2,$cancelled,'Changed before confirmation');$ready->cancel(2,$cancelled,'Retry');
$check((int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===95,'customer cancellation releases once');
// Delayed Card results record money for reconciliation without reopening orders.
$late=$ready->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'card','delivery_centavos'=>'12500'],12500);
$attempt=$gateway->start('ready',$late,2);$intent=$gateway->attempt($attempt['attempt'])['intent_id'];$gateway->close($attempt['attempt'],2);$ready->cancel(2,$late,'Payment cancelled');
$remote[$intent]['status']='succeeded';$remote[$intent]['amount_received']=$remote[$intent]['amount'];$gateway->refresh($attempt['attempt'],2);
$check($ops->order('ready',$late)['status']==='cancelled','late payment must not revive cancelled order');
$check($ops->totals('ready',$late)['received']===0,'late collection requires reconciliation');
$check((int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===95,'late result does not reserve stock again');
echo json_encode(['checks'=>$checks,'orders'=>$orders,'second_staff'=>$second,'real_money'=>false]);
