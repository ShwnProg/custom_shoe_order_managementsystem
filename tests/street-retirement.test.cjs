const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('../tools/php-server.cjs');
const load=name=>import(pathToFileURL(path.resolve(`src/js/studio/${name}.js`)));
const prior=JSON.parse(fs.readFileSync('artifacts/street-simplification/before-catalog.json'));
const phpSnapshot=c=>JSON.parse(execFileSync(phpExecutable(),['-r',`require 'classes/StudioCatalog.php';$c=json_decode(file_get_contents('php://stdin'),true);try{echo json_encode(StudioCatalog::snapshot($c,$c['quantity']));}catch(DomainException $e){echo json_encode(['error'=>$e->getMessage()]);}`],{input:JSON.stringify(c),encoding:'utf8',windowsHide:true}));
async function legacyDesign(){
 const {defaultDesign}=await load('state');
 const old=prior.templates.find(t=>t.id===102);
 return {...defaultDesign(102),upperLayoutVersion:1,size:41,selections:old.components.map(c=>({componentId:c.id,colorOptionId:c.id*1000+(c.defaultColorOffset||101),finishOptionId:c.id*1000+(c.id===2206?203:201),patternOptionId:c.id*1000+(c.id===2206?302:301),patternToneMode:'auto'}))};
}
test('ten active parts accept older twelve-part designs without changing archival rows; removed upgrades cannot charge',async()=>{
 const D=await load('data'),S=await load('state'),T=await load('themes'),P=await load('pricing');
 const current=S.defaultDesign(102);current.size=41;
 assert.equal(current.selections.length,10);assert.equal(D.visibleComponents(D.getTemplate(102)).length,10);
 assert.deepEqual(current.selections.map(s=>s.componentId),[2201,2213,2202,2205,2203,2204,2208,2207,2211,2209]);
 assert.deepEqual(D.getTemplate(101),{...JSON.parse(JSON.stringify(prior.templates.find(t=>t.id===101)),(k,v)=>typeof v==='string'&&v.startsWith('assets/')?D.asset(v):v),name:'Low-Top Sneaker'});
 const old=await legacyDesign(),copy=structuredClone(old),retired=c=>c.selections.filter(s=>[2206,2210,2212].includes(s.componentId));
 assert.equal(S.migrateDesign(old).needsConfirmation,true);assert.deepEqual(S.validateDesign(old,{forCart:true}),[]);
 for(const theme of T.streetThemes){const next=T.applyColorTheme(old,theme.id);assert.deepEqual(retired(next),retired(old));assert(!Object.keys(theme.colors).some(id=>[2206,2210,2212].includes(Number(id))));}
 assert.deepEqual(old,copy);assert.deepEqual(retired(T.applyColorTheme(old,'original')),retired(old));
 assert.throws(()=>S.selectOption(old,2206,'color',2206115),/removed/);
 assert.throws(()=>S.selectPatternTone(old,2210,'light'),/removed/);
 for(const config of [current,old]){
  const price=P.priceDesign(config),snapshot=phpSnapshot(config);
  assert(!snapshot.error,snapshot.error);assert.equal(price.unitCentavos,240000);assert.equal(snapshot.pricing.unitCentavos,price.unitCentavos);
  assert.equal(snapshot.components.length,config.upperLayoutVersion===2?10:9);assert.deepEqual(snapshot.configuration.selections,config.selections);
  assert(!snapshot.components.some(c=>[2206,2210,2212].includes(c.componentId)));
 }
 const missing=structuredClone(old);missing.selections=missing.selections.filter(s=>s.componentId!==2201);assert(S.validateDesign(missing).length);assert(phpSnapshot(missing).error);
 const duplicate=structuredClone(old);duplicate.selections[1]=duplicate.selections[0];assert(S.validateDesign(duplicate).length);assert(phpSnapshot(duplicate).error);
 const forged=structuredClone(old);forged.selections.find(s=>s.componentId===2210).finishOptionId=2210203;assert(S.validateDesign(forged).length);assert(phpSnapshot(forged).error);
});
test('legacy saved prices and draft rows stay intact while editable cart prices exclude retired strap upgrades',async()=>{
 const values=new Map();global.localStorage={getItem:k=>values.get(k)??null,setItem:(k,v)=>values.set(k,v),removeItem:k=>values.delete(k),key:i=>[...values.keys()][i],get length(){return values.size}};
 const repo=await load('repository'),old=await legacyDesign();
 const saved=await repo.saveDesign({config:old});
 const records=JSON.parse(localStorage.getItem('soleform_custom_designs_v1'));records[0].pricingSnapshot={baseCentavos:240000,unitCentavos:295000,lineCentavos:295000,upgrades:[{componentId:2206,centavos:55000,label:'Ankle strap / Canvas and Pinstripe'}]};
 localStorage.setItem('soleform_custom_designs_v1',JSON.stringify(records));const historical=localStorage.getItem('soleform_custom_designs_v1');
 assert.equal((await repo.getSavedDesign(saved.id)).pricingSnapshot.unitCentavos,295000);
 await repo.persistWorkspace({sessionId:'legacy-street-retirement',savedId:saved.id,config:old,baseline:JSON.stringify(old)});
 assert.deepEqual((await repo.loadWorkspace('legacy-street-retirement')).config,old);
 await repo.addDesignToCart(old,'legacy preview');const cart=JSON.parse(localStorage.getItem('soleform_cart'));cart[0].price=2950;cart[0].unitPriceCentavos=295000;cart[0].pricingSnapshot=records[0].pricingSnapshot;localStorage.setItem('soleform_cart',JSON.stringify(cart));
 const [updated]=await repo.getCart();assert.equal(updated.unitPriceCentavos,240000);assert.deepEqual(updated.configuration.selections,old.selections);
 assert.equal(localStorage.getItem('soleform_custom_designs_v1'),historical);assert.deepEqual((await repo.getSavedDesign(saved.id)).config.selections,old.selections);
});
test('removed meshes are physically absent and exposed heel shell stays continuous without changing remaining panels',async()=>{
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js'))),{GLTFLoader}=await import(pathToFileURL(path.resolve('src/vendor/three/addons/loaders/GLTFLoader.js')));
 const parse=async file=>{const b=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength),'')).scene};
 const before=await parse('assets/models/veltra-street-v4.glb'),after=await parse('assets/models/veltra-street-v5.glb');
 assert.equal(after.children.length,9);for(const name of ['hardware','heel_badge','ankle_strap'])assert.equal(after.getObjectByName(name),undefined);
 for(const mesh of after.children){
  const old=before.getObjectByName(mesh.name).geometry,g=mesh.geometry;
  assert(mesh.visible&&!mesh.material.transparent&&mesh.material.opacity===1);
  assert.deepEqual(g.index.array,old.index.array);
  if(mesh.name==='heel'){assert.deepEqual(g.attributes.uv.array,old.attributes.uv.array);continue;}
  for(const name of Object.keys(g.attributes))assert.deepEqual(g.attributes[name].array,old.attributes[name].array,mesh.name+' '+name);
 }
 after.updateMatrixWorld(true);const ray=new THREE.Raycaster(),parts=[after.getObjectByName('upper'),after.getObjectByName('heel')];
 for(let y=.42;y<=1.24;y+=.02)for(let x=.04;x<=.26;x+=.01){ray.set(new THREE.Vector3(x,y,-2),new THREE.Vector3(0,0,1));assert.equal(ray.intersectObjects(parts,false)[0]?.object.name,'heel','rear seam remains covered by its original heel shell');}
});
