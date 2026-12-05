const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('catalog pricing, draft handoff, archive recovery and dashboard task ownership stay consistent',{timeout:180000},async()=>{
 const f=await fixture();try{
  f.php("$conn->exec(\"UPDATE users SET role='staff' WHERE user_id=3\");");
  const admin=f.client(),staff=f.client(),customer=f.client();for(const[c,r]of [[admin,'admin'],[staff,'other'],[customer,'customer']])await f.login(c,r);
  const base='/views/admin/customization-requests.php?view=products',staffBase='/views/staff/workspace.php?view=products';
  const token=f.token(await(await staff(staffBase+'&product=new')).text());
  const form=new URLSearchParams({csrf_token:token,submission_key:'9'.repeat(32),name:'Catalog audit draft',category:'Low Top',price:'0',is_active:'0',initial_enabled:'1',base_group_key:'0','groups[0][color_id]':'new','groups[0][name]':'Audit blue','groups[0][swatch]':'#2255aa','groups[0][rows][0][size_value]':'38','groups[0][rows][0][quantity]':'5'});
  let r=await staff(staffBase+'&product=new',{method:'POST',body:form});assert.equal(r.status,303);const id=Number(new URL(r.headers.get('location'),'http://test').searchParams.get('product'));
  await staff(staffBase+'&product=new',{method:'POST',body:form});
  const notifications=JSON.parse(f.php(`echo json_encode($conn->query("SELECT user_id,order_kind,order_id FROM admin_notifications WHERE event_key='catalog-draft:${id}'")->fetchAll(PDO::FETCH_ASSOC));`));assert.equal(notifications.length,1);assert.equal(Number(notifications[0].user_id),1);assert.equal(notifications[0].order_kind,'product');
  let html=await(await admin('/controllers/notifications.php?audience=admin')).json();assert(html.data?.html?.includes('product='+id)||html.html?.includes('product='+id),JSON.stringify(html));
  html=await(await admin(base+'&catalog_state=needs_pricing&q=Catalog%20audit')).text();assert(html.includes('Catalog audit draft'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  const state=()=>JSON.parse(f.php(`echo json_encode((new Catalog($conn))->products(true,${id})[0]);`));
  const variant=()=>JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${id})[0]);`));
  const checks=JSON.parse(f.php(`$checks=0;$deny=function($fn)use(&$checks){try{$fn();}catch(DomainException){$checks++;return;}throw new RuntimeException('Expected validation rejection');};$c=new Catalog($conn);$p=$c->products(true,${id})[0];$input=['name'=>$p['name'],'category'=>$p['category'],'price'=>'0','is_active'=>'1','product_version'=>(string)$p['version']];
   $deny(fn()=>$c->save(${id},$input,null,1));
   $v=(new ProductVariants($conn))->listing(${id})[0];$conn->exec('UPDATE product_variants SET price_override=0 WHERE id='.(int)$v['id']);$input['price']='1200';$deny(fn()=>$c->save(${id},$input,null,1));
   $conn->exec('UPDATE product_variants SET price_override=NULL WHERE id='.(int)$v['id']);$c->save(${id},$input,null,1);
   $v=(new ProductVariants($conn))->listing(${id})[0];$deny(fn()=>(new ProductVariants($conn))->save(${id},(int)$v['id'],1,['color_id'=>(string)$v['color_id'],'size_value'=>'38','variant_version'=>(string)$v['version'],'price_override'=>'0'],null));
   // Simulate an older malformed published row: checkout must defend independently.
   $conn->exec('UPDATE product_variants SET price=0,price_override=0 WHERE id='.(int)$v['id']);
   foreach(['card','cod'] as $method)$deny(fn()=>(new ReadyPairOrders($conn))->createLines(2,[$v['id']=>1],[$v['id']=>'0'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>$method,'delivery_centavos'=>'12500','contact_name'=>'Audit customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address'],12500));
   $conn->exec('UPDATE product_variants SET price=1200,price_override=NULL WHERE id='.(int)$v['id']);echo json_encode(['checks'=>$checks]);`));assert.equal(checks.checks,5);
  html=await(await admin(base+'&catalog_state=needs_pricing&q=Catalog%20audit')).text();assert(!html.includes('ui-ref-link" href="'+base+'&amp;catalog_state=needs_pricing&amp;q=Catalog%20audit&amp;product='+id));
  const v=variant();const order=Number(f.php(`echo (new ReadyPairOrders($conn))->createLines(2,[${v.id}=>1],[${v.id}=>'120000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Audit customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address'],12500);`));
  let dashboard=JSON.parse(f.php(`$ops=new AdminOperations($conn);$w=$ops->work('ready',$ops->order('ready',${order}));echo json_encode(['attention'=>(new AdminDashboard($conn,1))->attention(),'counts'=>OrderFlow::page($conn,null,[],1)['counts']]);`));assert(dashboard.attention.some(a=>a.action==='Confirm and assign'));
  dashboard=JSON.parse(f.php(`$ops=new AdminOperations($conn);$w=$ops->work('ready',$ops->order('ready',${order}));(new DeliveryWorkflow($conn))->act('ready',${order},1,'confirm_assign',['assignee'=>'3','work_version'=>(string)$w['version']]);echo json_encode(['attention'=>(new AdminDashboard($conn,1))->attention(),'counts'=>OrderFlow::page($conn,null,[],1)['counts']]);`));assert.equal(dashboard.counts.admin_count,0);assert.equal(dashboard.counts.staff_count,1);assert.equal(dashboard.attention.length,0);
  const before=variant();f.php(`(new ProductVariants($conn))->delete(${id},${v.id},3,['variant_version'=>'${before.version}','original_stock'=>'${before.stock_quantity}']);`);
  const snapshot=f.php(`echo hash('sha256',$conn->query('SELECT product_snapshot FROM ready_pair_orders WHERE id=${order}')->fetchColumn());`);
  const movements=f.php(`echo $conn->query('SELECT COUNT(*) FROM inventory_movements WHERE variant_id=${v.id}')->fetchColumn();`);
  const archived=JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${id},true)[0]);`));
  // A default price may change while a size is archived. Recovery keeps its
  // inheritance setting, and checkout must use the same effective price as the catalog.
  f.php(`$c=new Catalog($conn);$p=$c->products(true,${id})[0];$c->save(${id},['name'=>$p['name'],'category'=>$p['category'],'price'=>'1300','is_active'=>'1','product_version'=>(string)$p['version']],null,1);`);
  const adminToken=f.token(await(await admin(base+'&product='+id+'&panel=variants')).text());
  r=await staff(staffBase+'&product='+id,{method:'POST',body:new URLSearchParams({csrf_token:token,action:'restore_variant',product_id:String(id),variant_id:String(v.id),variant_version:String(archived.version)})});assert.equal(r.status,303);assert.equal(f.php(`echo count((new ProductVariants($conn))->listing(${id}));`),'0');
  r=await admin(base+'&product='+id+'&panel=variants',{method:'POST',body:new URLSearchParams({csrf_token:adminToken,action:'restore_variant',product_id:String(id),variant_id:String(v.id),variant_version:String(archived.version)})});assert.equal(r.status,303);assert.equal(Number(variant().stock_quantity),Number(before.stock_quantity));
  assert.equal(f.php(`echo (new ReadyPairOrders($conn))->selection(${v.id})['unit_centavos'];`),'130000');assert.equal(Number(variant().price),1300);
  assert.equal(f.php(`echo $conn->query('SELECT COUNT(*) FROM inventory_movements WHERE variant_id=${v.id}')->fetchColumn();`),movements);
  f.php(`(new Catalog($conn))->delete(${id},3);`);let p=JSON.parse(f.php(`echo json_encode((new Catalog($conn))->products(true,${id},true)[0]);`));
  html=await(await admin(base+'&catalog_state=archived&q=Catalog%20audit')).text();assert(html.includes('Restore as draft'));assert(html.includes('Catalog audit draft'));
  r=await staff(staffBase+'&catalog_state=archived',{method:'POST',body:new URLSearchParams({csrf_token:token,action:'restore_product',product_id:String(id),product_version:String(p.version)})});assert.equal(r.status,303);assert.equal(f.php(`echo count((new Catalog($conn))->products(true,${id},true));`),'1');
  r=await admin(base+'&catalog_state=archived&q=Catalog%20audit',{method:'POST',body:new URLSearchParams({csrf_token:adminToken,action:'restore_product',product_id:String(id),product_version:String(p.version)})});assert.equal(r.status,303);assert(r.headers.get('location').includes('catalog_state=archived'));p=state();assert.equal(Number(p.is_active),0);assert.equal(Number(variant().stock_quantity),Number(before.stock_quantity));assert.equal(Number(p.base_price),1300);
  assert.equal(f.php(`echo (new AdminOperations($conn))->work('ready',(new AdminOperations($conn))->order('ready',${order}))['stock_state'];`),'reserved');
  assert.equal(f.php(`echo hash('sha256',$conn->query('SELECT product_snapshot FROM ready_pair_orders WHERE id=${order}')->fetchColumn());`),snapshot);
  assert.equal(f.php(`echo $conn->query('SELECT COUNT(*) FROM inventory_movements WHERE variant_id=${v.id}')->fetchColumn();`),movements);
  // Archived uploaded covers remain employee-only instead of producing broken previews.
  const image=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=','base64');
  f.php(`$q=$conn->prepare('REPLACE INTO product_covers(product_id,mime,content) VALUES(?,?,?)');$q->execute([${id},'image/png',base64_decode('${image.toString('base64')}')]);(new Catalog($conn))->delete(${id},3);`);
  assert.equal((await admin('/controllers/product_cover.php?id='+id)).status,200);assert.equal((await staff('/controllers/product_cover.php?id='+id)).status,200);assert.equal((await customer('/controllers/product_cover.php?id='+id)).status,404);
  f.php(`$c=new Catalog($conn);for($i=1;$i<=14;$i++)$c->save(0,['name'=>'Audit pagination '.$i,'category'=>'Low Top','price'=>'0','is_active'=>'0'],null,1);`);
  html=await(await admin(base+'&catalog_state=needs_pricing&q=Audit%20pagination&category=Low%20Top')).text();assert(html.includes('Next'));assert(html.includes('catalog_state=needs_pricing'));assert(html.includes('pp=2'));
  html=await(await admin(base+'&catalog_state=needs_pricing&q=Audit%20pagination&category=Low%20Top&pp=2')).text();assert(html.includes('Page 2 of 2'));assert(html.includes('Audit pagination 14'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  assert.equal((await customer(staffBase)).status,403);assert.equal((await staff(base)).status,403);
 }finally{await f.close();}
});
