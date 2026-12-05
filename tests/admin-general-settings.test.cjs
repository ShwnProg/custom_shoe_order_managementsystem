const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('Admin edits their personal details in General Settings without changing another account or shop/order data',{timeout:120000},async()=>{
 const f=await fixture();try{
  f.php("$conn->exec(\"UPDATE users SET role='staff' WHERE user_id=3\");");
  const admin=f.client(),staff=f.client(),customer=f.client();for(const[c,r]of [[admin,'admin'],[staff,'other'],[customer,'customer']])await f.login(c,r);
  const page='/views/admin/customization-requests.php?view=settings';
  let html=await(await admin(page)).text();assert(html.includes('Personal details'));assert(html.includes('Shop settings'));assert(html.includes('Save personal details'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));const token=f.token(html);
  const post=(values={})=>new URLSearchParams({csrf_token:token,action:'personal',firstName:'Taylor',lastName:'Rivera',phone:'09123456789',...values});
  let r=await admin('/controllers/account_process.php',{method:'POST',body:post({user_id:'2',role:'customer',email:'forged@example.test'})});assert.equal(r.status,303);assert.equal(r.headers.get('location'),page);
  let users=JSON.parse(f.php("echo json_encode($conn->query('SELECT user_id,firstname,lastname,contact,email,role FROM users ORDER BY user_id')->fetchAll(PDO::FETCH_ASSOC));"));assert.equal(users[0].firstname,'Taylor');assert.equal(users[0].lastname,'Rivera');assert.equal(users[0].email,'admin@example.test');assert.equal(users[0].role,'admin');assert.equal(users[1].firstname,'customer');
  html=await(await admin(page)).text();assert(html.includes('Taylor Rivera'));assert(html.includes('value="Taylor"'));assert(html.includes('data-admin-message="success"'));
  r=await admin('/controllers/account_process.php',{method:'POST',body:post({firstName:'Preserve me',phone:'invalid'})});assert.equal(r.status,303);html=await(await admin(page)).text();assert(html.includes('value="Preserve me"'));assert(html.includes('value="invalid"'));assert(html.includes('Enter a valid contact number.'));assert.equal(f.php("echo $conn->query('SELECT firstname FROM users WHERE user_id=1')->fetchColumn();"),'Taylor');
  await admin('/controllers/account_process.php',{method:'POST',body:post({csrf_token:'bad',firstName:'Forbidden'})});assert.equal(f.php("echo $conn->query('SELECT firstname FROM users WHERE user_id=1')->fetchColumn();"),'Taylor');await admin(page);
  const oldShop=f.php("echo json_encode((new AdminSettings(new AdminOperations($conn)))->get('shop',[]));");
  await admin('/controllers/account_process.php',{method:'POST',body:post()});assert.equal(f.php("echo json_encode((new AdminSettings(new AdminOperations($conn)))->get('shop',[]));"),oldShop);
  const order=Number(f.php("echo (new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Existing customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address'],12500);"));
  const version=f.php("echo (new AdminSettings(new AdminOperations($conn)))->version('shop');");
  const shop=(values={})=>new URLSearchParams({csrf_token:token,view:'settings',action:'shop_settings',settings_version:version,delivery_fee:'180.00',contact:'Demo shop contact',...values});
  r=await admin('/controllers/admin_operations.php',{method:'POST',body:shop()});assert.equal(r.status,303);assert.equal(r.headers.get('location'),page);let saved=JSON.parse(f.php("echo json_encode((new AdminSettings(new AdminOperations($conn)))->get('shop'));"));assert.equal(saved.delivery_centavos,18000);
  assert.equal(f.php(`echo $conn->query('SELECT delivery_centavos FROM ready_pair_orders WHERE id=${order}')->fetchColumn();`),'12500');assert.equal(f.php('echo ready_delivery_fee();'),'18000');
  r=await admin('/controllers/admin_operations.php',{method:'POST',body:shop({delivery_fee:'200.00',contact:'Keep this contact'})});assert.equal(r.status,303);html=await(await admin(page)).text();assert(html.includes('value="200.00"'));assert(html.includes('Keep this contact'));assert(html.includes('These settings changed. Reload before saving.'));saved=JSON.parse(f.php("echo json_encode((new AdminSettings(new AdminOperations($conn)))->get('shop'));"));assert.equal(saved.delivery_centavos,18000);
  for(const c of[staff,customer])assert.equal((await c(page)).status,403);
  const staffHtml=await(await staff('/views/staff/workspace.php?view=profile')).text(),staffToken=f.token(staffHtml);r=await staff('/controllers/account_process.php',{method:'POST',body:new URLSearchParams({csrf_token:staffToken,action:'personal',firstName:'Staff',lastName:'Updated',phone:'09123456789',user_id:'1'})});assert.equal(r.headers.get('location'),'/views/staff/workspace.php?view=profile');assert.equal(f.php("echo $conn->query('SELECT firstname FROM users WHERE user_id=1')->fetchColumn();"),'Taylor');
 }finally{await f.close();}
});
