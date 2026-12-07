const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');

test('Customer order rendering keeps empty/filter states and handles a query failure without undefined variables',{timeout:120000},async()=>{
 const f=await fixture();try{
  const customer=f.client();await f.login(customer,'customer');
  let response=await customer('/views/customer/orders.php'),html=await response.text();assert.equal(response.status,200);assert(html.includes('No orders yet'));assert(!/Undefined variable|Warning:|Fatal error/.test(html));
  response=await customer('/views/customer/orders.php?q=not-an-existing-order&type=ready&stage=action');html=await response.text();assert.equal(response.status,200);assert(html.includes('No matching orders'));assert(!/Undefined variable|Warning:|Fatal error/.test(html));
  const incomplete=Number(f.php(`$q=$conn->prepare("INSERT INTO custom_design_requests(user_id,submission_key,shoe_source,notes,status) VALUES(2,?,'studio','Historical design','under_review')");$q->execute([bin2hex(random_bytes(16))]);echo $conn->lastInsertId();`));
  response=await customer('/views/customer/orders.php?request='+incomplete);html=await response.text();assert.equal(response.status,200);assert(html.includes('Design details unavailable'));assert(!/Undefined (variable|array key)|Warning:|Fatal error/.test(html));
  response=await customer('/views/customer/checkout.php?studio_request='+incomplete);
  assert.equal(response.status,303);
  assert(response.headers.get('location').endsWith('/views/customer/orders.php'));
  // Break only this disposable fixture's read model. No application database is altered.
  f.php("$conn->exec('RENAME TABLE custom_request_quotes TO fixture_hidden_quotes');");
  response=await customer('/views/customer/orders.php');html=await response.text();assert.equal(response.status,503);assert(html.includes('Requests are temporarily unavailable'));assert(!/Undefined variable|Warning:|Fatal error|SQLSTATE/.test(html));
 }finally{await f.close();}
});
