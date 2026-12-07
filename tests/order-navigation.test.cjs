const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('sidebar destinations are grouped, active and accessible without duplicate section tabs',{timeout:180000},async()=>{
 const f=await fixture();try{
  const admin=f.client();await f.login(admin);
  const destinations=['dashboard','orders','requests','studio','ready','returns','payments','products','templates','inventory','template_inventory','reports','settings','accounts','audit'];
  const groups={orders:['orders','requests','studio','ready','returns'],products:['products','templates'],inventory:['inventory','template_inventory'],settings:['settings','accounts','audit']};
  for(const view of destinations){
   const response=await admin('/views/admin/customization-requests.php?view='+view),html=await response.text();assert.equal(response.status,200,view);assert(!/Fatal error|Warning:|SQLSTATE/.test(html),view);
   const nav=html.match(/<nav class="admin-navigation"[\s\S]*?<\/nav>/)?.[0];assert(nav,view);assert.equal((nav.match(/aria-current="page"/g)||[]).length,1,view);
   assert(nav.includes('view='+view+'" aria-current="page"'),view+' has correct active leaf');
   for(const [group,members] of Object.entries(groups)){if(members.includes(view))assert(new RegExp('data-nav-group="'+group+'" data-nav-active="true"').test(nav),view+' expands '+group);}
   const leaves=[...nav.matchAll(/href="[^"]*view=([^"&]+)/g)].map(m=>m[1]);assert.deepEqual(leaves,destinations,view+' has ordered sidebar destinations');
   assert(!html.includes('class="admin-orders-menu"'));assert(!html.includes('class="admin-order-types"'));assert(!html.includes('aria-label="Settings sections"'));
  }
  const product=await(await admin('/views/admin/customization-requests.php?view=products&product=1')).text();assert(product.includes('Product editor sections'));
  const inventory=await(await admin('/views/admin/customization-requests.php?view=inventory')).text();assert(inventory.includes('Inventory views'));
  const order=f.php(`echo (new CustomDesignRequests($conn))->submit(2,bin2hex(random_bytes(16)),['source'=>'own','shoe'=>['request_details'=>['contact_name'=>'Customer','contact_phone'=>'09123456789','fulfillment'=>'pickup','delivery_address'=>'']],'notes'=>'Navigation test','images'=>[]]);`);
  for(const [from,active] of [['&from=orders','orders'],['','requests']]){const html=await(await admin('/views/admin/customization-requests.php?view=requests&request='+order+from)).text();const nav=html.match(/<nav class="admin-navigation"[\s\S]*?<\/nav>/)[0];assert(nav.includes('view='+active+'" aria-current="page"'));}
 }finally{await f.close();}
});
