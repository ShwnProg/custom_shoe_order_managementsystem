<?php
/**
 * Fixture database connection supplied by the test runner.
 * @var PDO $conn
 */
$ops=new AdminOperations($conn);$requests=new CustomDesignRequests($conn);$checks=0;$orders=[];
$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$deny=function($fn)use($check){try{$fn();}catch(DomainException){$check(true,'rejected');return;}throw new RuntimeException('Expected rejection');};
$conn->exec('UPDATE product_variants SET stock_quantity=100 WHERE id IN (10036,10136)');
$details=['contact_name'=>'Test customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Disposable delivery address'];
$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/white-court-pair-preview.png')];
$config=json_decode(getenv('PAYMENT_METHOD_CONFIG'),true);
$change=function($kind,$id,$method,$owner=2)use($ops){$w=$ops->work($kind,$ops->order($kind,$id));$ops->act($kind,$id,$owner,false,'switch_payment_method',['payment_method'=>$method,'work_version'=>(string)$w['version']]);};
foreach(['ready','studio','own','catalog'] as $source){
 $key=bin2hex(random_bytes(16));$kind=$source==='ready'?'ready':'request';
 if($source==='ready')$id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],$details+['checkout_key'=>$key,'payment_method'=>'card','delivery_centavos'=>'12500'],12500);
 elseif($source==='studio'){
  $shoe=StudioCatalog::snapshot($config,1);$id=StudioOrders::place($conn,2,['user'=>2,'key'=>$key,'quantities'=>[],'designs'=>['test'=>['source'=>'studio','shoe'=>$shoe,'images'=>['reference'=>$image],'notes'=>'Test design']]],$details+['checkout_key'=>$key,'payment_method'=>'card','delivery_centavos'=>'12500','design_prices'=>['test'=>(string)$shoe['pricing']['lineCentavos']]],12500)[0];
 }else{
  $shoe=$source==='own'?[]:array_values(array_filter($requests->catalog(),fn($v)=>(int)$v['id']===10136))[0];
  $id=$requests->submit(2,$key,['source'=>$source,'shoe'=>$shoe+['request_details'=>$details],'notes'=>'Test reference','images'=>['reference'=>$image]]);
  $o=$requests->find($id,null);$requests->change($id,1,true,$o['version'],'quote',['customization_cost'=>'500','delivery_cost'=>'125','shoe_instructions'=>'Send your shoes for inspection.']);
  $o=$requests->find($id,null);$requests->change($id,2,false,$o['version'],'accept',['payment_method'=>'card']);
 }
 $orders[]=[$kind,$id];$before=$ops->order($kind,$id);$work=$ops->work($kind,$before);
 $stock=$conn->query('SELECT SUM(stock_quantity) FROM product_variants')->fetchColumn();
 $deny(fn()=>$change($kind,$id,'cod',3));$deny(fn()=>$change($kind,$id,'bank'));
 $change($kind,$id,'cod');$after=$ops->order($kind,$id);$w=$ops->work($kind,$after);
 $check($after['payment_method']==='cod','COD saved for '.$source);
 $check(empty($w['reservation_expires_at']),'COD disables unpaid expiry');
 $check($after['due_centavos']===$before['due_centavos'],'total unchanged');
 $check(($after['shoe_snapshot']??$after['product_snapshot'])===($before['shoe_snapshot']??$before['product_snapshot']),'snapshot unchanged');
 $check($conn->query('SELECT SUM(stock_quantity) FROM product_variants')->fetchColumn()===$stock,'no duplicate reservation');
 $deny(fn()=>$ops->act($kind,$id,2,false,'switch_payment_method',['payment_method'=>'card','work_version'=>(string)$work['version']]));
 $change($kind,$id,'card');$after=$ops->order($kind,$id);$w=$ops->work($kind,$after);
 $check($after['payment_method']==='card'&&(!in_array($source,['ready','catalog'],true)||!empty($w['reservation_expires_at'])),'Card saved with stock payment deadline where needed');
 if($kind==='ready')$check($after['status']==='awaiting_payment','ready status follows method');
 $change($kind,$id,'card');
 $check($conn->query('SELECT SUM(stock_quantity) FROM product_variants')->fetchColumn()===$stock,'repeat does not reserve stock twice');
 $ops->query("INSERT INTO stripe_card_payments(id,order_kind,order_id,user_id,amount_centavos,environment) VALUES(?,?,?,?,?,'test')",[$key,$kind,$id,2,$after['due_centavos']]);
 $deny(fn()=>$change($kind,$id,'cod'));
 $ops->query("UPDATE stripe_card_payments SET state='canceled' WHERE id=?",[$key]);
 $change($kind,$id,'cod');
 $ops->query("UPDATE admin_order_work SET confirmed_at=NOW() WHERE order_kind=? AND order_id=?",[$kind,$id]);
 $deny(fn()=>$change($kind,$id,'card'));
 $ops->query("UPDATE admin_order_work SET confirmed_at=NULL,exception_status='pending' WHERE order_kind=? AND order_id=?",[$kind,$id]);
 $deny(fn()=>$change($kind,$id,'card'));
 $ops->query("UPDATE admin_order_work SET exception_status=NULL WHERE order_kind=? AND order_id=?",[$kind,$id]);
}
[$kind,$id]=$orders[0];
$ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,status,payment_date,submitted_by,reason,submission_key) VALUES(?,?,'payment',100,'cash','pending',CURRENT_DATE(),2,'Test pending collection',?)",[$kind,$id,bin2hex(random_bytes(16))]);
$deny(fn()=>$change($kind,$id,'card'));
$ops->query("UPDATE admin_payments SET status='verified' WHERE order_kind=? AND order_id=?",[$kind,$id]);
$deny(fn()=>$change($kind,$id,'card'));
$ops->query("DELETE FROM admin_payments WHERE order_kind=? AND order_id=?",[$kind,$id]);
$ops->query("UPDATE ready_pair_orders SET status='cancelled' WHERE id=?",[$id]);$deny(fn()=>$change($kind,$id,'card'));
echo json_encode(['checks'=>$checks,'orders'=>$orders,'real_money'=>false]);
