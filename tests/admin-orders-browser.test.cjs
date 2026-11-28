const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path'),fs=require('node:fs/promises');
const {randomBytes}=require('node:crypto'),{execFileSync}=require('node:child_process'),{pathToFileURL}=require('node:url');
const {startPhpServer,phpExecutable}=require('../tools/php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('admin source menus, scoped pagination, immutable submissions, mixed ready lines and accessible mobile navigation',{timeout:180000},async()=>{
 const database='veltra_admin_test_'+randomBytes(5).toString('hex'),password='Admin-navigation-test-47';
 const {defaultDesign}=await import(pathToFileURL(path.resolve('src/js/studio/state.js')));
 const config=defaultDesign(102);config.size=40;config.name='Submitted high top';
 const php=code=>execFileSync(phpExecutable(),['-r',code],{encoding:'utf8',windowsHide:true,env:{...process.env,VELTRA_ADMIN_DB:database,VELTRA_ADMIN_PASS:password,VELTRA_ADMIN_CONFIG:JSON.stringify(config),STRIPE_SECRET_KEY:'sk_test_fixture',STRIPE_PUBLISHABLE_KEY:'pk_test_fixture'}});
 let server,browser;
 try{
  php(`require 'autoload.php';
   $definition=$conn->query('SHOW CREATE TABLE users')->fetch(PDO::FETCH_NUM)[1];
   $conn->exec('CREATE DATABASE '.getenv('VELTRA_ADMIN_DB').' CHARACTER SET utf8mb4');$conn->exec('USE '.getenv('VELTRA_ADMIN_DB'));$conn->exec($definition);
   if($conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch())$conn->exec('ALTER TABLE users DROP COLUMN role');
   $conn->exec(file_get_contents('database/schema.sql'));
   foreach(['012_custom_design_requests','013_user_roles','014_manage_catalog','015_ready_pair_orders','016_ready_pair_payment_methods','017_cart_checkout','018_studio_saved_designs','025_admin_security','020_admin_operations','021_stripe_demo','022_stripe_card_fields','026_payment_environments'] as $migration)$conn->exec(file_get_contents('database/migrations/'.$migration.'.sql'));
   $insert=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,?,?,?,?,'2000-01-01',?)");
   foreach(['customer','admin'] as $role)$insert->execute([ucfirst($role),'Review',$role.'@example.test',password_hash(getenv('VELTRA_ADMIN_PASS'),PASSWORD_DEFAULT),'09123456789',$role]);
   $owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();
   $cfg=json_decode(getenv('VELTRA_ADMIN_CONFIG'),true);$shoe=StudioCatalog::snapshot($cfg,1);
   $image=['mime'=>'image/png','content'=>file_get_contents('assets/models/veltra-street-pair-preview.png')];
   $requests=new CustomDesignRequests($conn);$ready=new ReadyPairOrders($conn);
   foreach(['own','catalog'] as $source)$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>$source,'shoe'=>$source==='catalog'?$ready->selection(10036):null,'notes'=>'Reference-based design','images'=>['reference'=>$image]]);
   for($i=0;$i<27;$i++)$requests->submit($owner,bin2hex(random_bytes(16)),['source'=>'studio','shoe'=>$shoe,'notes'=>'','images'=>['reference'=>$image]]);
   $saved=$conn->prepare('INSERT INTO studio_saved_designs(id,user_id,template_id,configuration,pricing_snapshot,preview,presentation_version) VALUES(?,?,?,?,?,?,?)');
   $saved->execute(['11111111-1111-4111-8111-111111111111',$owner,102,json_encode($cfg),json_encode($shoe['pricing']),'data:image/png;base64,'.base64_encode($image['content']),'test']);
   $cfg['name']='Edited saved-only title';$conn->prepare('UPDATE studio_saved_designs SET configuration=?')->execute([json_encode($cfg)]);
   for($i=0;$i<27;$i++)$ready->createLines($owner,[10036=>1,10037=>1],[10036=>'820000',10037=>'820000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','delivery_centavos'=>'12500','payment_method'=>$i===0?'cod':'card','contact_name'=>'Customer Review','contact_phone'=>'09123456789','delivery_address'=>'Test delivery address'],12500);
  `);
  server=await startPhpServer(process.cwd(),{env:{DB_NAME:database}});browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1366,height:900}}),errors=[];
  await page.route('**/*',r=>r.request().url().startsWith(server.url)?r.continue():r.abort());page.on('pageerror',e=>errors.push(e.message));
  const base=server.url+'/views/admin/customization-requests.php';
  await page.goto(base+'?view=studio');await page.getByLabel('Email address').fill('admin@example.test');await page.getByLabel('Password',{exact:true}).fill(password);await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await page.getByRole('heading',{name:'3D Design Orders',exact:true}).waitFor();
  const ordersLink=page.getByRole('link',{name:'Orders',exact:true});
  assert.equal(await ordersLink.getAttribute('aria-current'),'page');
  await ordersLink.click();await page.waitForLoadState('load');
  assert.equal(await page.locator('.flow-order').count(),20);
  await page.getByRole('link',{name:'Dashboard',exact:true}).click();await page.waitForLoadState('load');
  await page.goto(base+'?view=studio');
  assert.equal(await page.locator('.admin-queue-row').count(),25);assert.equal(await page.getByText('Edited saved-only title',{exact:true}).count(),0);
  await page.getByRole('link',{name:'Next',exact:true}).click();assert.equal(await page.locator('.admin-queue-row').count(),2);assert.equal(new URL(page.url()).searchParams.get('view'),'studio');
  await page.getByRole('link',{name:'Previous',exact:true}).click();assert.equal(await page.locator('.admin-queue-row').count(),25);
  await page.getByLabel('Search orders').fill('VR-00001');await page.getByRole('button',{name:'Apply',exact:true}).click();await page.getByRole('heading',{name:'No matching 3D design orders',exact:true}).waitFor();
  await page.goto(base+'?view=requests');assert.equal(await page.locator('.admin-queue-row').count(),2);
  assert.match(await page.locator('.admin-queue-row').nth(1).innerText(),/Customer-owned/);
  await page.goto(base+'?request=3');assert.equal(await page.locator('.admin-navigation [aria-current="page"]').innerText(),'Orders');
  await page.getByText('Submitted high top',{exact:true}).waitFor();assert.equal(await page.getByText('Edited saved-only title',{exact:true}).count(),0);
  assert(await page.getByRole('link',{name:'Back to 3D Design Orders'}).count());assert(await page.locator('.request-review-images img').count());
  assert.equal((await page.request.get(base+'?view=requests&request=3')).status(),404);
  assert.equal((await page.request.get(base+'?view=studio&request=1')).status(),404);
  assert.equal((await page.request.get(base+'?view=unsupported')).status(),400);
  assert.equal((await page.request.get(base+'?view=ready&status=working')).status(),400);
  await page.goto(base+'?view=ready');assert.equal(await page.locator('[data-ready-order]').count(),25);
  await page.getByRole('link',{name:'Next',exact:true}).click();assert.equal(await page.locator('[data-ready-order]').count(),2);
  await page.getByRole('link',{name:'View order VP-00001',exact:true}).click();
  await page.getByRole('heading',{name:'VP-00001',exact:true}).waitFor();assert.equal(await page.locator('.admin-navigation [aria-current="page"]').innerText(),'Orders');
  assert.match(await page.locator('.request-details-overview').innerText(),/Qty 1[\s\S]*Qty 1/);assert.match(await page.locator('.request-pricing').first().innerText(),/16,525/);
  assert.equal(await page.getByRole('button',{name:'Cancel order',exact:true}).count(),0,'admin must not submit the customer cancellation form');
  await page.goto(base+'?view=ready&q=VP-00001');assert.equal(await page.locator('[data-ready-order]').count(),1);
  await page.getByLabel('Payment / fulfillment status',{exact:true}).selectOption('cancelled');await page.getByRole('button',{name:'Apply',exact:true}).click();await page.getByRole('heading',{name:'No matching ready-made orders',exact:true}).waitFor();

  php(`require 'autoload.php';$conn->exec('USE '.getenv('VELTRA_ADMIN_DB'));$remote=[];$service=new StripeCardPayments($conn,function($method,$path,$fields,$key)use(&$remote){if($method==='POST')$remote=['id'=>'pi_adminfixture','livemode'=>false,'currency'=>'php','amount'=>$fields['amount'],'amount_received'=>0,'metadata'=>$fields['metadata'],'status'=>'requires_payment_method','client_secret'=>'fixture_secret'];return $remote;});$owner=(int)$conn->query("SELECT user_id FROM users WHERE email='customer@example.test'")->fetchColumn();$attempt=$service->start('ready',2,$owner);$remote['status']='succeeded';$remote['amount_received']=$remote['amount'];$service->refresh($attempt['attempt'],$owner);`);
  // Payment navigation must include checkout orders, not only pending manual entries.
  await page.getByRole('link',{name:'Payments',exact:true}).click();
  await page.getByRole('heading',{name:'Order payments',exact:true}).waitFor();
  assert.equal(await page.locator('[data-payment-order]').count(),25);
  await page.getByRole('link',{name:/Cash on delivery 1/}).click();
  assert.equal(await page.locator('[data-payment-order]').count(),1);
  assert.match(await page.locator('[data-payment-order]').innerText(),/VP-00001/);
  await page.getByRole('link',{name:'Review submitted entries',exact:true}).click();
  await page.getByRole('heading',{name:'No entries to review',exact:true}).waitFor();
  await page.goto(base+'?view=payments&status=verified&q=VP-00002');
  assert.equal(await page.locator('[data-payment-order]').count(),1);
  // Fulfillment entry point includes confirmed-payment and COD ready-made orders.
  await page.goto(base+'?view=production');
  assert.equal(await page.locator('[data-ready-order]').count(),2);
  await page.getByRole('link',{name:'View order VP-00001',exact:true}).click();
  await page.getByLabel('Next stage',{exact:true}).selectOption('confirmed');
  await page.getByRole('button',{name:'Update fulfillment',exact:true}).click();
  await page.locator('.admin-confirm [data-confirm-apply]').click();
  await page.waitForLoadState('load');
  assert.equal(await page.getByLabel('Next stage',{exact:true}).inputValue(),'packing');
  await page.getByRole('button',{name:'Update fulfillment',exact:true}).click();
  await page.locator('.admin-confirm [data-confirm-apply]').click();
  await page.waitForLoadState('load');
  await page.goto(base+'?view=fulfillment&status=dispatch');
  assert.equal(await page.locator('[data-ready-order]').count(),1);
  await page.goto(base+'?view=fulfillment&status=shipped');
  assert.equal(await page.locator('[data-ready-order]').count(),0);
  // Template switch and save must affect the selected template only.
  await page.goto(base+'?view=templates');
  await page.getByLabel('Template',{exact:true}).selectOption('102');
  await page.getByRole('button',{name:'Open template',exact:true}).click();
  assert.equal(new URL(page.url()).searchParams.get('template_id'),'102');
  assert.equal(await page.getByLabel('Template name',{exact:true}).inputValue(),'High-Top Sneaker');
  await page.getByLabel('Base pair price (PHP)',{exact:true}).fill('2750');
  await page.getByRole('button',{name:'Save template settings',exact:true}).click();
  await page.waitForLoadState('load');
  assert.equal(await page.getByLabel('Base pair price (PHP)',{exact:true}).inputValue(),'2750.00');
  await page.locator('.admin-template-card').first().click();
  assert.equal(await page.getByLabel('Template name',{exact:true}).inputValue(),'Low-Top Sneaker');
  assert.equal(await page.getByLabel('Base pair price (PHP)',{exact:true}).inputValue(),'2400.00');
  await fs.mkdir('artifacts/admin-refresh',{recursive:true});
  for(const width of [1366,768,390]){
   await page.setViewportSize({width,height:900});
   for(const view of ['dashboard','orders','payments','production','fulfillment','products','templates','reports','notifications','audit','settings','staff']){
    const response=await page.goto(base+'?view='+view);assert.equal(response.status(),200,view);
    if(!(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth))) {await page.screenshot({path:'artifacts/admin-refresh/overflow.png'});console.log(await page.evaluate(()=>({width:innerWidth,doc:document.documentElement.scrollWidth,nodes:[...document.querySelectorAll('.admin-content,.admin-content > section,.admin-filter-tabs,.admin-section-heading,.ops-table-wrap')].map(n=>({class:n.className,x:n.getBoundingClientRect().x,w:n.getBoundingClientRect().width,sw:n.scrollWidth,overflow:getComputedStyle(n).overflowX}))})));}
    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),view+' overflow '+width+' '+JSON.stringify(await page.evaluate(()=>[...document.querySelectorAll('body *')].filter(n=>n.getBoundingClientRect().right>innerWidth+1&&getComputedStyle(n).position!=='fixed').slice(0,12).map(n=>[n.tagName,n.className,n.getBoundingClientRect().width]))));
    assert(!/Fatal error|Warning:|Notice:/.test(await page.locator('body').innerText()),view+' PHP warning');
    if(width!==768)await page.screenshot({path:'artifacts/admin-refresh/'+view+'-'+width+'.png'});
   }
  }
  await page.setViewportSize({width:1366,height:900});
  await fs.mkdir('artifacts/admin-orders',{recursive:true});
  for(const view of ['studio','ready','requests']){await page.goto(base+'?view='+view);if(view==='studio')await page.locator('.admin-order-preview').first().evaluate(i=>i.decode());await page.screenshot({path:'artifacts/admin-orders/'+view+'-desktop.png'});}
  await page.setViewportSize({width:390,height:844});await page.goto(base+'?view=studio');assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  await page.getByRole('button',{name:'Open navigation',exact:true}).click();
  assert.equal(await page.getByRole('button',{name:'Open navigation',exact:true}).getAttribute('aria-expanded'),'true');
  await page.locator('#admin-sidebar summary').filter({hasText:'Administration'}).focus();await page.keyboard.press('Tab');assert.equal(await page.evaluate(()=>document.activeElement.getAttribute('aria-label')),'VELTRA dashboard');
  await page.keyboard.press('Shift+Tab');assert.equal(await page.evaluate(()=>document.activeElement.textContent.trim()),'Administration');
  await page.keyboard.press('Enter');await page.getByRole('link',{name:'Staff Permissions',exact:true}).focus();await page.keyboard.press('Tab');assert.equal(await page.evaluate(()=>document.activeElement.getAttribute('aria-label')),'VELTRA dashboard');
  await page.keyboard.press('Tab');assert.equal(await page.evaluate(()=>document.activeElement.getAttribute('aria-label')),'Close navigation');
  await page.screenshot({path:'artifacts/admin-orders/mobile-menu.png'});
  await page.getByRole('link',{name:'Orders',exact:true}).click();await page.getByRole('heading',{name:'Orders',exact:true}).waitFor();
  await page.getByLabel('Type',{exact:true}).selectOption('ready');await page.getByRole('button',{name:'Apply',exact:true}).click();assert.equal(await page.locator('.flow-order').count(),20);
  await page.getByRole('button',{name:'Open navigation',exact:true}).click();await page.keyboard.press('Escape');assert.equal(await page.getByRole('button',{name:'Open navigation',exact:true}).getAttribute('aria-expanded'),'false');
  await page.screenshot({path:'artifacts/admin-orders/ready-mobile.png'});
  const result=JSON.parse(php(`require 'autoload.php';$conn->exec('USE '.getenv('VELTRA_ADMIN_DB'));echo json_encode(['requests'=>$conn->query('SELECT COUNT(*) FROM custom_design_requests')->fetchColumn(),'ready'=>$conn->query('SELECT COUNT(*) FROM ready_pair_orders')->fetchColumn(),'items'=>$conn->query('SELECT COUNT(*) FROM ready_pair_order_items')->fetchColumn(),'total'=>$conn->query('SELECT SUM(total_centavos) FROM ready_pair_orders')->fetchColumn()]);`));
  assert.deepEqual(result,{requests:29,ready:27,items:54,total:'44617500'});assert.deepEqual(errors,[]);
  const guest=await browser.newPage();await guest.goto(base+'?view=ready&request=1');assert.match(guest.url(),/login.php/);
  await guest.getByLabel('Email address').fill('customer@example.test');await guest.getByLabel('Password',{exact:true}).fill(password);await guest.getByRole('button',{name:'Sign in',exact:true}).click();await guest.waitForURL('**/views/customer/collection.php');
  assert.equal((await guest.request.get(base+'?view=ready&request=1')).status(),403);
 }finally{await browser?.close();await server?.close();php(`require 'autoload.php';$name=getenv('VELTRA_ADMIN_DB');if(!preg_match('/^veltra_admin_test_[a-f0-9]{10}$/D',$name))exit(1);$conn->exec('DROP DATABASE IF EXISTS '.$name);`);}
});
