const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
for(const templateId of [101,103])test(`3D order viewer for template ${templateId} serves only Admin and currently assigned active Staff`,{timeout:120000},async()=>{
 const f=await fixture();try{
  const {defaultDesign,selectOption}=await import('../src/js/studio/state.js');
  const {selectAccessory}=await import('../src/js/studio/accessory-data.js');
  const componentId=templateId===103?2301:1201;
  const config=selectAccessory(selectOption(defaultDesign(templateId),componentId,'color',componentId*1000+109),'logo',3102);
  config.size=40;config.name='Saved custom order';
  const id=Number(f.run(`require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));
   $conn->exec("UPDATE users SET role='staff' WHERE user_id=3");
   $q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) SELECT 'Unassigned','Staff','unassigned@example.test',password,contact,birthdate,'staff' FROM users WHERE user_id=3");$q->execute();
   $config=json_decode(getenv('VIEW_CONFIG'),true);
   if($config['templateId']===103){
    try{StudioCatalog::snapshot($config,1);throw new RuntimeException('Slip-On cannot sell before opening stock.');}catch(DomainException){}
    $conn->exec('UPDATE template_size_stock SET stock_quantity=1 WHERE template_id=103 AND eu_size=40');
   }
   $shoe=StudioCatalog::snapshot($config,1);$key=bin2hex(random_bytes(16));
   $ids=StudioOrders::place($conn,2,['user'=>2,'key'=>$key,'quantities'=>[],'designs'=>['one'=>['source'=>'studio','shoe'=>$shoe,'notes'=>'Saved order','images'=>['reference'=>['mime'=>'image/png','content'=>file_get_contents('assets/models/white-court-pair-preview.png')]]]]],['checkout_key'=>$key,'payment_method'=>'cod','fulfillment'=>'delivery','contact_name'=>'Test customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address','delivery_centavos'=>'12500','design_prices'=>['one'=>(string)$shoe['pricing']['lineCentavos']]],12500);
   $ops=new AdminOperations($conn);$w=$ops->work('request',$ops->order('request',$ids[0]));(new DeliveryWorkflow($conn))->act('request',$ids[0],1,'confirm_assign',['assignee'=>'3','work_version'=>(string)$w['version']]);echo $ids[0];`,{VIEW_CONFIG:JSON.stringify(config)}));
  const guest=f.client(),admin=f.client(),customer=f.client(),staff=f.client(),unassigned=f.client();
  for(const [client,name] of [[admin,'admin'],[customer,'customer'],[staff,'other'],[unassigned,'unassigned']])await f.login(client,name);
  const url='/controllers/order_design_3d.php?request='+id;
  assert.equal((await guest(url)).status,401);
  for(const client of [customer,unassigned]){const r=await client(url);assert.equal(r.status,404);assert(!(await r.text()).includes('selections'));}
  const before=f.php(`echo json_encode((new AdminOperations($conn))->order('request',${id}));`);
  assert.equal(JSON.parse(JSON.parse(before).shoe_snapshot).configuration.accessories.tongueLogoId,3102);
  for(const client of [admin,staff]){const r=await client(url);assert.equal(r.status,200);assert.match(r.headers.get('cache-control'),/no-store/);const data=await r.json();assert.deepEqual(data.config,JSON.parse(JSON.parse(before).shoe_snapshot).configuration);assert.equal(data.config.templateId,templateId);assert.equal(data.size,40);}
  if(templateId===103){
   const adminTemplates=await(await admin('/views/admin/customization-requests.php?view=templates&template_id=103')).text();
   const staffStock=await(await staff('/views/staff/workspace.php?view=template_inventory')).text();
   assert(adminTemplates.includes('Canvas Slip-On')&&adminTemplates.includes('Stock by size'));
   assert(staffStock.includes('Canvas Slip-On'));
   assert.equal(f.php("echo (int)$conn->query('SELECT stock_quantity FROM template_size_stock WHERE template_id=103 AND eu_size=40')->fetchColumn();"),'0');
  }
  assert.equal(f.php(`echo json_encode((new AdminOperations($conn))->order('request',${id}));`),before,'GET does not change the order');
  let html=await(await admin('/views/admin/customization-requests.php?request='+id)).text();assert.equal(html.split('data-order-3d-open').length-1,1);assert(html.includes('View 3D design'));
  html=await(await staff('/views/staff/workspace.php?kind=request&order='+id)).text();assert(html.includes('View 3D design'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  html=await(await customer('/views/customer/orders.php?request='+id)).text();assert(!html.includes('data-order-3d-open'));
  assert.equal((await admin('/controllers/order_design_3d.php?request=invalid')).status,404);assert.equal((await admin(url,{method:'POST'})).status,405);
  const reference=f.php("echo (new CustomDesignRequests($conn))->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>[],'notes'=>'Non-3D reference','images'=>[]]);");
  assert.equal((await admin('/controllers/order_design_3d.php?request='+reference)).status,404);
  f.php(`$conn->exec("UPDATE admin_order_work SET assignee=4 WHERE order_kind='request' AND order_id=${id}");`);
  assert.equal((await staff(url)).status,404);assert.equal((await unassigned(url)).status,200);
  f.php('$conn->exec("UPDATE users SET active=0 WHERE user_id=4");');
  assert.equal((await unassigned(url)).status,401);
 }finally{await f.close();}
});
