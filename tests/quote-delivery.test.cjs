const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('reference quotes reach only their customer, recover errors, and notify exactly once',{timeout:120000},async()=>{
 const f=await fixture();try{
  assert.equal(f.php("auth_session_start();$last=time()-600;$_SESSION=['loggedin'=>true,'user_id'=>2,'session_version'=>1,'auth_started'=>$last,'auth_last_seen'=>$last];$user=authenticated_user($conn,false);echo $user&&$_SESSION['auth_last_seen']===$last?'idle preserved':'activity changed';"),'idle preserved');
  const ids=JSON.parse(f.php(`$r=new CustomDesignRequests($conn);$details=['request_details'=>['contact_name'=>'Test','contact_phone'=>'09123456789','fulfillment'=>'pickup','delivery_address'=>'']];$own=$r->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>$details,'notes'=>'Own shoes quote test','images'=>[]]);$catalog=$r->submit(2,bin2hex(random_bytes(16)),['source'=>'catalog','shoe'=>['id'=>10036,'name'=>'Test shoe','price'=>'8200.00']+$details,'notes'=>'VELTRA shoes quote test','images'=>[]]);$conn->exec("UPDATE custom_design_requests SET workflow_version=0 WHERE id IN ($own,$catalog)");echo json_encode([$own,$catalog]);`));
  const admin=f.client(),customer=f.client(),other=f.client(),anonymous=f.client();
  for(const [client,role] of [[admin,'admin'],[customer,'customer'],[other,'other']])assert((await (await f.login(client,role)).json()).success);
  let response=await anonymous('/controllers/notifications.php');assert.equal(response.status,401);
  response=await customer('/controllers/notifications.php?audience=admin');assert.equal(response.status,403);
  const stale=await (await customer('/views/customer/collection.php')).text();assert(!stale.includes('Quote sent'));
  for(const id of ids){
   const page=await (await admin('/views/admin/customization-requests.php?request='+id)).text();
   const body={csrf_token:f.token(page),area:'admin',request:String(id),version:'1',action:'quote',customization_cost:'1250.50',delivery_cost:'0',shoe_instructions:'Bring shoes to the test shop',message:'Quote delivery test'};
   if(id===ids[1])body.payment_instructions='Ignore this obsolete transfer instruction';
   if(id===ids[0]){
    response=await admin('/controllers/custom_request.php',{method:'POST',body:new URLSearchParams({...body,delivery_cost:'50'})});assert.equal(response.status,303);
    const errorPage=await (await admin(response.headers.get('location'))).text();assert(errorPage.includes('Your quote has not been sent'));assert(errorPage.includes('operation-form-recovery'));assert(errorPage.includes('1250.50'));
    assert.equal(f.php(`echo $conn->query('SELECT COUNT(*) FROM custom_request_quotes WHERE request_id=${id}')->fetchColumn();`),'0');
   }
   response=await admin('/controllers/custom_request.php',{method:'POST',headers:id===ids[1]?{Accept:'application/json'}:{},body:new URLSearchParams(body)});assert.equal(response.status,id===ids[1]?200:303);
   if(id===ids[1]){const result=await response.json();assert(result.success);assert(result.redirect.includes('request='+id));}
   const detail=await (await customer('/views/customer/orders.php?request='+id)).text();assert(detail.includes('Quote Ready'));assert(detail.includes('Accept Quote'));assert(!page.includes('name="payment_instructions"'));assert.equal(f.php(`echo $conn->query('SELECT payment_instructions FROM custom_request_quotes WHERE request_id=${id}')->fetchColumn();`),'Pay securely by card through Stripe in My Orders. Payment is confirmed automatically.');assert(detail.includes('1,250.50'));
   response=await customer('/controllers/notifications.php');let updates=await response.json();assert(updates.success);assert(updates.html.includes('Quote sent'));assert(updates.html.includes('request='+id));assert.equal(response.headers.get('cache-control'),'private, no-store');
   response=await other('/controllers/notifications.php?user_id=2');updates=await response.json();assert(!updates.html.includes('Quote sent'));
   response=await other('/views/customer/orders.php?request='+id);assert.equal(response.status,404);
   // Replaying an old form cannot overwrite the quote or create another notification.
   response=await admin('/controllers/custom_request.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({...body,customization_cost:'999'})});assert.equal(response.status,422);
   assert.equal(f.php(`echo $conn->query('SELECT customization_centavos FROM custom_request_quotes WHERE request_id=${id}')->fetchColumn();`),'125050');
   assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM admin_notifications WHERE user_id=2 AND order_id=${id} AND message LIKE 'Quote sent /%'")->fetchColumn();`),'1');
   assert.equal(f.php(`$q=$conn->query('SELECT customization_centavos+shoe_centavos+delivery_centavos FROM custom_request_quotes WHERE request_id=${id}');echo $q->fetchColumn();`),id===ids[0]?'125050':'945050');
   const beforeStock=f.php("echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn();");
   const acceptance={csrf_token:f.token(detail),request:String(id),version:'2',action:'accept'};
   response=await customer('/controllers/custom_request.php',{method:'POST',body:new URLSearchParams(acceptance)});assert.equal(response.status,303);
   assert.equal(f.php(`echo $conn->query('SELECT status FROM custom_design_requests WHERE id=${id}')->fetchColumn();`),'accepted');
   response=await customer('/controllers/custom_request.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams(acceptance)});assert.equal(response.status,422);
   const afterStock=f.php("echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=10036')->fetchColumn();");assert.equal(Number(afterStock),Number(beforeStock)-(id===ids[1]?1:0));
  }
 }finally{await f.close();}
});
