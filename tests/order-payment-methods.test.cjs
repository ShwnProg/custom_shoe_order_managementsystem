const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('payment methods switch safely across all four journeys and enforce ownership and CSRF',{timeout:120000},async()=>{
 const f=await fixture();try{
  const {defaultDesign}=await import('../src/js/studio/state.js');const config=defaultDesign(101);config.size=40;
  const result=JSON.parse(f.run("require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));require 'tests/order-payment-methods.php';",{PAYMENT_METHOD_CONFIG:JSON.stringify(config)}));
  assert(result.checks>=50);assert.equal(result.orders.length,4);assert.equal(result.real_money,false);
  const customer=f.client(),other=f.client(),admin=f.client();await f.login(customer,'customer');await f.login(other,'other');await f.login(admin,'admin');
  const id=result.orders[1][1],path='/views/customer/orders.php?request='+id;
  let html=await (await customer(path)).text();assert.equal(html.split('Change payment option').length-1,1);assert(html.includes('name="payment_method"'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  const ready=f.php(`echo (new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'COD Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Test address'],12500);`);
  const readyPath='/views/customer/orders.php?ready='+ready;
  const readyHtml=await(await customer(readyPath)).text();
  const paymentAt=readyHtml.indexOf('id="payment-records-title"');
  const deliveryAt=readyHtml.indexOf('id="fulfillment-title"');
  const cancelAt=readyHtml.indexOf('id="order-cancellation"');
  assert(paymentAt>=0&&deliveryAt>paymentAt&&cancelAt>deliveryAt,'COD payment and delivery appear together before cancellation');
  assert.equal(readyHtml.split('id="fulfillment-title"').length-1,1);
  assert.match(readyHtml,/Due on delivery<\/dt><dd>₱8,325\.00/);
  assert(!readyHtml.includes('data-order-card-form'));
  assert(!/Fatal error|Warning:|SQLSTATE/.test(readyHtml));
  const post=(c,fields)=>c('/controllers/admin_operations.php',{method:'POST',body:new URLSearchParams({action:'switch_payment_method',order_kind:'request',order_id:String(id),payment_method:'card',...fields})});
  let response=await post(customer,{csrf_token:'invalid',work_version:'1'});assert.equal(response.status,403);assert((await response.text()).includes('This form expired'));
  const version=f.php(`echo (new AdminOperations($conn))->work('request',(new AdminOperations($conn))->order('request',${id}))['version'];`);
  response=await post(customer,{csrf_token:f.token(html),work_version:version});assert.equal(response.status,303);html=await(await customer(response.headers.get('location'))).text();assert(html.includes('Payment method changed to Credit or debit card.'));assert(html.includes('Pay by card'));
  const otherPage=await(await other('/views/customer/checkout.php')).text();response=await post(other,{csrf_token:f.token(otherPage),work_version:version});assert.equal(response.status,303);assert.equal(f.php(`echo (new AdminOperations($conn))->order('request',${id})['payment_method'];`),'card');
  const adminHtml=await(await admin('/views/admin/customization-requests.php?request='+id)).text();response=await post(admin,{csrf_token:f.token(adminHtml),work_version:version});assert.equal(response.status,303);assert.equal(f.php(`echo (new AdminOperations($conn))->order('request',${id})['payment_method'];`),'card');assert.equal((await customer('/controllers/admin_operations.php')).status,405);
 }finally{await f.close();}
});
