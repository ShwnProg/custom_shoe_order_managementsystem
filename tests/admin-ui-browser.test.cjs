const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs/promises'),path=require('node:path'),{randomBytes}=require('node:crypto'),{execFileSync}=require('node:child_process'),{pathToFileURL}=require('node:url');
const {startPhpServer,phpExecutable}=require('../tools/php-server.cjs'),{chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('admin UI hierarchy, grouped navigation, header notifications, permissions and responsive renders',{timeout:240000},async()=>{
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
  const errors=[];async function newPage(width=1366){const p=await browser.newPage({viewport:{width,height:900}});await p.route('**/*',r=>r.request().url().startsWith(server.url)?r.continue():r.abort());p.on('pageerror',e=>errors.push(e.message));p.on('dialog',d=>d.accept());return p;}
  const customer=await newPage(),admin=await newPage();
  async function login(page,who){await page.goto(server.url+'/views/auth/login.php');await page.getByLabel('Email address').fill(who+'@example.test');await page.getByLabel('Password',{exact:true}).fill(password);await page.getByRole('button',{name:'Sign in',exact:true}).click();await page.waitForURL(who==='admin'?'**/views/admin/customization-requests.php?view=dashboard':'**/views/customer/collection.php');}

  await login(admin,'admin');
  const stage=process.env.VELTRA_UI_CAPTURE==='before'?'before':'after';
  const directory='artifacts/admin-ui/'+stage;await fs.mkdir(directory,{recursive:true});
  const url=(view,extra='')=>server.url+'/views/admin/customization-requests.php?view='+view+extra;
  async function checkPage(view,extra=''){const response=await admin.goto(url(view,extra));assert.equal(response.status(),200,view);await admin.locator('h1').waitFor();assert.equal(await admin.locator('h1').count(),1);assert(await admin.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),view+' overflow');assert(!/Fatal error|Warning:|Notice:/.test(await admin.locator('body').innerText()),view+' PHP errors');}
  for(const view of ['dashboard','studio','ready','requests','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','staff']){await checkPage(view);if(['dashboard','requests','products','templates','reports'].includes(view))await admin.screenshot({path:directory+'/'+view+'-desktop.png'});}
  await checkPage('requests','&request=2');await admin.screenshot({path:directory+'/detail-desktop.png'});
  await admin.setViewportSize({width:768,height:1024});await checkPage('ready');await admin.screenshot({path:directory+'/orders-tablet.png'});
  await admin.setViewportSize({width:390,height:844});await checkPage('dashboard');await admin.screenshot({path:directory+'/dashboard-mobile.png'});await admin.getByRole('button',{name:'Open navigation',exact:true}).click();await admin.screenshot({path:directory+'/navigation-mobile.png'});await admin.keyboard.press('Escape');
  await checkPage('requests','&request=2');await admin.screenshot({path:directory+'/detail-mobile.png'});
  if(stage==='after'){
   await admin.setViewportSize({width:1366,height:900});await checkPage('studio','&request=1');assert.equal(await admin.locator('.admin-navigation [aria-current="page"]').innerText(),'Orders');
   assert.deepEqual(await admin.locator('.admin-nav-group-label').allTextContents(),['Overview','Order operations','Catalog','Reports']);
   assert.equal(await admin.locator('.admin-navigation a').filter({hasText:'Notifications'}).count(),0);
   assert.equal(await admin.getByRole('link',{name:/Notifications.*unread/}).count(),1);
   await admin.getByRole('link',{name:'Orders',exact:true}).focus();await Promise.all([admin.waitForURL('**/customization-requests.php?view=orders'),admin.keyboard.press('Enter')]);assert(new URL(admin.url()).searchParams.get('view')==='orders');
   await admin.getByRole('link',{name:/Notifications.*unread/}).click();await admin.getByRole('button',{name:'Mark as read',exact:true}).first().click();await admin.waitForLoadState('load');
   await checkPage('ready');await admin.getByLabel('Search orders',{exact:true}).fill('not-found-unique');await admin.getByRole('button',{name:'Apply',exact:true}).click();await admin.getByRole('heading',{name:'No matching ready-made orders',exact:true}).waitFor();await admin.getByRole('link',{name:'Clear filters',exact:true}).click();
   for(const width of [768,390]){await admin.setViewportSize({width,height:844});await checkPage('reports');await admin.getByRole('button',{name:'Open navigation',exact:true}).click();assert.equal(await admin.locator('.admin-workspace').evaluate(n=>n.inert),true);await admin.keyboard.press('Escape');assert.equal(await admin.getByRole('button',{name:'Open navigation',exact:true}).evaluate(n=>n===document.activeElement),true);}

   for(const view of ['studio','ready','requests','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','staff']){await admin.setViewportSize({width:390,height:844});await checkPage(view);}
   php("require 'autoload.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec(\"UPDATE users SET firstname='Alexandria-Margaret',lastname='De la Cruz-Santiago' WHERE email='customer@example.test'\");$conn->exec(\"UPDATE products SET name='Urban High-Top Sneaker with Canvas Panels and Contrasting Neutral Details'\");");
   for(const width of [1366,390,320]){await admin.setViewportSize({width,height:900});await checkPage('requests');await checkPage('products');if(width===390)await admin.screenshot({path:directory+'/long-values-mobile.png'});}
   await admin.setViewportSize({width:1366,height:900});
   await checkPage('products');
   await admin.getByLabel('Search products',{exact:true}).fill('no-such-product-ux');
   assert.equal(await admin.locator('#product-records [data-search-row]:visible').count(),0);
   assert.equal(await admin.locator('#product-empty').isVisible(),true);
   await admin.getByRole('button',{name:'Reset search',exact:true}).click();
   assert((await admin.locator('#product-records [data-search-row]:visible').count())>0);
   await checkPage('audit');
   await admin.getByLabel('Search activity',{exact:true}).fill('no-such-event-ux');
   assert.equal(await admin.locator('#audit-empty').isVisible(),true);
   await admin.getByRole('button',{name:'Reset search',exact:true}).click();
   await admin.screenshot({path:directory+'/audit-desktop.png'});
   await checkPage('staff');
   await admin.getByRole('button',{name:'Save staff permissions',exact:true}).click();
   assert.equal(await admin.locator('#staff-email').getAttribute('aria-invalid'),'true');
   assert((await admin.locator('#staff-email-error').innerText()).length>0);
   await admin.getByLabel('Existing account email',{exact:true}).fill('admin@example.test');
   await admin.getByRole('button',{name:'Save staff permissions',exact:true}).click();
   assert.equal(await admin.locator('.admin-confirm').isVisible(),true);
   await admin.keyboard.press('Escape');
   assert.equal(await admin.getByRole('button',{name:'Save staff permissions',exact:true}).evaluate(n=>n===document.activeElement),true);
   await admin.screenshot({path:directory+'/staff-desktop.png'});
   await checkPage('requests','&request=2');
   assert((await admin.locator('.admin-back .system-icon').boundingBox()).width<=20,'Back icon must stay compact');
   const imageLink=admin.locator('.request-review-images a').first();
   await imageLink.click();
   assert.equal(await admin.locator('.admin-image-dialog').isVisible(),true);
   await admin.waitForFunction(()=>{const image=document.querySelector('.admin-image-dialog img');return image.complete&&image.naturalWidth>0;});
   await admin.keyboard.press('Escape');
   assert.equal(await imageLink.evaluate(n=>n===document.activeElement),true);
   php("require 'autoload.php';$conn->exec('USE '.getenv('OPS_UI_DB'));$conn->exec(\"INSERT INTO admin_staff_permissions(user_id,role_key) SELECT user_id,'inventory' FROM users WHERE email='admin@example.test'\");");await checkPage('dashboard');assert.deepEqual((await admin.locator('.admin-navigation a').allTextContents()).map(s=>s.trim()),['Dashboard','Products']);assert.equal((await admin.request.get(url('payments'))).status(),403);
  }
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server?.close();php("require 'autoload.php';$name=getenv('OPS_UI_DB');if(!preg_match('/^veltra_ops_ui_[a-f0-9]{10}$/D',$name))exit(1);$conn->exec('DROP DATABASE IF EXISTS '.$name);");}
});
