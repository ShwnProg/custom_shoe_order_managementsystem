const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('typed sizes are reusable, transactional and limited to selected variants; deletion preserves history',{timeout:180000},async()=>{
 const f=await fixture();try{
  const admin=f.client();await f.login(admin);const base='/views/admin/customization-requests.php?view=products';
  const page=await(await admin(base+'&product=new')).text(),csrf=f.token(page),key=page.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  const values={csrf_token:csrf,submission_key:key,name:'Dynamic size test',category:'Low Top',price:'1200',initial_enabled:'1',is_active:'1','groups[0][color_id]':'new','groups[0][name]':'Cream','groups[0][swatch]':'#eeeecc','groups[0][rows][0][size_value]':'46','groups[0][rows][0][quantity]':'4','groups[0][rows][1][size_value]':'35','groups[0][rows][1][quantity]':'2'};
  let r=await admin(base+'&product=new',{method:'POST',body:new URLSearchParams(values)});assert.equal(r.status,303);const product=Number(new URL(r.headers.get('location'),f.server.url).searchParams.get('product'));
  const rows=()=>JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${product}));`));let variants=rows();assert.deepEqual(variants.map(v=>v.eu_size),[35,46]);const variant=variants.find(v=>v.eu_size===46);
  const sizeCount=()=>f.php('echo $conn->query("SELECT COUNT(*) FROM sizes")->fetchColumn();');const before=sizeCount();
  // Invalid later rows roll back both the product and a newly introduced size.
  r=await admin(base+'&product=new',{method:'POST',body:new URLSearchParams({...values,submission_key:'b'.repeat(32),'groups[0][rows][0][size_value]':'47','groups[0][rows][1][size_value]':'47'})});assert.equal(r.status,422);assert.equal(sizeCount(),before);
  r=await admin(base+'&product=new',{method:'POST',body:new URLSearchParams({...values,submission_key:'c'.repeat(32),'groups[0][rows][0][size_value]':'46.5'})});assert.equal(r.status,422);assert.equal(sizeCount(),before);
  const edit={csrf_token:csrf,action:'save_variant',variant_id:String(variant.id),variant_version:String(variant.version),color_id:String(variant.color_id),size_value:'48',variant_price:'1200'};
  r=await admin(base+'&product='+product+'&variant='+variant.id,{method:'POST',body:new URLSearchParams(edit)});assert.equal(r.status,303);variants=rows();const changed=variants.find(v=>v.id===variant.id);assert.equal(changed.eu_size,48);assert.equal(changed.stock_quantity,4);
  const movementCount=()=>f.php(`echo $conn->query('SELECT COUNT(*) FROM inventory_movements WHERE variant_id=${changed.id}')->fetchColumn();`);const movements=movementCount();
  r=await admin(base+'&product='+product,{method:'POST',body:new URLSearchParams({csrf_token:csrf,action:'delete_variant',variant_id:String(changed.id),variant_version:String(changed.version),original_stock:'4'})});assert.equal(r.status,303);assert.equal(rows().length,1);assert.equal(movementCount(),movements);
  assert.equal(f.php(`echo $conn->query('SELECT stock_quantity FROM product_variants WHERE id=${changed.id} AND deleted_at IS NOT NULL')->fetchColumn();`),'4');
  const html=await(await admin('/views/admin/customization-requests.php?view=inventory&q=Dynamic+size+test')).text();assert(!html.includes('data-variant="'+changed.id+'"'));assert(html.includes('data-variant="'+variants.find(v=>v.eu_size===35).id+'"'));
 }finally{await f.close();}
});
