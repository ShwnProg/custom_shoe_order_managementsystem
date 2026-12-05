const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {fixture}=require('./helpers/fixture.cjs');
test('product customization handoff validates the live variant and submits one reference request',{timeout:120000},async()=>{
 const f=await fixture();try{
  f.php("$conn->exec(\"UPDATE product_variants SET price=6500,price_override=6500,stock_quantity=5 WHERE id=10137\");");
  const customer=f.client();await f.login(customer,'customer');
  const path='/index.php?page=design-request&product=form-one-low&variant=10137';
  const html=await (await customer(path)).text();
  assert.match(html,/value="catalog" checked/);assert.match(html,/<option value="10137"[^>]*selected/);assert.match(html,/data-color="Black \/ White"/);
  const checkout=await (await customer('/views/customer/checkout.php?variant=10137&quantity=1')).text();assert.match(checkout,/name="unit_centavos" value="650000"/);
  const body=new FormData();for(const [k,v]of Object.entries({csrf_token:f.token(html),action:'submit',submission_key:html.match(/name="submission_key" value="([^"]+)"/)[1],shoe_source:'catalog',variant_id:'10137',notes:'Reference customization from product selection',contact_name:'Test Customer',contact_phone:'09123456789',fulfillment:'delivery',delivery_address:'Test delivery address'}))body.set(k,v);
  body.set('reference',new Blob([fs.readFileSync('assets/models/white-court-pair-preview.png')],{type:'image/png'}),'reference.png');
  const submit=()=>customer('/controllers/custom_request.php',{method:'POST',headers:{Accept:'application/json'},body});
  let response=await submit();assert.equal(response.status,200);assert((await response.json()).success);
  response=await submit();assert.equal(response.status,200);
  const saved=JSON.parse(f.php("echo json_encode($conn->query('SELECT variant_id,shoe_source,shoe_snapshot,status FROM custom_design_requests')->fetchAll(PDO::FETCH_ASSOC));"));assert.equal(saved.length,1);assert.equal(Number(saved[0].variant_id),10137);assert.equal(saved[0].shoe_source,'catalog');assert.equal(saved[0].status,'under_review');
  const snapshot=JSON.parse(saved[0].shoe_snapshot);assert.equal(snapshot.color,'Black / White');assert.equal(Number(snapshot.eu_size),37);assert.equal(Number(snapshot.price),6500);
  assert.equal(f.php("echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=10137')->fetchColumn();"),'5','reference submission does not reserve stock before quote acceptance');
  f.php("$conn->exec('UPDATE product_variants SET stock_quantity=0 WHERE id=10038');");
  for(const invalid of ['10137&product=studio-high','10038','999999']){const page=await (await customer('/index.php?page=design-request&product=form-one-low&variant='+invalid)).text();assert(page.includes('That shoe option is no longer available'));assert(!/<option value="(?:10137|10038)"[^>]* selected/.test(page));}
 }finally{await f.close();}
});
