const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('fresh install, throttling, MFA enrollment, replay protection, recovery and protected routes',{timeout:120000},async()=>{
 const f=await fixture({mfa:true});try{
  // RFC 6238 SHA-1 test vectors, eight-digit format.
  assert.equal(f.php("echo AdminMfa::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',59,8);"),'94287082');
  assert.equal(f.php("echo AdminMfa::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ',1111111109,8);"),'07081804');
  const admin=f.client();let r=await f.login(admin);assert.equal(r.status,200);assert((await r.json()).redirect.endsWith('admin-mfa.php'));
  r=await admin('/views/admin/customization-requests.php?view=dashboard');assert.equal(r.status,302,'password alone must not grant admin access');
  r=await admin('/views/auth/admin-mfa.php');let html=await r.text();const secret=html.match(/id="mfa-key" readonly value="([^"]+)"/)[1];const code=f.php(`echo AdminMfa::code('${secret}',time());`);
  r=await admin('/views/auth/admin-mfa.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),code})});assert.equal(r.status,303);
  r=await admin('/views/admin/customization-requests.php?view=security');html=await r.text();assert.equal(r.status,200);assert(html.includes('Authenticator enabled'));const recovery=html.match(/id="mfa-recovery-codes"[^>]*>([^<]+)</)[1].trim().split('\n');assert.equal(recovery.length,8);
  assert.equal(f.php(`$q=$conn->query("SELECT encrypted_secret FROM admin_mfa LIMIT 1");echo str_contains($q->fetchColumn(),'${secret}')?'plaintext':'encrypted';`),'encrypted');
  const second=f.client();r=await f.login(second);assert((await r.json()).redirect.endsWith('admin-mfa.php'));
  r=await second('/views/auth/admin-mfa.php');html=await r.text();
  r=await second('/views/auth/admin-mfa.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),code})});assert.equal(r.status,200);assert((await r.text()).includes('invalid or was already used'));
  r=await second('/views/auth/admin-mfa.php',{method:'POST',body:new URLSearchParams({csrf_token:f.token(html),code:recovery[0]})});assert.equal(r.status,303);
  assert.equal(f.php(`echo (new AdminMfa($conn))->verify(1,'${recovery[0]}')?'reused':'rejected';`),'rejected');
  r=await second('/views/admin/customization-requests.php?view=dashboard');assert.equal(r.status,200);
  const attacker=f.client();r=await attacker('/views/auth/login.php');const csrf=f.token(await r.text());
  for(let i=0;i<5;i++){r=await attacker('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:csrf,email:'missing@example.test',password:'wrong'})});assert.equal(r.status,200);}
  r=await attacker('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:csrf,email:'missing@example.test',password:'wrong'})});assert.equal(r.status,429);assert.equal(r.headers.get('retry-after'),'900');
  for(const path of ['/.env','/config/db.php','/database/accounts.sql','/tools/migrate.php','/tests/release-security.test.cjs','/autoload.php']){r=await admin(path);assert.equal(r.status,404,path);}
  assert.equal(f.php("auth_session_start();$_SESSION=['loggedin'=>true,'user_id'=>1,'session_version'=>1,'auth_started'=>time()-2000,'auth_last_seen'=>time()-1900,'mfa_verified'=>true];echo authenticated_user($conn)===null?'expired':'active';"),'expired');
  assert.equal(f.run("$argv=['migrate','--apply'];require 'tools/migrate.php';",{DB_NAME:f.database}),'','Repeated migrations must be a no-op');
  const environmentChecks=JSON.parse(f.php("$results=[];putenv('PAYMENTS_MODE=live');putenv('STRIPE_SECRET_KEY=sk_live_fixture');putenv('PAYMENTS_LIVE_AUTHORIZED=false');$results[]=!PaymentEnvironment::configured();putenv('PAYMENTS_LIVE_AUTHORIZED=true');$results[]=!PaymentEnvironment::configured();putenv('APP_ENV=production');$results[]=PaymentEnvironment::configured();try{PaymentEnvironment::check(['environment'=>'test']);$results[]=false;}catch(DomainException){$results[]=true;}putenv('PAYMENTS_MODE=test');$results[]=!PaymentEnvironment::configured();echo json_encode($results);"));
  assert.deepEqual(environmentChecks,[true,true,true,true,true]);
  console.log('Fresh installation and administrator security checks passed.');
 }finally{await f.close();}
});
