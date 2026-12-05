const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('Staff manages products and stock while pricing, publishing and finance stay Admin-only',{timeout:180000},async()=>{
 const f=await fixture();try{
  f.php('$conn->exec("UPDATE users SET role=\'staff\' WHERE user_id=3");');
  const staff=f.client(),admin=f.client(),customer=f.client();for(const [c,r]of [[staff,'other'],[admin,'admin'],[customer,'customer']])await f.login(c,r);
  const base='/views/staff/workspace.php?view=products';
  let html=await(await staff(base+'&product=new')).text();assert(html.includes('Admin sets the price'));assert(!html.includes('data-open-category-modal'));assert(!/Fatal error|Warning:|SQLSTATE/.test(html));
  const csrf=f.token(html),key='d'.repeat(32);
  const make=(fields={})=>new URLSearchParams({csrf_token:csrf,submission_key:key,name:'Staff test shoe',category:'Low Top',description:'Staff-created catalog entry',price:'0',is_active:'0',initial_enabled:'1',base_group_key:'0','groups[0][color_id]':'new','groups[0][name]':'Staff blue','groups[0][swatch]':'#2255aa','groups[0][rows][0][size_value]':'38','groups[0][rows][0][quantity]':'10',...fields});
  let r=await staff(base+'&product=new',{method:'POST',body:make()});assert.equal(r.status,303);assert(r.headers.get('location').startsWith(base));const id=Number(new URL(r.headers.get('location'),'http://test').searchParams.get('product'));
  let product=JSON.parse(f.php(`echo json_encode((new Catalog($conn))->products(true,${id})[0]);`));assert.equal(Number(product.base_price),0);assert.equal(Number(product.is_active),0);
  r=await staff(base+'&product=new',{method:'POST',body:make()});assert.equal(r.headers.get('location'),base+'&product='+id,'retry reuses product');
  let variants=JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${id}));`));assert.equal(variants.length,1);assert.equal(Number(variants[0].stock_quantity),10);const variant=variants[0].id;
  html=await(await staff(base+'&product='+id)).text();assert(html.includes('Pricing and publication are managed by Admin'));assert(html.includes('/views/staff/workspace.php?view=products'));assert(!/Warning:|Fatal error/.test(html));
  // Staff cannot forge price or publication changes, including during creation.
  r=await staff(base+'&product=new',{method:'POST',body:make({submission_key:'e'.repeat(32),price:'999',is_active:'1'})});assert.equal(r.status,422);
  const edit=(fields={})=>new URLSearchParams({csrf_token:csrf,name:'Staff edited shoe',category:'Low Top',description:'Updated details',price:String(product.base_price),is_active:String(product.is_active),product_version:String(product.version),...fields});
  r=await staff(base+'&product='+id,{method:'POST',body:edit({price:'1'})});assert.equal(r.status,422);
  r=await staff(base+'&product='+id,{method:'POST',body:edit({is_active:'1'})});assert.equal(r.status,422);
  r=await staff(base+'&product='+id,{method:'POST',body:edit()});assert.equal(r.status,303);
  // Admin reviews the draft, sets the final price and publishes it.
  f.php(`$p=(new Catalog($conn))->products(true,${id})[0];(new Catalog($conn))->save(${id},['name'=>$p['name'],'category'=>$p['category'],'description'=>$p['description'],'price'=>'1200','is_active'=>'1','product_version'=>(string)$p['version']],null,1);`);
  product=JSON.parse(f.php(`echo json_encode((new Catalog($conn))->products(true,${id})[0]);`));assert.equal(Number(product.base_price),1200);
  // Photo upload uses the shared color, not a separate image for every size.
  const color=JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->colors(${id})[0]);`));
  const photo=new FormData();for(const[k,v]of Object.entries({csrf_token:csrf,action:'save_color',color_id:String(color.id),color_version:f.php(`echo ProductVariants::colorVersion((new ProductVariants($conn))->colors(${id})[0]);`),color_name:'Ocean blue',color_swatch:'#2255aa'}))photo.set(k,v);
  const bytes=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1+0AAAAASUVORK5CYII=','base64');photo.set('color_photo',new Blob([bytes],{type:'image/png'}),'blue.png');
  r=await staff(base+'&product='+id+'&panel=variants',{method:'POST',body:photo});assert.equal(r.status,303);assert.deepEqual(Buffer.from(await(await staff('/controllers/color_photo.php?id='+color.id)).arrayBuffer()),bytes);
  // Stock In/Out are recorded once and never permit a negative available balance.
  const stock=()=>Number(f.php(`echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=${variant}')->fetchColumn();`));
  const move=(direction,quantity,key)=>new URLSearchParams({csrf_token:csrf,action:'stock_move',variant_id:String(variant),direction,quantity:String(quantity),expected_stock:String(stock()),submission_key:key,reason:'Test supplier delivery or adjustment'});
  const inbound=move('in',5,'a'.repeat(32));r=await staff('/controllers/delivery_workflow.php',{method:'POST',body:inbound});assert.equal(r.status,303);assert.equal(r.headers.get('location'),'/views/staff/workspace.php?view=inventory');assert.equal(stock(),15);
  await staff('/controllers/delivery_workflow.php',{method:'POST',body:inbound});assert.equal(stock(),15);
  await staff('/controllers/delivery_workflow.php',{method:'POST',body:move('out',2,'b'.repeat(32))});assert.equal(stock(),13);
  await staff('/controllers/delivery_workflow.php',{method:'POST',body:move('out',99,'c'.repeat(32))});assert.equal(stock(),13);
  r=await staff('/views/staff/workspace.php?view=inventory',{method:'POST',body:move('in',1,'f'.repeat(32))});assert.equal(r.status,303);assert(r.headers.get('location').startsWith('/views/staff/workspace.php?view=inventory'));assert.equal(stock(),14);
  await staff('/views/staff/workspace.php?view=inventory',{method:'POST',body:move('out',1,'0'.repeat(32))});assert.equal(stock(),13);
  const checks=JSON.parse(f.php(`$p=new ProductVariants($conn);$v=$p->listing(${id})[0];$checks=0;$deny=function($fn)use(&$checks){try{$fn();}catch(DomainException){$checks++;return;}throw new RuntimeException('Unauthorized change');};
   $deny(fn()=>$p->save(${id},${variant},3,['color_id'=>(string)$v['color_id'],'size_value'=>'38','variant_version'=>(string)$v['version'],'price_override'=>'1'],null));
   $p->save(${id},${variant},3,['color_id'=>(string)$v['color_id'],'size_value'=>'39','variant_version'=>(string)$v['version']],null);
   if((float)$p->listing(${id})[0]['price']!==1200.0)throw new RuntimeException('Price changed during size edit');
   $deny(fn()=>(new Catalog($conn))->saveCategory(0,['category_name'=>'Forbidden category'],3));
   $deny(fn()=>(new StaffAccounts($conn))->create(3,[]));
   $deny(fn()=>(new Inventory($conn))->move(2,[]));
   $p->saveGroup(${id},3,['name'=>'Extra white','swatch'=>'#ffffff','rows'=>[['size_value'=>'40','quantity'=>'2']]],null);
   $last=$p->listing(${id});$extra=array_values(array_filter($last,fn($v)=>(int)$v['id']!==${variant}))[0];
   $p->save(${id},(int)$extra['id'],1,['color_id'=>(string)$extra['color_id'],'size_value'=>'40','variant_version'=>(string)$extra['version'],'price_override'=>'1400'],null);
   $extra=array_values(array_filter($p->listing(${id}),fn($v)=>(int)$v['id']!==${variant}))[0];
   $deny(fn()=>$p->save(${id},(int)$extra['id'],3,['color_id'=>(string)$extra['color_id'],'size_value'=>'40','variant_version'=>(string)$extra['version'],'price_override'=>''],null));
   $p->save(${id},(int)$extra['id'],3,['color_id'=>(string)$extra['color_id'],'size_value'=>'41','variant_version'=>(string)$extra['version']],null);
   $extra=array_values(array_filter($p->listing(${id}),fn($v)=>(int)$v['id']!==${variant}))[0];if((float)$extra['price']!==1400.0)throw new RuntimeException('Staff size edit lost Admin override');
   $p->delete(${id},(int)$extra['id'],3,['variant_version'=>(string)$extra['version'],'original_stock'=>(string)$extra['stock_quantity']]);
   echo json_encode(['checks'=>$checks,'variants'=>count($p->listing(${id}))]);`));assert.equal(checks.checks,5);assert.equal(checks.variants,1);
  // Reserve a pair, then archive the product: order snapshot and reserved stock remain intact.
  const order=Number(f.php(`echo (new ReadyPairOrders($conn))->createLines(2,[${variant}=>1],[${variant}=>'120000'],['checkout_key'=>bin2hex(random_bytes(16)),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'12500','contact_name'=>'Test customer','contact_phone'=>'09123456789','delivery_address'=>'Disposable test address'],12500);`));assert.equal(stock(),12);
  r=await staff(base,{method:'POST',body:new URLSearchParams({csrf_token:csrf,action:'delete_product',product_id:String(id)})});assert.equal(r.status,303);assert.equal(stock(),12);
  assert.equal(f.php(`echo (new AdminOperations($conn))->work('ready',(new AdminOperations($conn))->order('ready',${order}))['stock_state'];`),'reserved');assert.equal((await customer('/views/customer/orders.php?ready='+order)).status,200);
  assert.equal((await staff('/views/admin/customization-requests.php?view=products')).status,403);assert.equal((await customer(base)).status,403);
  const denied=await staff('/controllers/admin_operations.php',{method:'POST',headers:{Accept:'application/json'},body:new URLSearchParams({csrf_token:csrf,action:'payment_verify',order_kind:'ready',order_id:String(order)})});assert.equal(denied.status,403);
 }finally{await f.close();}
});
