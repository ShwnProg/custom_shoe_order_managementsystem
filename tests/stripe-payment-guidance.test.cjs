const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
// This regression intentionally exercises historical pickup orders and transfer records.
test('Stripe replaces transfer instructions and screenshot submissions while preserving historical records',{timeout:120000},async()=>{
 const f=await fixture();try{
  f.php(`$ops=new AdminOperations($conn);$settings=new AdminSettings($ops);$settings->save(1,'shop',['payment_instructions'=>'LEGACY_GCASH_SENTINEL','contact'=>'Test shop','pickup'=>'Test pickup','delivery_centavos'=>12500],0);
  $r=new CustomDesignRequests($conn);$id=$r->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>['contact_name'=>'Customer','contact_phone'=>'09123456789','fulfillment'=>'pickup','delivery_address'=>'']],'notes'=>'Stripe payment test','images'=>[]]);$conn->exec("UPDATE custom_design_requests SET workflow_version=0 WHERE id=$id");$o=$r->find($id,null);$r->change($id,1,true,$o['version'],'quote',['customization_cost'=>'150','delivery_cost'=>'0','shoe_instructions'=>'Bring shoes']);$o=$r->find($id,null);$r->change($id,2,false,$o['version'],'accept',[]);
  $conn->exec("UPDATE custom_request_quotes SET payment_instructions='LEGACY_GCASH_SENTINEL' WHERE request_id=1");
  $settings->shop(1,['settings_version'=>'1','delivery_fee'=>'125','contact'=>'Updated shop','pickup'=>'Updated pickup','payment_instructions'=>'FORGED_GCASH_INSTRUCTIONS']);`);
  const admin=f.client(),customer=f.client();await f.login(admin);await f.login(customer,'customer');
  for(const [client,url] of [[admin,'/views/admin/customization-requests.php?request=1'],[customer,'/views/customer/orders.php?request=1'],[admin,'/views/admin/customization-requests.php?view=settings']]){
   const response=await client(url),html=await response.text();assert.equal(response.status,200);assert(!html.includes('LEGACY_GCASH_SENTINEL'));assert(!html.includes('name="payment_instructions"'));assert(html.includes('Stripe'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  }
  const html=await (await customer('/views/customer/orders.php?request=1')).text();assert(html.includes('Pay by card'));assert(!html.includes('name="proof"'));assert(!html.includes('name="reference"'));
  const before=f.php("echo $conn->query('SELECT COUNT(*) FROM admin_payments')->fetchColumn();");
  const response=await customer('/controllers/admin_operations.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),order_kind:'request',order_id:'1',work_version:'1',action:'payment_entry',method:'gcash',amount:'150',reference:'SCREENSHOT-123',payment_date:'2026-11-29',submission_key:'a'.repeat(32)})});
  assert.equal(response.status,303);assert((await (await customer(response.headers.get('location'))).text()).includes('Pay by card from your order details'));
  assert.equal(f.php("echo $conn->query('SELECT COUNT(*) FROM admin_payments')->fetchColumn();"),before);
  assert.equal(f.php("echo $conn->query('SELECT payment_instructions FROM custom_request_quotes WHERE request_id=1')->fetchColumn();"),'LEGACY_GCASH_SENTINEL');
  assert.equal(f.php("echo (new AdminSettings(new AdminOperations($conn)))->get('shop')['payment_instructions'];"),'LEGACY_GCASH_SENTINEL');
  const unavailable=f.php(`putenv('STRIPE_SECRET_KEY=');auth_session_start();$u=$conn->query('SELECT * FROM users WHERE user_id=2')->fetch(PDO::FETCH_ASSOC);AuthSecurity::finish(2,$u);$_GET=['request'=>'1'];$_SERVER['REQUEST_METHOD']='GET';require 'views/customer/orders.php';`);
  assert(unavailable.includes('Card payments are temporarily unavailable'));assert(!unavailable.includes('LEGACY_GCASH_SENTINEL'));assert(!unavailable.includes('name="proof"'));
 }finally{await f.close();}
});
