const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('delivery confirmation retains entries, saves an earlier delivery and prevents duplicate recording',{timeout:120000},async()=>{
 const f=await fixture();try{
  const id=f.php(`$conn->exec("UPDATE users SET role='staff' WHERE user_id=3");$ops=new AdminOperations($conn);$wf=new DeliveryWorkflow($conn);
   $id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Demo Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Demo address'],12500);
   foreach(['confirm_assign','pack','ship'] as $a){$w=$ops->work('ready',$ops->order('ready',$id));$wf->act('ready',$id,$a==='confirm_assign'?1:3,$a,['work_version'=>(string)$w['version'],'assignee'=>'3','courier'=>'Saved Courier','tracking'=>'SAVED-TRACK']);}
   $ops->query("UPDATE ready_pair_orders SET created_at=DATE_SUB(NOW(),INTERVAL 3 DAY) WHERE id=?",[$id]);$ops->query("UPDATE admin_audit SET created_at=DATE_SUB(NOW(),INTERVAL 2 DAY) WHERE order_kind='ready' AND order_id=?",[$id]);echo $id;`);
  f.php(`$conn->exec("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role,active)
    SELECT 'Available','Staff','available@example.test',password,contact,birthdate,'staff',1 FROM users WHERE user_id=3
    UNION ALL SELECT 'Inactive','Staff','inactive@example.test',password,contact,birthdate,'staff',0 FROM users WHERE user_id=3");`);
  const admin=f.client();await f.login(admin);
  const assignmentPage=await admin('/views/admin/customization-requests.php?view=ready&request='+id);
  assert.equal(assignmentPage.status,200);
  const picker=(await assignmentPage.text()).match(/<select id="assigned-staff"[\s\S]*?<\/select>/)?.[0];
  assert(picker,'The reassignment picker should be present');
  assert.match(picker, /value="3" selected>other Test — 1 active order</);
  assert.match(picker, /Available Staff — 0 active orders</);
  assert(!picker.includes('Inactive Staff'));
  const staff=f.client();await f.login(staff,'other');const path='/views/staff/workspace.php?kind=ready&order='+id;
  const post=async(date)=>{const html=await(await staff(path)).text();return staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),action:'deliver',order_kind:'ready',order_id:id,work_version:html.match(/name="work_version" value="([^"]+)"/)[1],delivered_at:date,reason:'Optional delivery note',courier:'Forged Courier',tracking:'FORGED'})});};
  const early=f.php("echo date('Y-m-d\\TH:i',strtotime((string)$conn->query('SELECT DATE_SUB(NOW(),INTERVAL 4 DAY)')->fetchColumn()));");
  assert.equal((await post(early)).status,303);let html=await(await staff(path)).text();assert(html.includes('Delivery must be after shipment'));assert(html.includes('data-delivery-retry'));assert(html.includes('Optional delivery note'));assert(html.includes('value="'+early+'"'));
  const valid=f.php("echo date('Y-m-d\\TH:i',strtotime((string)$conn->query('SELECT DATE_SUB(NOW(),INTERVAL 1 DAY)')->fetchColumn()));");
  assert.equal((await post(valid)).status,303);html=await(await staff(path)).text();assert(html.includes('Delivery confirmed. Date and shipment reference saved.'));assert(!html.includes('data-delivery-open'));assert(html.includes('Report COD collection'));
  const saved=()=>JSON.parse(f.php(`echo json_encode($conn->query("SELECT delivered_at,courier,tracking,fulfillment FROM admin_order_work WHERE order_kind='ready' AND order_id=${id}")->fetch(PDO::FETCH_ASSOC));`));
  const before=saved();assert.equal(before.delivered_at,valid.replace('T',' ')+':00');assert.equal(before.courier,'Saved Courier');assert.equal(before.tracking,'SAVED-TRACK');assert.equal(before.fulfillment,'delivered');
  await post(valid);assert.deepEqual(saved(),before);
 }finally{await f.close();}
});
test('eight delivery/payment paths, single Staff assignment, authorization, QC and COD verification',{timeout:180000},async()=>{
 const f=await fixture();try{
  const {defaultDesign}=await import('../src/js/studio/state.js');const config=defaultDesign(101);config.size=40;
  const result=JSON.parse(f.run("require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));require 'tests/delivery-workflow.php';",{DELIVERY_CONFIG:JSON.stringify(config)}));
  assert(result.checks>50);assert.equal(result.orders.length,8);assert.equal(result.real_money,false);
  const workloads=JSON.parse(f.php("echo json_encode((new DeliveryWorkflow($conn))->staffAssignmentOptions());"));
  assert.equal(Number(workloads.find(person=>Number(person.user_id)===3).active_orders),0,'Completed and cancelled orders do not add to active workload');
  const admin=f.client(),staff=f.client(),customer=f.client();await f.login(admin);const logged=await f.login(staff,'other');assert((await logged.json()).redirect.endsWith('views/staff/workspace.php'));await f.login(customer,'customer');
  for(const path of ['/views/staff/workspace.php','/views/staff/workspace.php?view=tasks','/views/staff/workspace.php?view=inventory','/views/staff/workspace.php?view=profile']){const r=await staff(path),html=await r.text();assert.equal(r.status,200,path);assert(!/Fatal error|Warning:|SQLSTATE/.test(html),path);}
  assert.equal((await staff('/views/admin/customization-requests.php?view=accounts')).status,403);
  assert.equal((await customer('/views/staff/workspace.php')).status,403);
  for(const [kind,id] of result.orders){
   for(const [client,path] of [[staff,`/views/staff/workspace.php?kind=${kind}&order=${id}`],[admin,`/views/admin/customization-requests.php?${kind==='ready'?'view=ready&':''}request=${id}`],[customer,`/views/customer/orders.php?${kind==='ready'?'ready':'request'}=${id}`]]){const r=await client(path),html=await r.text();assert.equal(r.status,200,path);assert(!/Fatal error|Warning:|SQLSTATE/.test(html),path);}
  }
  const second=f.client();await f.login(second,'second');
  assert.equal((await staff('/controllers/custom_request_image.php?request=1&kind=reference')).status,200);
  assert.equal((await second('/controllers/custom_request_image.php?request=1&kind=reference')).status,404);
  assert.equal((await second('/views/staff/workspace.php?kind=request&order=1')).status,404);
  assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({action:'complete',order_kind:'ready',order_id:'1'})})).status,403);
  assert.equal((await customer('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({action:'confirm_assign',order_kind:'ready',order_id:'1'})})).status,403);
  const accounts=await admin('/views/admin/customization-requests.php?view=accounts');assert.equal(accounts.status,200);const accountHtml=await accounts.text();assert(accountHtml.includes('Create Staff account'));assert(!accountHtml.includes('Grant Staff access'));assert(!accountHtml.includes('customer@example.test'));
  const createBody={csrf_token:f.token(accountHtml),action:'staff_create',firstname:'New',lastname:'Team',email:'new-team@example.test',password:f.password,confirm_password:f.password};
  assert.equal((await admin('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({...createBody,csrf_token:'invalid'})})).status,403);
  const createdResponse=await admin('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams(createBody)});assert.equal(createdResponse.status,303);
  const refreshed=await (await admin('/views/admin/customization-requests.php?view=accounts')).text();assert(refreshed.includes('new-team@example.test'));
  const newStaff=f.client();const loginPage=await newStaff('/views/auth/login.php');const signedIn=await newStaff('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(await loginPage.text()),email:createBody.email,password:f.password})});
  assert((await signedIn.json()).redirect.endsWith('views/staff/workspace.php'));
  assert.equal((await newStaff('/views/admin/customization-requests.php?view=accounts')).status,403);
 }finally{await f.close();}
});

test('COD reference conflicts preserve form entries and allow a corrected report through completion',{timeout:120000},async()=>{
 const f=await fixture();try{
  const ids=JSON.parse(f.php(`$conn->exec("UPDATE users SET role='staff' WHERE user_id=3");
   $ops=new AdminOperations($conn);$wf=new DeliveryWorkflow($conn);$ids=[];
   foreach([1,2] as $n){$id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Demo Customer','contact_phone'=>'09123456789','fulfillment'=>'delivery','delivery_address'=>'Demo address'],12500);$ids[]=$id;
    foreach(['confirm_assign','pack','ship','deliver'] as $action){$w=$ops->work('ready',$ops->order('ready',$id));$wf->act('ready',$id,$action==='confirm_assign'?1:3,$action,['work_version'=>(string)$w['version'],'assignee'=>'3','courier'=>'Demo Courier','tracking'=>'DEMO-'.$n,'reason'=>'Courier confirmed delivery']);}
   }
   $w=$ops->work('ready',$ops->order('ready',$ids[0]));$wf->act('ready',$ids[0],3,'cod_report',['work_version'=>(string)$w['version'],'amount'=>'8325.00','payment_date'=>date('Y-m-d'),'reference'=>'COLLECTION-USED','reason'=>'First reported collection','submission_key'=>bin2hex(random_bytes(16))]);echo json_encode($ids);`));
  const staff=f.client();await f.login(staff,'other');const path='/views/staff/workspace.php?kind=ready&order='+ids[1];
  const field=(html,name)=>{const m=html.match(new RegExp('name="'+name+'" value="([^" ]*)"'));assert(m,name);return m[1];};
  let html=await (await staff(path)).text();const date=f.php("echo date('Y-m-d');");
  const body={csrf_token:f.token(html),action:'cod_report',order_kind:'ready',order_id:String(ids[1]),work_version:field(html,'work_version'),submission_key:field(html,'submission_key'),amount:'8325.00',payment_date:date,reference:'COLLECTION-USED',reason:'Keep these collection notes'};
  assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams(body)})).status,303);
  html=await (await staff(path)).text();assert(html.includes('This collection reference has already been submitted'));assert(!html.includes('Changes could not be saved'));assert(html.includes('value="COLLECTION-USED"'));assert(html.includes('Keep these collection notes'));assert(html.includes('value="'+date+'"'));assert(html.includes('workflow-form-error'));
  assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM admin_payments WHERE order_kind='ready' AND order_id=${ids[1]}")->fetchColumn();`),'0');
  body.csrf_token=f.token(html);body.work_version=field(html,'work_version');body.submission_key=field(html,'submission_key');body.reference='COLLECTION-CORRECTED';
  assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams(body)})).status,303);
  html=await (await staff(path)).text();assert(html.includes('Verify COD receipt'));assert(!html.includes('workflow-form-error'));
  const pid=f.php(`echo $conn->query("SELECT id FROM admin_payments WHERE order_kind='ready' AND order_id=${ids[1]} AND status='pending'")->fetchColumn();`);
  assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),action:'cod_verify',order_kind:'ready',order_id:String(ids[1]),payment_id:pid,work_version:field(html,'work_version'),reason:'Remittance matched and received',received_confirmed:'1'})})).status,303);
  html=await (await staff(path)).text();assert(html.includes('value="complete"'));assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),action:'complete',order_kind:'ready',order_id:String(ids[1]),work_version:field(html,'work_version')})})).status,303);
  assert((await (await staff(path)).text()).includes('Order completed'));
  assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM admin_payments WHERE order_kind='ready' AND order_id=${ids[1]}")->fetchColumn();`),'1');
 }finally{await f.close();}
});
