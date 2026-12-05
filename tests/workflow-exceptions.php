<?php
/**
 * Fixture database connection supplied by the test runner.
 * @var PDO $conn
 */
$ops=new AdminOperations($conn);$wf=new DeliveryWorkflow($conn);$requests=new CustomDesignRequests($conn);$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$deny=function($fn)use($check){try{$fn();}catch(DomainException){$check(true,'denied');return;}throw new RuntimeException('Expected denial');};
$conn->exec("UPDATE users SET role='staff' WHERE user_id=3");
$conn->exec('UPDATE product_variants SET stock_quantity=20 WHERE id=10036');
$pw=getenv('FIXTURE_PASSWORD');$staffB=(new StaffAccounts($conn))->create(1,['firstname'=>'Helper','lastname'=>'Staff','email'=>'helper@example.test','password'=>$pw,'confirm_password'=>$pw]);
$details=['contact_name'=>'Audit Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Test delivery address'];
$act=function($kind,$id,$action,$in=[],$actor=3)use($ops,$wf){$w=$ops->work($kind,$ops->order($kind,$id));$wf->act($kind,$id,$actor,$action,$in+['work_version'=>(string)$w['version']]);};
$adminAct=function($kind,$id,$action,$in=[])use($ops){$w=$ops->work($kind,$ops->order($kind,$id));$ops->act($kind,$id,1,true,$action,$in+['work_version'=>(string)$w['version']]);};
$ready=function()use($conn,$details,$act){$id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500'],12500);$act('ready',$id,'confirm_assign',['assignee'=>'3'],1);return $id;};
$ship=function($id)use($act){$act('ready',$id,'pack');$act('ready',$id,'ship',['courier'=>'Test Courier','tracking'=>'TRACK-'.$id]);};
$own=function()use($conn,$details,$requests,$act){$id=$requests->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>$details],'notes'=>'Own-shoe reference','images'=>[]]);$o=$requests->find($id,null);$requests->change($id,1,true,$o['version'],'quote',['customization_cost'=>'1000','delivery_cost'=>'125','shoe_instructions'=>'Ship shoes to VELTRA; customer pays inbound shipping.']);$o=$requests->find($id,null);$requests->change($id,2,false,$o['version'],'accept',['payment_method'=>'cod']);$act('request',$id,'confirm_assign',['assignee'=>'3'],1);$act('request',$id,'receive_shoes',['receipt_notes'=>'Pair physically received']);return $id;};
$countStaff=function($id)use($ops){return (int)$ops->query('SELECT COUNT(*) FROM admin_notifications WHERE user_id=?',[$id])->fetchColumn();};
// Inspection report pauses work, keeps the snapshot, and requires an Admin decision.
$inspection=$own();$snapshot=$ops->order('request',$inspection)['shoe_snapshot'];
$act('request',$inspection,'inspection_issue',['reason'=>'PRIVATE_INSPECTION_SENTINEL: material requires review']);
$deny(fn()=>$act('request',$inspection,'inspect_shoes',['receipt_notes'=>'Cannot bypass issue']));
$deny(fn()=>$act('request',$inspection,'start_production'));
$deny(fn()=>$act('request',$inspection,'exception_continue',['reason'=>'Not Admin']));
$work=$ops->work('request',$ops->order('request',$inspection));
$check(DeliveryWorkflow::paused($work),'inspection is paused');
$check(OrderFlow::page($conn,null,['stage'=>'admin'])['total']===1,'exception belongs to Admin queue');
$check(OrderFlow::page($conn,null,['stage'=>'staff'])['total']===0,'blocked exception is not Staff work');
$act('request',$inspection,'reassign',['assignee'=>(string)$staffB,'reason'=>'Inspection specialist'],1);
$deny(fn()=>$wf->access('request',$inspection,3));
$act('request',$inspection,'exception_continue',['reason'=>'Reviewed material; continue with agreed method'],1);
$work=$ops->work('request',$ops->order('request',$inspection));
$check(!DeliveryWorkflow::paused($work),'Admin resolution clears pause');
$deny(fn()=>$act('request',$inspection,'start_production',[],$staffB));
$act('request',$inspection,'inspect_shoes',['receipt_notes'=>'Inspected using approved approach'],$staffB);
$act('request',$inspection,'start_production',[],$staffB);
$check($ops->order('request',$inspection)['shoe_snapshot']===$snapshot,'inspection resolution preserves accepted design');
$check(OrderFlow::page($conn,null,['stage'=>'staff'])['total']===1,'assigned production belongs to Staff queue');
$check(OrderFlow::page($conn,null,['stage'=>'admin'])['total']===0,'assigned production does not inflate Admin queue');
// Inspection cancellation still requires arrangements for customer-owned shoes.
$cancelOwn=$own();$act('request',$cancelOwn,'inspection_issue',['reason'=>'Sole is unsuitable']);
$deny(fn()=>$adminAct('request',$cancelOwn,'cancel',['reason'=>'Cannot proceed']));
$adminAct('request',$cancelOwn,'cancel',['reason'=>'Cannot proceed','return_details'=>'Return original shoes by agreed courier.']);
$check($ops->order('request',$cancelOwn)['status']==='cancelled','own-shoe issue cancellation works');
// Failed shipment can be retried; Staff cannot resolve it or bypass its pause.
$retry=$ready();$ship($retry);$old=$ops->work('ready',$ops->order('ready',$retry));
$act('ready',$retry,'delivery_issue',['issue_type'=>'delivery_failed','reason'=>'Courier could not reach recipient']);
$deny(fn()=>$wf->act('ready',$retry,1,'exception_retry',['reason'=>'Stale form','work_version'=>(string)$old['version']]));
$deny(fn()=>$act('ready',$retry,'deliver',['reason'=>'Do not fake delivery']));
$deny(fn()=>$act('ready',$retry,'exception_retry',['reason'=>'Not Admin']));
$act('ready',$retry,'exception_retry',['reason'=>'Recipient confirmed another delivery attempt'],1);
$check($ops->work('ready',$ops->order('ready',$retry))['tracking']===$old['tracking'],'retry preserves tracking');
$act('ready',$retry,'deliver',['reason'=>'Recipient accepted shipment']);
// Partial remittance does not produce a completion-ready notification.
$before=$countStaff(3);
$report=function($id,$amount,$ref,$actor=3)use($act){$act('ready',$id,'cod_report',['amount'=>$amount,'payment_date'=>date('Y-m-d'),'reference'=>$ref,'reason'=>'Actual courier collection','submission_key'=>bin2hex(random_bytes(16))],$actor);};
$verify=function($id)use($ops,$adminAct){$p=(int)$ops->query("SELECT id FROM admin_payments WHERE order_kind='ready' AND order_id=? AND status='pending' ORDER BY id DESC LIMIT 1",[$id])->fetchColumn();$adminAct('ready',$id,'payment_verify',['payment_id'=>(string)$p,'reason'=>'Actual remittance verified']);return $p;};
$report($retry,'100.00','PARTIAL-'.$retry);$verify($retry);
$check($countStaff(3)===$before,'partial payment does not send ready notification');
$deny(fn()=>$act('ready',$retry,'complete'));
$report($retry,'8225.00','FINAL-'.$retry);
$act('ready',$retry,'reassign',['assignee'=>(string)$staffB,'reason'=>'Cover completion shift'],1);
$oldAssigneeCount=$countStaff(3);$newAssigneeCount=$countStaff($staffB);$pid=$verify($retry);
$check($countStaff(3)===$oldAssigneeCount,'previous assignee gets no payment-ready notice');
$check($countStaff($staffB)===$newAssigneeCount+1,'current active assignee gets ready notice');
$deny(fn()=>$adminAct('ready',$retry,'payment_verify',['payment_id'=>(string)$pid]));
$check($countStaff($staffB)===$newAssigneeCount+1,'repeated verification creates no duplicate notice');
// Insert shares the caller transaction and vanishes on rollback.
$conn->beginTransaction();$wf->notifyCompletionReady('ready',$retry,$pid+100000);$conn->rollBack();
$check($countStaff($staffB)===$newAssigneeCount+1,'rolled-back notifications are invisible');
$act('ready',$retry,'complete',[],$staffB);
// Physical return is mandatory before cancellation of a refused shipment.
$returned=$ready();$ship($returned);$stock=(int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn();
$act('ready',$returned,'delivery_issue',['issue_type'=>'delivery_refused','reason'=>'Recipient refused delivery']);
$deny(fn()=>$act('ready',$returned,'return_received',['reason'=>'Not arranged']));
$deny(fn()=>$adminAct('ready',$returned,'cancel',['reason'=>'Not physically returned']));
$act('ready',$returned,'exception_return',['reason'=>'Courier will return the original shipment'],1);
$deny(fn()=>$adminAct('ready',$returned,'cancel',['reason'=>'Still in transit']));
$act('ready',$returned,'return_received',['reason'=>'Returned pair physically received and condition recorded']);
$adminAct('ready',$returned,'cancel',['reason'=>'Close returned order after review']);
$check($ops->order('ready',$returned)['status']==='cancelled','returned order can close');
$check((int)$conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn()===$stock,'returned shoes are not automatically sellable');
$check($ops->totals('ready',$returned)['received']===0&&$ops->totals('ready',$returned)['refunded']===0,'return never invents payment or refund');
// Delivered-but-uncollected COD is different from remittance pending.
$uncollected=$ready();$ship($uncollected);$act('ready',$uncollected,'deliver',['reason'=>'Delivered but courier reported collection failure']);
$act('ready',$uncollected,'delivery_issue',['issue_type'=>'cod_uncollected','reason'=>'Customer did not pay courier']);
$deny(fn()=>$act('ready',$uncollected,'complete'));
$deny(fn()=>$act('ready',$uncollected,'cod_report',['amount'=>'8325.00']));
$deny(fn()=>$act('ready',$uncollected,'exception_retry',['reason'=>'No physical return yet'],1));
$act('ready',$uncollected,'exception_return',['reason'=>'Recover uncollected shipment'],1);
$act('ready',$uncollected,'return_received',['reason'=>'Recovered shoes physically received']);
$act('ready',$uncollected,'exception_retry',['reason'=>'Customer agreed to another shipment'],1);
$check($ops->work('ready',$ops->order('ready',$uncollected))['fulfillment']==='packing','returned retry requires packing and fresh shipment');
$check($ops->work('ready',$ops->order('ready',$uncollected))['delivered_at']===null,'old delivery does not authorize completion');
$act('ready',$uncollected,'ship',['courier'=>'New courier','tracking'=>'NEW-TRACK']);$act('ready',$uncollected,'deliver',['reason'=>'Fresh delivery and payment collected']);$report($uncollected,'8325.00','RECOVERED-'.$uncollected);$verify($uncollected);$act('ready',$uncollected,'complete');
// Paid Card delivery exceptions preserve the real collection and require separate refund handling.
$card=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'card','delivery_centavos'=>'12500'],12500);
$remote=[];$gateway=new StripeCardPayments($conn,function($method,$path,$fields,$key)use(&$remote){if($method==='POST'&&$path==='payment_intents')$remote=['id'=>'pi_exceptioncard','livemode'=>false,'currency'=>'php','amount'=>$fields['amount'],'amount_received'=>0,'metadata'=>$fields['metadata'],'status'=>'requires_payment_method','client_secret'=>'fixture_secret'];return $remote;});
$attempt=$gateway->start('ready',$card,2);$remote['status']='succeeded';$remote['amount_received']=$remote['amount'];$gateway->refresh($attempt['attempt'],2);
$act('ready',$card,'confirm_assign',['assignee'=>'3'],1);$ship($card);
$deny(fn()=>$act('ready',$card,'delivery_issue',['issue_type'=>'cod_uncollected','reason'=>'Not COD']));
$act('ready',$card,'delivery_issue',['issue_type'=>'delivery_refused','reason'=>'Card customer refused shipment']);$act('ready',$card,'exception_return',['reason'=>'Return shipment to VELTRA'],1);$act('ready',$card,'return_received',['reason'=>'Returned pair received']);$adminAct('ready',$card,'cancel',['reason'=>'Close returned Card order']);
$check($ops->totals('ready',$card)['received']===832500&&$ops->totals('ready',$card)['refunded']===0,'Card return preserves collections without issuing an automatic refund');

// Leave one paused order to inspect role-aware screens and queues over HTTP.
$pending=$ready();$ship($pending);$act('ready',$pending,'delivery_issue',['issue_type'=>'delivery_failed','reason'=>'PRIVATE_DELIVERY_SENTINEL']);
$deny(fn()=>$act('ready',$pending,'inspection_issue',['reason'=>'Wrong category']));
$deny(fn()=>$act('ready',$pending,'work_notes',['internal_notes'=>'Unauthorized'],2));
$check(OrderFlow::page($conn,null,['stage'=>'admin'])['total']===1,'only unresolved Admin decision is counted');
$check($ops->order('request',$inspection)['payment_verified']==0,'COD production does not imply payment');
echo json_encode(['checks'=>$checks,'inspection'=>$inspection,'pending'=>$pending,'completed'=>$retry,'returned'=>$returned,'helper'=>$staffB]);
