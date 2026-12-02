const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
const {execFile}=require('node:child_process');const {promisify}=require('node:util');const run=promisify(execFile);const {phpExecutable}=require('../tools/php-server.cjs');
test('reservations, late payments, completed refunds, COD and cancelled balances',{timeout:120000},async()=>{
 const f=await fixture();try{
  const result=JSON.parse(f.php("require 'tests/reservation-flow.php';"));assert(result.checks>=20);assert.equal(result.real_money,false);
  const admin=f.client();await f.login(admin);const html=await(await admin('/views/admin/customization-requests.php?view=ready&request=1')).text();
  assert(html.includes('No further payment due'));assert(!html.includes('Refund request, not yet completed'));assert(html.includes('Record completed refund'));
  assert([403,404].includes((await admin('/node_modules/playwright/package.json')).status),'Test dependencies must not be public');
  f.php("$conn->exec('UPDATE product_variants SET stock_quantity=1 WHERE id=10037');");
  const code=owner=>`require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';try{$r=new ReadyPairOrders($conn);$r->createLines(${owner},[10037=>1],[10037=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'card','delivery_centavos'=>'0','contact_name'=>'Concurrent test','contact_phone'=>'09123456789','delivery_address'=>'Fixture address'],0);echo 'reserved';}catch(DomainException){echo 'unavailable';}`;
  const outcomes=await Promise.all([2,3].map(owner=>run(phpExecutable(),['-r',code(owner)],{env:{...f.env,DB_NAME:f.database},windowsHide:true,encoding:'utf8'})));
  assert.deepEqual(outcomes.map(r=>r.stdout).sort(),['reserved','unavailable']);
 }finally{await f.close();}
});
