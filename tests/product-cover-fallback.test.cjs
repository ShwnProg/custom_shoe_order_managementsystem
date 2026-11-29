const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {fixture}=require('./helpers/fixture.cjs');
test('cover upload is visible and explicit cover wins over main-color fallback, atomically',{timeout:180000},async()=>{
 const f=await fixture();try{
  const admin=f.client();await f.login(admin);const base='/views/admin/customization-requests.php?view=products';
  const image=fs.readFileSync('assets/models/veltra-street-pair-preview.png'),other=fs.readFileSync('assets/models/white-court-preview.png');
  const create=async({cover=false,main=true,invalid=false}={})=>{
   const html=await(await admin(base+'&product=new')).text();assert.equal((html.match(/name="cover"/g)||[]).length,1);assert(html.indexOf('name="cover"')<html.indexOf('product-editor__extras'));
   const body=new FormData(),key=html.match(/name="submission_key" value="([a-f0-9]+)"/)[1];
   for(const [k,v] of Object.entries({csrf_token:f.token(html),submission_key:key,name:'Cover fallback '+key,category:'Low Top',price:'1200',is_active:'1',initial_enabled:'1','groups[0][color_id]':'new','groups[0][name]':'White','groups[0][swatch]':'#eeeeee','groups[0][rows][0][size_value]':'38','groups[0][rows][0][quantity]':'2','groups[1][color_id]':'new','groups[1][name]':'Brown','groups[1][swatch]':'#886644','groups[1][rows][0][size_value]':'39','groups[1][rows][0][quantity]':invalid?'-1':'3'}))body.set(k,v);
   if(main)body.set('group_photos[0]',new Blob([image],{type:'image/png'}),'main.png');body.set('group_photos[1]',new Blob([other],{type:'image/png'}),'other.png');
   if(cover)body.set('cover',new Blob([other],{type:'image/png'}),'cover.png');
   const response=await admin(base+'&product=new',{method:'POST',body});return {response,id:response.status===303?Number(new URL(response.headers.get('location'),f.server.url).searchParams.get('product')):0};
  };
  let result=await create();assert.equal(result.response.status,303);let response=await admin('/controllers/product_cover.php?id='+result.id);assert.equal(response.status,200);assert.deepEqual(Buffer.from(await response.arrayBuffer()),image,'Main-color upload becomes cover');
  result=await create({cover:true});assert.equal(result.response.status,303);response=await admin('/controllers/product_cover.php?id='+result.id);assert.deepEqual(Buffer.from(await response.arrayBuffer()),other,'Explicit cover has priority');
  result=await create({main:false});assert.equal(result.response.status,303);response=await admin('/controllers/product_cover.php?id='+result.id);assert.equal(response.status,404,'A secondary color is never silently substituted for the main color');
  const covers=()=>f.php('echo $conn->query("SELECT COUNT(*) FROM product_covers")->fetchColumn();'),before=covers();result=await create({invalid:true});assert.equal(result.response.status,422);assert.equal(covers(),before,'Later variant failure rolls back the copied cover');
 }finally{await f.close();}
});
