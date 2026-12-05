<?php
/** @var PDO $conn */
// Explicit provider acceptance check, only inside a disposable fixture database.
if(PHP_SAPI!=='cli'||PaymentEnvironment::mode()!=='test'||!str_starts_with((string)getenv('STRIPE_SECRET_KEY'),'sk_test_')||!preg_match('/^veltra_release_test_[a-f0-9]{10}$/D',(string)$conn->query('SELECT DATABASE()')->fetchColumn()))throw new RuntimeException('Isolated Stripe sandbox required.');
$ops=new AdminOperations($conn);$stripe=new StripePayments($conn);
$conn->exec('UPDATE product_variants SET price=100,price_override=100,stock_quantity=10 WHERE id=10036');
$orderId=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'10000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'card','fulfillment'=>'delivery','delivery_centavos'=>'0','contact_name'=>'Webhook fixture','contact_phone'=>'09123456789','delivery_address'=>'Disposable sandbox fixture'],0);
$order=$ops->order('ready',$orderId);$amount=(int)$order['due_centavos'];
if($amount!==10000)throw new RuntimeException('Unexpected sandbox charge amount.');
$key=bin2hex(random_bytes(16));
$intent=$stripe->api('POST','payment_intents',['amount'=>$amount,'currency'=>'php','payment_method_types'=>['card'],'payment_method'=>'pm_card_visa','confirm'=>'true','metadata'=>['veltra_webhook_fixture'=>$key]],'webhook-fixture-'.$key);
if(($intent['status']??'')!=='succeeded'||($intent['livemode']??null)!==false||(int)($intent['amount_received']??0)!==$amount)throw new RuntimeException('Sandbox collection was not confirmed.');
$conn->beginTransaction();(new OrderReservations($conn))->ensure('ready',$order,2);
$ops->query("INSERT INTO stripe_card_payments(id,order_kind,order_id,user_id,amount_centavos,intent_id,state,environment) VALUES(?,'ready',?,2,?,?,'succeeded','test')",[$key,$orderId,$amount,$intent['id']]);
$ops->query("INSERT INTO admin_payments(order_kind,order_id,entry_kind,amount_centavos,method,status,payment_date,submitted_by,verified_by,verified_at,submission_key) VALUES('ready',?,'payment',?,'card','verified',CURRENT_DATE(),1,1,NOW(),?)",[$orderId,$amount,$key]);
$ops->query("UPDATE ready_pair_orders SET status='paid' WHERE id=?",[$orderId]);$conn->commit();
$service=new RefundRequests($conn,static function($method,$path,$fields,$idempotency)use($stripe):array{
    $response=$stripe->api($method,$path,$fields,$idempotency);
    if($method==='POST'&&$path==='refunds')throw new DomainException('Intentional interrupted response: wait for the external webhook.');
    return $response;
});
$id=$service->submit('ready',$orderId,2,['submission_key'=>bin2hex(random_bytes(16)),'reason'=>'other','description'=>'Isolated acceptance test of automatic Stripe refund confirmation.'],[]);
$r=$service->access($id,1);$service->act($id,1,'approve_refund',['version'=>(string)$r['version'],'amount'=>'100.00','decision'=>'Sandbox acceptance check.']);
try{$service->process($id,1);}catch(DomainException){ /* Only the external webhook may confirm this fixture. */ }
echo json_encode(['request_id'=>$id,'order_id'=>$orderId,'test_amount_centavos'=>$amount,'real_money'=>false]);
