const test=require('node:test'),assert=require('node:assert/strict'),fs=require('fs');
const {fixture}=require('./helpers/fixture.cjs');
test('initial color batches and Inventory are atomic, idempotent, private and integrated with order stock',{timeout:180000},async()=>{
 const f=await fixture();try{
  const admin=f.client(),customer=f.client();await f.login(admin);await f.login(customer,'customer');
  const base='/views/admin/customization-requests.php?view=products',inventory='/views/admin/customization-requests.php?view=inventory';
  const page=await (await admin(base+'&product=new')).text(),csrf=f.token(page),key=page.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  assert(page.includes('groups[0][rows][0][quantity]'));assert(page.includes('group_photos[0]'));
  const image=fs.readFileSync('assets/models/veltra-street-pair-preview.png');
  const make=(key,invalid=false)=>{const body=new FormData();for(const [k,v] of Object.entries({csrf_token:csrf,submission_key:key,name:'Inventory batch test',category:'Low Top',price:'1500',is_active:'1',initial_enabled:'1','groups[0][color_id]':'new','groups[0][name]':'Brown','groups[0][swatch]':'#886644','groups[0][rows][0][size_id]':'38','groups[0][rows][0][quantity]':'5','groups[0][rows][1][size_id]':'39','groups[0][rows][1][quantity]':'2','groups[1][color_id]':'new','groups[1][name]':'Ivory','groups[1][swatch]':'#eeeecc','groups[1][rows][0][size_id]':'40','groups[1][rows][0][quantity]':invalid?'-1':'3'}))body.set(k,v);body.set('group_photos[0]',new Blob([image],{type:'image/png'}),'brown.png');body.set('group_photos[1]',new Blob([image],{type:'image/png'}),'ivory.png');return body;};
  let response=await admin(base+'&product=new',{method:'POST',body:make(key)});assert.equal(response.status,303);const location=response.headers.get('location'),product=Number(new URL(location,f.server.url).searchParams.get('product'));assert(product>0);
  const listing=()=>JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${product}));`));
  let variants=listing();assert.equal(variants.length,3);assert.equal(variants.reduce((sum,v)=>sum+v.stock_quantity,0),10);assert(variants.every(v=>v.has_photo));
  const brown=variants.find(v=>v.eu_size===38);const id=brown.id;
  response=await customer('/controllers/color_photo.php?id='+brown.color_id);assert.deepEqual(Buffer.from(await response.arrayBuffer()),image);
  response=await admin(base+'&product=new',{method:'POST',body:make(key)});assert.equal(response.headers.get('location'),location);assert.equal(listing().length,3);
  assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM inventory_movements WHERE variant_id IN (SELECT id FROM product_variants WHERE product_id=${product}) AND source='initial'")->fetchColumn();`),'3');
  const count=()=>f.php('echo $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();');const before=count();
  response=await admin(base+'&product=new',{method:'POST',body:make('b'.repeat(32),true)});assert.equal(response.status,422);assert((await response.text()).includes('hidden data-admin-message="error"'));assert.equal(count(),before,'Invalid later color rolls back the whole product');
  response=await customer(base+'&product=new',{method:'POST',body:make('c'.repeat(32))});assert.equal(response.status,403);
  response=await customer(inventory);assert.equal(response.status,403);
  const grouped=await (await admin(inventory+'&q=Classic+Low-Top+Sneaker')).text();
  assert.equal((grouped.match(/data-inventory-product=/g)||[]).length,1,'One shoe card contains all its variants');
  assert.equal((grouped.match(/data-stock-open /g)||[]).length,30,'Product pagination never splits a shoe across pages');
  assert.equal((grouped.match(/data-stock-color-panel=/g)||[]).length,3,'Colors have separate image and size panels');
  const historyPage=await (await admin(inventory+'&tab=history')).text();assert(/tab=history[^>]*" aria-current="page"/.test(historyPage));
  let html=await (await admin(inventory)).text();assert(html.includes('Movement history'));assert(html.includes('Stock In'));
  const focused=await(await admin(inventory+'&focus_product='+product+'&focus_color='+brown.color_id)).text();
  assert((focused.match(/data-inventory-product=/g)||[]).length>1,'Manage stock retains other products in the list');
  assert(focused.includes('data-stock-target-color="'+brown.color_id+'"'));assert(focused.includes('is-stock-target'));
  assert(!focused.includes('matching your filters'),'A focus target is not a search filter');
  const lastProduct=Number(f.php(`echo $conn->query("SELECT id FROM products WHERE name='Slip-On Sneaker 02'")->fetchColumn();`));
  const lastPage=await(await admin(inventory+'&focus_product='+lastProduct)).text();assert(lastPage.includes('Page 2 of 2'));assert(lastPage.includes('data-inventory-product="'+lastProduct+'"'));
  const stock=()=>Number(f.php(`echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=${id}')->fetchColumn();`));
  const move=(values)=>admin(inventory+'&focus_product='+product+'&focus_color='+brown.color_id,{method:'POST',body:new URLSearchParams({csrf_token:csrf,variant_id:String(id),expected_stock:String(stock()),quantity:'3',direction:'in',reason:'New delivery',submission_key:'d'.repeat(32),...values})});
  const first={expected_stock:'5'};response=await move(first);assert.equal(response.status,303);assert.equal(stock(),8);assert.equal(new URL(response.headers.get('location'),f.server.url).searchParams.get('focus_color'),String(brown.color_id));
  response=await move(first);assert.equal(response.status,303);assert.equal(stock(),8,'Duplicate stock submission does not add twice');
  response=await move({direction:'out',quantity:'2',reason:'Damaged pairs',submission_key:'e'.repeat(32)});assert.equal(response.status,303);assert.equal(stock(),6);
  response=await move({expected_stock:'8',submission_key:'f'.repeat(32)});assert.equal(response.status,200);assert((await response.text()).includes('Stock changed while you were editing'));assert.equal(stock(),6);
  response=await move({direction:'out',quantity:'99999',submission_key:'a'.repeat(32)});assert((await response.text()).includes('cannot exceed'));assert.equal(stock(),6);
  response=await move({csrf_token:'bad'});assert.equal(response.status,403);assert.equal(stock(),6);
  response=await customer(inventory,{method:'POST',body:new URLSearchParams({csrf_token:csrf})});assert.equal(response.status,403);
  // Editing product or variant details cannot overwrite inventory quantities.
  const denied=f.php(`$v=(new ProductVariants($conn))->listing(${product})[0];try{(new ProductVariants($conn))->save(${product},$v['id'],1,['variant_price'=>'1500','size_id'=>$v['size_id'],'color_id'=>$v['color_id'],'variant_stock'=>'999','variant_version'=>(string)$v['version']],null);echo 'allowed';}catch(DomainException $e){echo $e->getMessage();}`);assert(denied.includes('Use Inventory'));assert.equal(stock(),6);
  // COD reserves once; cancellation restores once, with linked history.
  const order=Number(f.php(`echo (new ReadyPairOrders($conn))->createLines(2,[${id}=>2],[${id}=>'150000'],['checkout_key'=>str_repeat('a',32),'fulfillment'=>'delivery','payment_method'=>'cod','delivery_centavos'=>'0','contact_name'=>'Customer','contact_phone'=>'09123456789','delivery_address'=>'Test address'],0);`));assert.equal(stock(),4);
  f.php(`(new ReadyPairOrders($conn))->cancel(2,${order},'Test cancellation');(new ReadyPairOrders($conn))->cancel(2,${order},'Test cancellation');`);assert.equal(stock(),6);
  assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM inventory_movements WHERE variant_id=${id} AND source='order' AND order_kind='ready' AND order_id=${order}")->fetchColumn();`),'2');
  const prepaid=Number(f.php(`$r=new ReadyPairOrders($conn);$oid=$r->createLines(2,[${id}=>1],[${id}=>'150000'],['checkout_key'=>str_repeat('9',32),'fulfillment'=>'delivery','payment_method'=>'card','delivery_centavos'=>'0','contact_name'=>'Customer','contact_phone'=>'09123456789','delivery_address'=>'Fixture address'],0);$conn->exec("UPDATE ready_pair_orders SET workflow_version=0 WHERE id=$oid");$ops=new AdminOperations($conn);$w=$ops->work('ready',$ops->order('ready',$oid));$ops->act('ready',$oid,1,true,'payment_entry',['work_version'=>(string)$w['version'],'amount'=>'1500','method'=>'cash','payment_date'=>date('Y-m-d'),'submission_key'=>str_repeat('8',32)]);$w=$ops->work('ready',$ops->order('ready',$oid));$pid=$conn->query('SELECT MAX(id) FROM admin_payments')->fetchColumn();$ops->act('ready',$oid,1,true,'payment_verify',['work_version'=>(string)$w['version'],'payment_id'=>(string)$pid,'reason'=>'Matched collection']);$w=$ops->work('ready',$ops->order('ready',$oid));$ops->act('ready',$oid,1,true,'ready_stage',['work_version'=>(string)$w['version'],'stage'=>'confirmed']);echo $oid;`));assert.equal(stock(),5);
  assert.equal(f.php(`echo $conn->query("SELECT COUNT(*) FROM inventory_movements WHERE source='order' AND order_kind='ready' AND order_id=${prepaid}")->fetchColumn();`),'1','Prepaid confirmation reserves and records stock once');
  // A group with a later duplicate size cannot leave its earlier size behind.
  const batchBefore=listing().length;
  response=await admin(base+'&product='+product+'&variant=new',{method:'POST',body:new URLSearchParams({csrf_token:csrf,action:'save_variant_group',submission_key:'2'.repeat(32),'groups[0][color_id]':String(brown.color_id),'groups[0][sizes][36]':'3','groups[0][sizes][38]':'4'})});assert.equal(response.status,200);assert((await response.text()).includes('already exists'));assert.equal(listing().length,batchBefore);
  response=await admin(base+'&product='+product+'&variant=new',{method:'POST',body:new URLSearchParams({csrf_token:csrf,action:'save_variant_group',submission_key:'3'.repeat(32),'groups[0][color_id]':String(brown.color_id),'groups[0][sizes][36]':'3','groups[0][sizes][37]':'4'})});assert.equal(response.status,303);assert.equal(listing().length,5);
  html=await (await admin(inventory+'&q=Inventory+batch+test')).text();assert(!/Fatal error|Warning:|SQLSTATE/.test(html));assert(html.includes('Stock In'));assert(html.includes('Damaged pairs'));
 }finally{await f.close();}
});
