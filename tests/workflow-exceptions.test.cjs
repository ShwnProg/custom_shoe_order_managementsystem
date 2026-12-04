const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('inspection and delivery exceptions preserve state, role handoffs, stock and payment notifications',{timeout:180000},async()=>{
 const f=await fixture();try{
  const result=JSON.parse(f.php("require 'tests/workflow-exceptions.php';"));assert(result.checks>=25);
  const staff=f.client(),helper=f.client(),admin=f.client(),customer=f.client();await f.login(staff,'other');await f.login(helper,'helper');await f.login(admin);await f.login(customer,'customer');
  for(const [client,path] of [[staff,'/views/staff/workspace.php?kind=ready&order='+result.pending],[helper,'/views/staff/workspace.php?kind=request&order='+result.inspection],[admin,'/views/admin/customization-requests.php?view=ready&request='+result.pending],[customer,'/views/customer/orders.php?ready='+result.pending]]){const response=await client(path);const html=await response.text();assert.equal(response.status,200,path);assert(!/Fatal error|Warning:|SQLSTATE/.test(html),path);if(client===customer){assert(!html.includes('PRIVATE_DELIVERY_SENTINEL'));assert(html.includes('Awaiting Admin review'));}else if(path.includes('ready&'))assert(html.includes('PRIVATE_DELIVERY_SENTINEL'));}
  const adminQueue=await (await admin('/views/admin/customization-requests.php?view=orders&stage=staff')).text();assert(adminQueue.includes('Staff working'));assert(adminQueue.includes('aria-current="page"'));assert(adminQueue.includes('VR-'+String(result.inspection).padStart(5,'0')));assert(!adminQueue.includes('VP-'+String(result.pending).padStart(5,'0')));
  const staffWaiting=await (await staff('/views/staff/workspace.php?view=tasks&stage=awaiting_admin')).text();assert(staffWaiting.includes('VP-'+String(result.pending).padStart(5,'0')));
  assert.equal((await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({action:'exception_retry',order_kind:'ready',order_id:result.pending})})).status,403);
  const page=await (await staff('/views/staff/workspace.php?kind=ready&order='+result.pending)).text();const token=f.token(page),version=page.match(/name="work_version" value="(\d+)"/)[1];
  const denied=await staff('/controllers/delivery_workflow.php',{method:'POST',body:new URLSearchParams({csrf_token:token,work_version:version,order_kind:'ready',order_id:result.pending,action:'exception_retry',reason:'Keep this failed decision'})});assert.equal(denied.status,303);
  const retryPage=await (await staff('/views/staff/workspace.php?kind=ready&order='+result.pending)).text();assert(retryPage.includes('Only Admin can resolve'));assert(retryPage.includes('workflow-form-error'));
  for(const [source,checked]of [['own','own'],['catalog','catalog']]){const html=await (await customer('/index.php?page=design-request&source='+source)).text();assert(html.includes('value="'+checked+'" checked'));}
  const home=await (await customer('/views/customer/collection.php')).text();for(const label of ['Design in 3D','Customize a VELTRA pair'])assert(home.includes(label));
 }finally{await f.close();}
});
