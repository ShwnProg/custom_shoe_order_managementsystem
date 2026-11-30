const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs/promises'),path=require('node:path'),{randomBytes}=require('node:crypto'),{execFileSync}=require('node:child_process'),{pathToFileURL}=require('node:url');
const {startPhpServer,phpExecutable}=require('../tools/php-server.cjs'),{chromium}=require("playwright");
test('minimal admin dashboard, accurate queues, compact empty states and responsive navigation',{timeout:240000},async()=>{
 const database='veltra_ops_ui_'+randomBytes(5).toString('hex'),password='Operations-test-password-47';
 const {defaultDesign}=await import(pathToFileURL(path.resolve('src/js/studio/state.js')));const config=defaultDesign(102);config.size=40;
 const php=code=>execFileSync(phpExecutable(),['-r',code],{env:{...process.env,OPS_UI_DB:database,OPS_UI_PASS:password,OPS_UI_CONFIG:JSON.stringify(config)},windowsHide:true,encoding:'utf8'});
 let server,browser;
 try{
  php(`require 'autoload.php';$definition=$conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];$conn->exec('CREATE DATABASE '.getenv('OPS_UI_DB').' CHARACTER SET utf8mb4');$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec($definition);if($conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch())$conn->exec('ALTER TABLE users DROP COLUMN role');$conn->exec(file_get_contents('database/schema.sql'));foreach(['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations'] as $m)$conn->exec(file_get_contents('database/migrations/'.$m.'.sql'));
   $s=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01',?)");foreach(['customer','admin','other'] as $role)$s->execute([ucfirst($role),$role.'@example.test',password_hash(getenv('OPS_UI_PASS'),PASSWORD_DEFAULT),$role==='admin'?'admin':'customer']);
   $owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();$admin=(int)$conn->query("SELECT user_id FROM users WHERE email='admin@example.test'")->fetchColumn();$requests=new CustomDesignRequests($conn);$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/veltra-street-pair-preview.png')];$cfg=json_decode(getenv('OPS_UI_CONFIG'),true);$shoe=StudioCatalog::snapshot($cfg,1);
   $id=$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>'studio','shoe'=>$shoe,'notes'=>'Original design','images'=>['reference'=>$image]]);$r=$requests->find($id,null);$requests->change($id,$admin,true,$r['version'],'request_changes',['message'=>'Change the outer accent to red.']);
   $id=$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>null,'notes'=>'Custom upper','images'=>['reference'=>$image]]);$r=$requests->find($id,null);$requests->change($id,$admin,true,$r['version'],'quote',['customization_cost'=>'100','delivery_cost'=>'20','payment_instructions'=>'Pay at the shop','shoe_instructions'=>'Drop off shoes']);$r=$requests->find($id,null);$requests->change($id,$owner,false,$r['version'],'accept',[]);
   (new ReadyPairOrders($conn))->createLines($owner,[10036=>1],[10036=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','delivery_centavos'=>'12500','payment_method'=>'cod','contact_name'=>'Customer Test','contact_phone'=>'09123456789','delivery_address'=>'Test address'],12500);
  `);
  server=await startPhpServer(process.cwd(),{env:{DB_NAME:database}});browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const errors=[];async function newPage(width=1366){const p=await browser.newPage({viewport:{width,height:768}});await p.route('**/*',r=>r.request().url().startsWith(server.url)?r.continue():r.abort());p.on('pageerror',e=>errors.push(e.message));p.on('dialog',d=>d.accept());return p;}
  const customer=await newPage(),admin=await newPage();
  async function login(page,who){await page.goto(server.url+'/views/auth/login.php');await page.getByLabel('Email address').fill(who+'@example.test');await page.getByLabel('Password',{exact:true}).fill(password);await page.getByRole('button',{name:'Sign in',exact:true}).click();await page.waitForURL(who==='admin'?'**/views/admin/customization-requests.php?view=dashboard':'**/views/customer/collection.php');}

  await login(admin,'admin');
  const stage=process.env.VELTRA_MINIMAL_CAPTURE==='before'?'before':'after';
  const directory='artifacts/admin-minimal/'+stage;await fs.mkdir(directory,{recursive:true});
  const url=(view,extra='')=>server.url+'/views/admin/customization-requests.php?view='+view+extra;
  async function checkPage(view,extra=''){const response=await admin.goto(url(view,extra));assert.equal(response.status(),200,view);await admin.locator('h1').waitFor();assert.equal(await admin.locator('h1').count(),1);assert(await admin.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),view+' overflow');assert(!/Fatal error|Warning:|Notice:/.test(await admin.locator('body').innerText()),view+' PHP errors');}
  for(const view of ['dashboard','studio','ready','requests','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','staff']){await checkPage(view);if(['dashboard','requests','products','templates','reports'].includes(view))await admin.screenshot({path:directory+'/'+view+'-desktop.png'});}
  await checkPage('requests','&request=2');await admin.screenshot({path:directory+'/detail-desktop.png'});
  await admin.setViewportSize({width:768,height:1024});await checkPage('ready');await admin.screenshot({path:directory+'/orders-tablet.png'});
  await admin.setViewportSize({width:390,height:844});await checkPage('dashboard');await admin.screenshot({path:directory+'/dashboard-mobile.png'});await admin.getByRole('button',{name:'Open navigation',exact:true}).click();await admin.screenshot({path:directory+'/navigation-mobile.png'});await admin.keyboard.press('Escape');
  await checkPage('requests','&request=2');await admin.screenshot({path:directory+'/detail-mobile.png'});
  if(stage==='after'){
   await admin.setViewportSize({width:1366,height:768});await checkPage('studio','&request=1');assert.equal(await admin.locator('.admin-navigation [aria-current="page"]').innerText(),'Orders');
   assert.deepEqual(await admin.locator('.admin-nav-group-label').allTextContents(),['Overview','Order operations','Catalog','Reports']);
   assert.equal(await admin.locator('.admin-navigation a').filter({hasText:'Notifications'}).count(),0);
   assert.equal(await admin.getByRole('link',{name:/Notifications.*unread/}).count(),1);
   await admin.getByRole('link',{name:'Orders',exact:true}).focus();await admin.keyboard.press('Enter');assert(new URL(admin.url()).searchParams.get('view')==='orders');
   await admin.getByRole('link',{name:/Notifications.*unread/}).click();await admin.getByRole('button',{name:'Mark as read',exact:true}).first().click();await admin.waitForLoadState('load');
   await checkPage('ready');await admin.getByLabel('Search orders',{exact:true}).fill('not-found-unique');await admin.getByRole('button',{name:'Apply',exact:true}).click();await admin.getByRole('heading',{name:'No matching ready-made orders',exact:true}).waitFor();await admin.getByRole('link',{name:'Clear filters',exact:true}).click();
   for(const width of [768,390]){await admin.setViewportSize({width,height:844});await checkPage('reports');await admin.getByRole('button',{name:'Open navigation',exact:true}).click();assert.equal(await admin.locator('.admin-workspace').evaluate(n=>n.inert),true);await admin.keyboard.press('Escape');assert.equal(await admin.getByRole('button',{name:'Open navigation',exact:true}).evaluate(n=>n===document.activeElement),true);}


   php(`require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$ops=new AdminOperations($conn);$requests=new CustomDesignRequests($conn);$ready=new ReadyPairOrders($conn);$owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();$actor=(int)$conn->query("SELECT user_id FROM users WHERE email='admin@example.test'")->fetchColumn();$shoe=StudioCatalog::snapshot(json_decode(getenv('OPS_UI_CONFIG'),true),1);$image=['mime'=>'image/png','content'=>file_get_contents('assets/models/veltra-street-pair-preview.png')];
   foreach(['own','studio','studio','studio','studio'] as $source)$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>$source,'shoe'=>$source==='studio'?$shoe:null,'notes'=>'Dashboard boundary fixture','images'=>['reference'=>$image]]);
   $conn->exec("UPDATE custom_design_requests SET status='quality_check' WHERE id IN (5,6)");$conn->exec("UPDATE custom_design_requests SET status='in_production' WHERE id=7");$conn->exec("INSERT INTO admin_order_work(order_kind,order_id,qc_state,due_date) VALUES('request',5,'pass',NULL),('request',6,'pending',NULL),('request',7,'pending',DATE_SUB(CURRENT_DATE(),INTERVAL 1 DAY))");
   foreach(['20','30'] as $amount){$work=$ops->work('request',$ops->order('request',2));$ops->act('request',2,$actor,true,'payment_entry',['work_version'=>(string)$work['version'],'amount'=>$amount,'method'=>'cash','payment_date'=>date('Y-m-d'),'submission_key'=>bin2hex(random_bytes(16))]);}
   $input=['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','delivery_centavos'=>'12500','payment_method'=>'cod','contact_name'=>'Customer','contact_phone'=>'09123456789','delivery_address'=>'Fixture address'];$ready->createLines($owner,[10036=>1,10037=>1],[10036=>'820000',10037=>'820000'],$input,12500);
   foreach([1,2] as $id)foreach(['confirmed','packing'] as $stage){$work=$ops->work('ready',$ops->order('ready',$id));$ops->act('ready',$id,$actor,true,'ready_stage',['work_version'=>(string)$work['version'],'stage'=>$stage]);}
   `);
   await admin.setViewportSize({width:1366,height:768});await checkPage('dashboard');
   assert.equal(await admin.locator('[data-summary]').count(),4);const viewAll=admin.locator('.admin-queue-links').first();await viewAll.locator('summary').focus();await admin.keyboard.press('Enter');assert.equal(await viewAll.evaluate(n=>n.open),true);await admin.keyboard.press('Escape');assert.equal(await viewAll.evaluate(n=>n.open),false);
   for(const [key,count] of Object.entries({review:'2',payments:'2',production:'1',fulfillment:'3'}))assert.equal(await admin.locator('[data-summary="'+key+'"] strong').innerText(),count);
   assert.match(await admin.locator('[data-summary="payments"]').innerText(),/entries/);
   assert.equal(await admin.locator('.admin-attention-row').count(),5);assert.match(await admin.locator('.admin-attention-row').first().innerText(),/Overdue/);
   assert((await admin.locator('#recent-title').boundingBox()).y<620,'Recent orders must appear in initial desktop viewport');
   assert(await admin.locator('.admin-navigation').evaluate(n=>n.scrollHeight<=n.clientHeight),'Collapsed desktop sidebar should fit');
   await admin.screenshot({path:directory+'/dashboard-populated-desktop.png'});await admin.setViewportSize({width:390,height:844});await checkPage('dashboard');await admin.screenshot({path:directory+'/dashboard-populated-mobile.png'});await admin.setViewportSize({width:1366,height:768});await checkPage('dashboard');
   await admin.locator('[data-summary="payments"] a').click();await admin.waitForLoadState('load');assert.equal(await admin.locator('.admin-compact-table tbody tr').count(),2);assert.match(await admin.locator('.admin-compact-table').innerText(),/VR-00002/);
   await checkPage('fulfillment','&status=dispatch');assert.equal(await admin.locator('.admin-queue-row').count(),1);assert.match(await admin.locator('.admin-queue-row').innerText(),/VR-00005/);
   await checkPage('ready','&status=stage_dispatch');assert.equal(await admin.locator('[data-ready-order]').count(),2);
   await checkPage('production','&status=working');assert.equal(await admin.locator('.admin-queue-row').count(),1);
   await checkPage('studio','&status=review');assert.equal(await admin.locator('.admin-queue-row').count(),1);
   await checkPage('requests','&status=review');assert.equal(await admin.locator('.admin-queue-row').count(),1);
   php("require 'autoload.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec(\"UPDATE custom_design_requests SET status='completed'\");$conn->exec(\"UPDATE ready_pair_orders SET status='paid'\");$conn->exec(\"UPDATE admin_order_work SET fulfillment='completed' WHERE order_kind='ready'\");$conn->exec(\"UPDATE admin_payments SET status='rejected' WHERE status='pending'\");");
   await checkPage('dashboard');assert.match(await admin.locator('.admin-caught-up').innerText(),/caught up/);assert.equal(await admin.locator('.admin-attention-row').count(),0);assert((await admin.locator('.admin-caught-up').boundingBox()).height<45);await admin.screenshot({path:directory+'/dashboard-empty-desktop.png'});
   for(const view of ['studio','ready','requests','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','staff']){await admin.setViewportSize({width:390,height:844});await checkPage(view);}
   php("require 'autoload.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec(\"UPDATE users SET firstname='Alexandria-Margaret',lastname='De la Cruz-Santiago' WHERE email='customer@example.test'\");$conn->exec(\"UPDATE products SET name='Urban High-Top Sneaker with Canvas Panels and Contrasting Neutral Details'\");");
   for(const width of [1366,390,320]){await admin.setViewportSize({width,height:768});await checkPage('requests');await checkPage('products');if(width===390)await admin.screenshot({path:directory+'/long-values-mobile.png'});}
   await admin.setViewportSize({width:1366,height:768});
   php("require 'autoload.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec(\"INSERT INTO admin_staff_permissions(user_id,role_key) SELECT user_id,'inventory' FROM users WHERE email='admin@example.test'\");");await checkPage('dashboard');assert.deepEqual((await admin.locator('.admin-navigation a').allTextContents()).map(s=>s.trim()),['Dashboard','Products']);assert.equal((await admin.request.get(url('payments'))).status(),403);
  }
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server?.close();php("require 'autoload.php';$name=getenv('OPS_UI_DB');if(!preg_match('/^veltra_ops_ui_[a-f0-9]{10}$/D',$name))exit(1);$conn->exec('DROP DATABASE IF EXISTS '.$name);");}
});
