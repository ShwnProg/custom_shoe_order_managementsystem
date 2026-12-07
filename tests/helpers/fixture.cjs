const {execFileSync}=require('node:child_process');
const {randomBytes}=require('node:crypto');
const {startPhpServer,phpExecutable}=require('../../tools/php-server.cjs');
async function fixture(options={}){
 const database='veltra_release_test_'+randomBytes(5).toString('hex'),password='Release-test-password-47';
 const env={...process.env,APP_ENV:'development',APP_KEY:randomBytes(32).toString('base64'),PAYMENTS_MODE:'test',PAYMENTS_LIVE_AUTHORIZED:'false',STRIPE_SECRET_KEY:'sk_test_fixture',STRIPE_PUBLISHABLE_KEY:'pk_test_fixture',FIXTURE_DB:database,FIXTURE_PASSWORD:password};
 const run=(code,extra={})=>execFileSync(phpExecutable(),['-r',code],{env:{...env,...extra},encoding:'utf8',windowsHide:true}).trim();
 run("require 'autoload.php';$conn->exec('CREATE DATABASE '.getenv('FIXTURE_DB').' CHARACTER SET utf8mb4');");
 let server;
 try{
  execFileSync(phpExecutable(),['tools/install.php','--apply'],{env:{...env,DB_NAME:database},encoding:'utf8',windowsHide:true});
  const php=code=>run("require 'autoload.php';require 'config/custom_requests.php';require 'config/ready_orders.php';$conn->exec('USE '.getenv('FIXTURE_DB'));"+code);
  php(`$q=$conn->prepare("INSERT INTO users(firstname,lastname,email,password,contact,birthdate,role) VALUES(?,'Test',?,?,'09123456789','2000-01-01',?)");foreach(['admin','customer','other'] as $r)$q->execute([$r,$r.'@example.test',password_hash(getenv('FIXTURE_PASSWORD'),PASSWORD_DEFAULT),$r==='admin'?'admin':'customer']);`);
  php(`$conn->exec("INSERT INTO customer_delivery_addresses(user_id,delivery_address) SELECT user_id,'Fixture delivery address' FROM users WHERE role='customer'");
    $q=$conn->prepare("INSERT INTO admin_settings(setting_key,value_json) VALUES ('shop',?) ON DUPLICATE KEY UPDATE value_json=JSON_SET(value_json,'$.shipping_address',?)");
    $q->execute([json_encode(['shipping_address'=>'Fixture VELTRA shop address']),'Fixture VELTRA shop address']);`);
  server=await startPhpServer(process.cwd(),{env:{...env,DB_NAME:database,READY_PAIR_DELIVERY_CENTAVOS:'12500'}});
  const client=()=>{const cookies=new Map();return async(route,options={})=>{const r=await fetch(server.url+route,{...options,redirect:'manual',headers:{...options.headers,Cookie:[...cookies].map(([k,v])=>k+'='+v).join('; ')}});for(const c of r.headers.getSetCookie()){const [k,...v]=c.split(';')[0].split('=');cookies.set(k,v.join('='));}return r;};};
  const token=html=>{const m=html.match(/name="csrf_token" value="([^"]+)"/);if(!m)throw Error('Missing CSRF input');return m[1];};
  const login=async(request,role='admin')=>{const r=await request('/views/auth/login.php');return request('/controllers/login_process.php',{method:'POST',body:new URLSearchParams({csrf_token:token(await r.text()),email:role+'@example.test',password})});};
  const close=async()=>{await server.close();if(!/^veltra_release_test_[a-f0-9]{10}$/.test(database))throw Error('Unsafe fixture name');run("require 'autoload.php';$conn->exec('DROP DATABASE '.getenv('FIXTURE_DB'));");};
  return {database,password,env,server,php,run,client,token,login,close};
 }catch(e){await server?.close();run("require 'autoload.php';$conn->exec('DROP DATABASE IF EXISTS '.getenv('FIXTURE_DB'));");throw e;}
}
module.exports={fixture};
