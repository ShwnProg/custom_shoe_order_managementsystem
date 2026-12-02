const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
// Explicit workflow_version=0 seeds pre-revision historical orders for compatibility checks.
test('two-role migration preserves records, rejects legacy access and removes assignment dependencies',{timeout:120000},async()=>{
 const f=await fixture();try{
  f.php(`foreach(['inventory','production','payments','review'] as $role){$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01','admin')");$q->execute([$role,$role.'@example.test',password_hash(getenv('FIXTURE_PASSWORD'),PASSWORD_DEFAULT)]);$q=$conn->prepare('INSERT INTO admin_staff_permissions(user_id,role_key) VALUES(?,?)');$q->execute([(int)$conn->lastInsertId(),$role]);}
  $r=new CustomDesignRequests($conn);$id=$r->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>['contact_name'=>'Customer Test','contact_phone'=>'09123456789','fulfillment'=>'pickup','delivery_address'=>'']],'notes'=>'Keep this design','images'=>[]]);
  $conn->exec("UPDATE custom_design_requests SET workflow_version=0 WHERE id=$id");$o=$r->find($id,null);$r->change($id,1,true,$o['version'],'quote',['customization_cost'=>'100','delivery_cost'=>'0','payment_instructions'=>'Test only','shoe_instructions'=>'Bring shoes']);$o=$r->find($id,null);$r->change($id,2,false,$o['version'],'accept',[]);
  $conn->exec("INSERT INTO admin_order_work(order_kind,order_id,assignee,internal_notes) VALUES('request',$id,4,'Historical notes')");`);
  const snapshot=()=>JSON.parse(f.php(`$data=[];foreach(['custom_design_requests','admin_order_work','admin_staff_permissions','products','product_variants'] as $t)$data[$t]=$conn->query('SELECT * FROM '.$t)->fetchAll(PDO::FETCH_ASSOC);echo json_encode($data);`));
  const before=snapshot();
  assert.equal(f.php("auth_session_start();$u=$conn->query('SELECT * FROM users WHERE user_id=4')->fetch(PDO::FETCH_ASSOC);AuthSecurity::finish(4,$u,true);echo authenticated_user($conn)===null?'denied':'allowed';"),'denied','Old authenticated staff session cannot bypass runtime authorization');
  for(const role of ['inventory','production','payments','review']){
   const r=await f.login(f.client(),role);assert.equal((await r.json()).success,false,'Unmigrated restricted staff must not gain Admin');
  }
  f.php(`$conn->exec("DELETE FROM database_migrations WHERE filename='027_two_user_roles.sql'");`);
  const migration="$_SERVER['argv']=['tools/migrate.php','--apply'];$argv=$_SERVER['argv'];require 'tools/migrate.php';";
  assert(f.run(migration,{DB_NAME:f.database}).includes('Applied: 027_two_user_roles.sql'));
  assert.equal(f.run(migration,{DB_NAME:f.database}),'','Repeated migration is a no-op');
  assert.deepEqual(snapshot(),before,'Orders, designs, stock, assignments and legacy records preserved');
  assert.equal(f.php("echo $conn->query(\"SELECT COUNT(*) FROM users WHERE user_id>=4 AND role='customer' AND session_version=2\")->fetchColumn();"),'4');
  assert.equal(f.php("echo $conn->query(\"SELECT role FROM users WHERE user_id=1\")->fetchColumn();"),'admin');
  for(const role of ['inventory','production','payments','review','customer']){
   const client=f.client();assert.equal((await (await f.login(client,role)).json()).success,true);
   assert.equal((await client('/views/admin/customization-requests.php?view=dashboard')).status,403);
   assert.equal((await client('/views/customer/orders.php')).status,200);
  }
  const admin=f.client();assert.equal((await (await f.login(admin)).json()).success,true);
  for(const view of ['dashboard','orders','requests','studio','ready','payments','production','fulfillment','products','templates','reports','notifications','audit','settings']){
   const r=await admin('/views/admin/customization-requests.php?view='+view),html=await r.text();assert.equal(r.status,200,view);assert(!/Fatal error|Warning:|SQLSTATE/.test(html),view);assert(!html.includes('Assigned to you'));assert(!html.includes('name="assignee"'));assert(!html.includes('Staff Permissions'));
  }
  assert.equal((await admin('/views/admin/customization-requests.php?view=staff')).status,410);
  let html=await (await admin('/views/admin/customization-requests.php?request=1')).text();
  const post=values=>admin('/controllers/admin_operations.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),...values})});
  assert.equal((await post({action:'staff_permissions',staff_id:'2',staff_role:'full'})).status,410);
  const customer=f.client();await f.login(customer,'customer');const ch=await (await customer('/views/customer/orders.php')).text();
  assert.equal((await customer('/controllers/admin_operations.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(ch),action:'staff_permissions',staff_id:'2',staff_role:'full'})})).status,403);
  const work=()=>JSON.parse(f.php("echo json_encode($conn->query(\"SELECT * FROM admin_order_work WHERE order_kind='request' AND order_id=1\")->fetch(PDO::FETCH_ASSOC));"));
  let w=work();await post({action:'work_save',order_kind:'request',order_id:'1',work_version:String(w.version),assignee:'1'});assert.deepEqual(work(),w,'Retired assignment mutation is rejected');
  await post({action:'work_save',order_kind:'request',order_id:'1',work_version:String(w.version),due_date:'2026-12-31',internal_notes:'Admin handles the order'});
  w=work();assert.equal(w.internal_notes,'Admin handles the order');assert.equal(w.due_date,'2026-12-31');assert.equal(w.assignee,4,'Historical assignment remains intact');
  assert.equal(f.php("echo $conn->query(\"SELECT role FROM users WHERE user_id=2\")->fetchColumn();"),'customer');
 }finally{await f.close();}
});
