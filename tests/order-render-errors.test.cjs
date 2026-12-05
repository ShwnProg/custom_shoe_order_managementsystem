const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');

test('Customer order rendering keeps empty/filter states and handles a query failure without undefined variables',{timeout:120000},async()=>{
 const f=await fixture();try{
  const customer=f.client();await f.login(customer,'customer');
  let response=await customer('/views/customer/orders.php'),html=await response.text();assert.equal(response.status,200);assert(html.includes('No orders yet'));assert(!/Undefined variable|Warning:|Fatal error/.test(html));
  response=await customer('/views/customer/orders.php?q=not-an-existing-order&type=ready&stage=action');html=await response.text();assert.equal(response.status,200);assert(html.includes('No matching orders'));assert(!/Undefined variable|Warning:|Fatal error/.test(html));
  // Break only this disposable fixture's read model. No application database is altered.
  f.php("$conn->exec('RENAME TABLE custom_request_quotes TO fixture_hidden_quotes');");
  response=await customer('/views/customer/orders.php');html=await response.text();assert.equal(response.status,503);assert(html.includes('Requests are temporarily unavailable'));assert(!/Undefined variable|Warning:|Fatal error|SQLSTATE/.test(html));
 }finally{await f.close();}
});
