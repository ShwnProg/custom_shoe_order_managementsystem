const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('simple admin sign-in, retired authenticator routes, throttling and protected sessions',{timeout:120000},async()=>{
 const f=await fixture();try{
  const admin=f.client();let r=await f.login(admin);assert.equal(r.status,200);
  assert((await r.json()).redirect.includes('view=dashboard'));
  r=await admin('/views/admin/customization-requests.php?view=dashboard');assert.equal(r.status,200);
  let html=await r.text();assert(!html.includes('Account security'));assert(!html.includes('Set up authenticator'));
  for(const route of ['/views/admin/customization-requests.php?view=security','/views/auth/admin-mfa.php']){
   r=await admin(route);assert.equal(r.status,303);assert(r.headers.get('location').endsWith('?view=settings'));
  }
  // An existing enrollment and retired flags must not block a valid sign-in.
  f.php(`$conn->exec("INSERT INTO admin_mfa(user_id,encrypted_secret,recovery_hashes,last_step) VALUES(1,'retired','[]',0)");`);
  const second=f.client();r=await f.login(second);assert.equal(r.status,200);assert((await r.json()).redirect.includes('view=dashboard'));
  assert.equal((await second('/views/admin/customization-requests.php?view=settings')).status,200);
  assert.equal(f.php("putenv('APP_ENV=production');putenv('ADMIN_MFA_REQUIRED=true');auth_session_start();$u=$conn->query('SELECT * FROM users WHERE user_id=1')->fetch(PDO::FETCH_ASSOC);echo AuthSecurity::login($conn,$u,'/dashboard');"),'/dashboard');
  const guest=f.client();r=await guest('/views/auth/admin-mfa.php');assert.equal(r.status,303);assert(r.headers.get('location').endsWith('/views/auth/login.php'));
  assert.equal((await guest('/views/admin/customization-requests.php?view=dashboard')).status,302);
  const attacker=f.client();r=await attacker('/views/auth/login.php');const csrf=f.token(await r.text());
  for(let i=0;i<5;i++){r=await attacker('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:csrf,email:'missing@example.test',password:'wrong'})});assert.equal(r.status,200);}
  r=await attacker('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:csrf,email:'missing@example.test',password:'wrong'})});assert.equal(r.status,429);assert.equal(r.headers.get('retry-after'),'900');
  for(const path of ['/.env','/config/db.php','/database/accounts.sql','/tools/migrate.php','/tests/release-security.test.cjs','/autoload.php']){r=await admin(path);assert.equal(r.status,404,path);}
  assert.equal(f.php("auth_session_start();$_SESSION=['loggedin'=>true,'user_id'=>1,'session_version'=>1,'auth_started'=>time()-2000,'auth_last_seen'=>time()-1900];echo authenticated_user($conn)===null?'expired':'active';"),'expired');
  assert.equal(f.run("$argv=['migrate','--apply'];require 'tools/migrate.php';",{DB_NAME:f.database}),'','Repeated migrations must be a no-op');
  assert.equal(f.php("echo $conn->query(\"SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('shoe_templates','template_components','customization_options','template_component_options','template_sizes','saved_designs','saved_design_selections','order_customizations','customization_surface_assets')\")->fetchColumn();"), '0');
  assert.equal(f.php("echo $conn->query(\"SELECT COUNT(*) FROM information_schema.views WHERE table_schema=DATABASE() AND table_name='order_directory'\")->fetchColumn();"), '1');
  const environmentChecks=JSON.parse(f.php("$results=[];putenv('PAYMENTS_MODE=live');putenv('STRIPE_SECRET_KEY=sk_live_fixture');putenv('PAYMENTS_LIVE_AUTHORIZED=false');$results[]=!PaymentEnvironment::configured();putenv('PAYMENTS_LIVE_AUTHORIZED=true');$results[]=!PaymentEnvironment::configured();putenv('APP_ENV=production');$results[]=PaymentEnvironment::configured();try{PaymentEnvironment::check(['environment'=>'test']);$results[]=false;}catch(DomainException){$results[]=true;}putenv('PAYMENTS_MODE=test');$results[]=!PaymentEnvironment::configured();echo json_encode($results);"));
  assert.deepEqual(environmentChecks,[true,true,true,true,true]);
  console.log('Fresh installation and administrator security checks passed.');
 }finally{await f.close();}
});
