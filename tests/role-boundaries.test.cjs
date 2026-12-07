const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('shopping is Customer-only, catalog access stays scoped, and operational backup is audited',{timeout:180000},async()=>{
 const f=await fixture();try{
  f.php('$conn->exec("UPDATE users SET role=\'staff\' WHERE user_id=3");');
  const admin=f.client(),staff=f.client(),customer=f.client();for(const [c,r]of [[admin,'admin'],[staff,'other'],[customer,'customer']])await f.login(c,r);
  const shopping=['/views/customer/collection.php','/views/customer/templates.php','/views/customer/customize.php','/views/customer/saved.php','/views/customer/cart.php','/views/customer/checkout.php?variant=10036&quantity=1','/views/customer/product.php?id=1','/views/customer/orders.php','/views/customer/submit-design.php','/index.php?page=design-request'];
  for(const [client,home]of [[admin,'/views/admin/customization-requests.php?view=dashboard'],[staff,'/views/staff/workspace.php']]){
   const profile=await(await client('/views/customer/profile.php')).text();const token=f.token(profile);
   for(const path of shopping){const r=await client(path);assert.equal(r.status,303,path);assert.equal(r.headers.get('location'),home,path);}
   for(const path of ['/controllers/studio_designs.php','/controllers/design_revision.php?request=1'])assert.equal((await client(path)).status,403,path);
   for(const path of ['/controllers/studio_designs.php','/controllers/card_payment.php']){
    const r=await client(path,{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({action:'prepare',csrf_token:token})});assert.equal(r.status,403,path);assert((await r.json()).error.includes('Customer access required'));
   }
   let r=await client('/controllers/studio_request.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({csrf_token:token,submission_key:'b'.repeat(32)})});assert.equal(r.status,403);
   r=await client('/controllers/custom_request.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({action:'submit',csrf_token:token,submission_key:'c'.repeat(32)})});assert.equal(r.status,403);
   r=await client('/views/customer/checkout.php?variant=10036&quantity=1',{method:'POST',body:new URLSearchParams({card_action:'prepare',csrf_token:token})});assert.equal(r.status,403);
  }
  assert.equal((await customer('/views/customer/checkout.php?variant=10036&quantity=1')).status,200);
  assert.equal((await customer('/controllers/studio_designs.php')).status,200);
  assert.equal((await customer('/views/staff/workspace.php')).status,403);
  assert.equal((await staff('/views/admin/customization-requests.php?view=products')).status,403);
  let html=await(await staff('/views/staff/workspace.php?view=inventory&variant=10036')).text();
  assert(html.includes('data-stock-open'));assert(html.includes('data-stock-modal-template'));assert(html.includes('/views/staff/workspace.php?view=inventory'));
  assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  const staffProfile=await(await staff('/views/customer/profile.php')).text(),csrf=f.token(staffProfile);
  const stock=f.php('echo $conn->query("SELECT stock_quantity FROM product_variants WHERE id=10036")->fetchColumn();');
  const movement={csrf_token:csrf,action:'stock_move',variant_id:'10036',direction:'in',quantity:'1',expected_stock:stock,submission_key:'a'.repeat(32),reason:'Must be rejected'};
  for(const path of ['/controllers/delivery_workflow.php','/views/staff/workspace.php?view=inventory'])assert.equal((await customer(path,{method:'POST',body:new URLSearchParams(movement)})).status,403);
  assert.equal(f.php('echo $conn->query("SELECT stock_quantity FROM product_variants WHERE id=10036")->fetchColumn();'),stock);
  assert.equal((await staff('/controllers/admin_operations.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({csrf_token:csrf,action:'switch_payment_method',order_kind:'ready',order_id:'1',payment_method:'card'})})).status,403);
  assert.equal((await staff('/controllers/admin_operations.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({csrf_token:csrf,action:'mark_all_read'})})).status,200,'Staff retains own notification actions');
  const result=JSON.parse(f.php(`$checks=0;$deny=function($fn)use(&$checks){try{$fn();}catch(DomainException $e){if(!str_contains($e->getMessage(),'Customer')&&!str_contains($e->getMessage(),'Only Admin'))throw $e;$checks++;return;}throw new RuntimeException('Role bypass');};
   foreach([1,3]as $actor){$deny(fn()=>(new ReadyPairOrders($conn))->createLines($actor,[],[],[],0));$deny(fn()=>(new CustomDesignRequests($conn))->submit($actor,str_repeat('f',32),[]));$deny(fn()=>StudioOrders::place($conn,$actor,[],[],0));}
   $ops=new AdminOperations($conn);if(!$ops->can(3,'inventory')||$ops->can(3,'payments')||$ops->can(3,'review'))throw new RuntimeException('Incorrect Staff capability boundary');
   $id=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','fulfillment'=>'delivery','contact_name'=>'Test Customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address','delivery_centavos'=>'12500'],12500);
   $wf=new DeliveryWorkflow($conn);$w=$ops->work('ready',$ops->order('ready',$id));$wf->act('ready',$id,1,'confirm_assign',['assignee'=>'3','work_version'=>(string)$w['version']]);
   $w=$ops->work('ready',$ops->order('ready',$id));$wf->act('ready',$id,1,'pack',['work_version'=>(string)$w['version']]);
   $audit=$conn->query("SELECT actor_id,action,after_data FROM admin_audit WHERE action='Admin backup: Packing started' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
   if((int)$audit['actor_id']!==1||json_decode($audit['after_data'],true)['execution_mode']!=='admin_backup')throw new RuntimeException('Missing backup audit');
   $sole=(new ReadyPairOrders($conn))->createLines(2,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'payment_method'=>'cod','fulfillment'=>'delivery','contact_name'=>'Test Customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address','delivery_centavos'=>'12500'],12500);
   echo json_encode(['checks'=>$checks,'order'=>$id,'sole'=>$sole]);`));assert.equal(result.checks,6);
  html=await(await admin('/views/admin/customization-requests.php?view=ready&request='+result.order)).text();assert(html.includes('Admin backup actions'));assert(html.includes('Assigned Staff normally records these steps'));
  html=await(await staff('/views/staff/workspace.php?kind=ready&order='+result.order)).text();assert(!html.includes('Admin backup actions'));assert(html.includes('Mark shipped'));
  const adminOrder='/views/admin/customization-requests.php?view=ready&request='+result.sole;
  html=await(await admin(adminOrder)).text();
  assert.match(html, /value="admin">Admin handles this order</);
  const confirm=await admin('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),action:'confirm_assign',order_kind:'ready',order_id:result.sole,work_version:html.match(/name="work_version" value="([^"]+)"/)[1],assignee:'admin'})});
  assert.equal(confirm.status,303);
  html=await(await admin(adminOrder)).text();
  assert.match(html,/Assigned: <strong>Admin<\/strong>/);
  assert.match(html,/Start packing/);
  assert(!html.includes('Admin backup actions'));
  assert.equal((await staff('/views/staff/workspace.php?kind=ready&order='+result.sole)).status,404);
  const handled=JSON.parse(f.php(`
   $ops=new AdminOperations($conn);$wf=new DeliveryWorkflow($conn);$id=${result.sole};
   $work=fn()=>$ops->work('ready',$ops->order('ready',$id));
   $act=fn($action,$data=[])=>$wf->act('ready',$id,1,$action,$data+['work_version'=>(string)$work()['version']]);
   $queue=OrderFlow::page($conn,null,['stage'=>'admin'],30);
   if (!in_array($id,array_map('intval',array_column($queue['rows'],'id')),true)) throw new RuntimeException('Admin-handled order missing from Admin queue');
   foreach (['pack','ship','deliver'] as $action) $act($action,['courier'=>'Test courier','tracking'=>'ADMIN-001']);
   try {$act('complete');throw new RuntimeException('Completed before COD verification');}catch(DomainException){}
   $act('cod_report',['amount'=>'8325.00','payment_date'=>$conn->query('SELECT CURRENT_DATE()')->fetchColumn(),'reference'=>'ADMIN-COD','reason'=>'Courier collection reported','submission_key'=>bin2hex(random_bytes(16))]);
   $payment=$ops->query("SELECT id FROM admin_payments WHERE order_kind='ready' AND order_id=? AND status='pending'",[$id])->fetchColumn();
   $ops->reviewAssignedCod('ready',$id,1,['work_version'=>(string)$work()['version'],'payment_id'=>$payment,'received_confirmed'=>'1','reason'=>'Courier remittance received'],true);
   $act('complete');
   $audit=$ops->query("SELECT actor_id,after_data FROM admin_audit WHERE order_kind='ready' AND order_id=? AND action='Admin handled: Order completed'",[$id])->fetch(PDO::FETCH_ASSOC);
   echo json_encode(['assignment'=>$work()['assignee'],'stage'=>$work()['fulfillment'],'actor'=>(int)$audit['actor_id'],'mode'=>json_decode($audit['after_data'],true)['execution_mode']]);`));
  assert.deepEqual(handled,{assignment:null,stage:'completed',actor:1,mode:'admin_handled'});
  html=await(await staff('/views/staff/workspace.php?view=inventory&tab=history')).text();assert(html.includes('Movement history'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
 }finally{await f.close();}
});
