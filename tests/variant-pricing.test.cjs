const test=require('node:test'),assert=require('node:assert/strict');
const {fixture}=require('./helpers/fixture.cjs');
test('main color inherits product price; other colors may override while existing variant prices remain unchanged',{timeout:180000},async()=>{
 const f=await fixture();try{
  const admin=f.client();await f.login(admin);const base='/views/admin/customization-requests.php?view=products';
  const page=await(await admin(base+'&product=new')).text(),csrf=f.token(page),key=page.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  assert(!page.includes('Different price for this color?'));assert(/name="groups\[0\]\[price\]"[^>]*disabled/.test(page),'The main color cannot submit a price override');
  const post=(url,values)=>admin(url,{method:'POST',body:new URLSearchParams(Object.entries({csrf_token:csrf,...values}).sort((a,b)=>values.base_group_key===undefined?0:Number(b[0].startsWith('groups[8]'))-Number(a[0].startsWith('groups[8]'))))});
  let r=await post(base+'&product=new',{submission_key:key,base_group_key:'0',name:'Pricing consistency test',category:'Low Top',price:'1200',initial_enabled:'1',is_active:'1','groups[0][color_id]':'new','groups[0][name]':'Cream','groups[0][swatch]':'#eeeecc','groups[0][price]':'9999','groups[0][rows][0][size_value]':'38','groups[0][rows][0][quantity]':'4','groups[0][rows][1][size_value]':'39','groups[0][rows][1][quantity]':'2','groups[8][color_id]':'new','groups[8][name]':'Brown','groups[8][swatch]':'#886644','groups[8][price]':'1600','groups[8][rows][0][size_value]':'38','groups[8][rows][0][quantity]':'2'});
  assert.equal(r.status,303);const product=Number(new URL(r.headers.get('location'),f.server.url).searchParams.get('product'));
  const rows=()=>JSON.parse(f.php(`echo json_encode((new ProductVariants($conn))->listing(${product}));`));let variants=rows();assert(variants.filter(v=>v.color==='Cream').every(v=>Number(v.price)===1200),'The main color uses product price');assert.equal(Number(variants.find(v=>v.color==='Brown').price),1600,'Additional colors may set a different price');
  const productsBefore=f.php('echo $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();');
  const missingBasePage=await(await admin(base+'&product=new')).text(),missingBaseKey=missingBasePage.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  r=await post(base+'&product=new',{submission_key:missingBaseKey,base_group_key:'0',name:'Missing original option',category:'Low Top',price:'1200',initial_enabled:'1','groups[8][color_id]':'new','groups[8][name]':'Brown','groups[8][swatch]':'#886644','groups[8][rows][0][size_value]':'38','groups[8][rows][0][quantity]':'1'});assert.equal(r.status,422);assert.equal(f.php('echo $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();'),productsBefore,'Removing the original option never promotes an additional variant');
  const variant=variants.find(v=>v.color==='Cream');r=await post(base+'&product='+product+'&variant='+variant.id,{action:'save_variant',variant_id:String(variant.id),variant_version:String(variant.version),color_id:String(variant.color_id),size_value:String(variant.eu_size),variant_price:'1350'});assert.equal(r.status,303);
  variants=rows();assert.equal(Number(variants.find(v=>v.id===variant.id).price),1350);assert.equal(Number(variants.find(v=>v.color==='Cream'&&v.id!==variant.id).price),1200);
  r=await post(base+'&product='+product,{name:'Pricing consistency test',category:'Low Top',price:'1500',is_active:'1'});assert.equal(r.status,303);
  const afterDefaultChange=rows();
  assert.equal(Number(afterDefaultChange.find(v=>v.id===variant.id).price),1350,'Explicit size override stays unchanged when default price changes');
  assert.equal(Number(afterDefaultChange.find(v=>v.color==='Brown').price),1600,'Explicit color override stays unchanged when default price changes');
  assert.equal(Number(afterDefaultChange.find(v=>v.color==='Cream'&&v.id!==variant.id).price),1500,'Inheriting variant follows updated default product price');
  // Clearing an override restores default product pricing.
  const brownVariant=afterDefaultChange.find(v=>v.color==='Brown');
  r=await post(base+'&product='+product+'&variant='+brownVariant.id,{action:'save_variant',variant_id:String(brownVariant.id),variant_version:String(brownVariant.version),color_id:String(brownVariant.color_id),size_value:String(brownVariant.eu_size),price_override:''});assert.equal(r.status,303);
  assert.equal(Number(rows().find(v=>v.id===brownVariant.id).price),1500,'Clearing override restores default product price');
  const addPage=await(await admin(base+'&product='+product+'&variant=new')).text();assert(addPage.includes('groups[0][price]'),'Existing-product variants offer an optional price');
  const groupKey=addPage.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  r=await post(base+'&product='+product+'&variant=new',{action:'save_variant_group',submission_key:groupKey,price:'7777','groups[0][color_id]':String(variant.color_id),'groups[0][price]':'8888','groups[0][rows][0][size_value]':'46','groups[0][rows][0][quantity]':'3'});assert.equal(r.status,303);
  // A blank price always resolves from the saved product, never an unrelated posted price.
  const blankPage=await(await admin(base+'&product='+product+'&variant=new')).text();const blankKey=blankPage.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  r=await post(base+'&product='+product+'&variant=new',{action:'save_variant_group',submission_key:blankKey,price:'7777','groups[0][color_id]':String(variant.color_id),'groups[0][price]':'','groups[0][rows][0][size_value]':'47','groups[0][rows][0][quantity]':'1'});assert.equal(r.status,303);assert.equal(Number(rows().find(v=>v.eu_size===47).price),1500);
  const invalidPage=await(await admin(base+'&product='+product+'&variant=new')).text(),invalidKey=invalidPage.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
  const sizesBefore=f.php('echo $conn->query("SELECT COUNT(*) FROM sizes")->fetchColumn();');
  r=await post(base+'&product='+product+'&variant=new',{action:'save_variant_group',submission_key:invalidKey,'groups[0][color_id]':String(variant.color_id),'groups[0][price]':'invalid','groups[0][rows][0][size_value]':'48','groups[0][rows][0][quantity]':'1'});assert.equal(r.status,200);assert.equal(f.php('echo $conn->query("SELECT COUNT(*) FROM sizes")->fetchColumn();'),sizesBefore,'Invalid override rolls back the newly introduced size');assert(!rows().some(v=>v.eu_size===48));
  const final=rows();assert.equal(Number(final.find(v=>v.eu_size===46).price),8888,'An explicit variant price overrides the product price');assert.equal(Number(final.find(v=>v.id===variant.id).price),1350);assert.equal(final.reduce((sum,v)=>sum+v.stock_quantity,0),12);
 }finally{await f.close();}
});
