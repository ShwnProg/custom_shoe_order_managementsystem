const test=require('node:test'), assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('../tools/php-server.cjs');
const load=name=>import(pathToFileURL(path.resolve(`src/js/studio/${name}.js`)));
const validatePHP=config=>JSON.parse(execFileSync(phpExecutable(),['-r',`
 require 'classes/StudioCatalog.php';
 $input=json_decode(file_get_contents('php://stdin'),true);
 try { echo json_encode(StudioCatalog::snapshot($input,$input['quantity'])); }
 catch (DomainException $error) { echo json_encode(['error'=>$error->getMessage()]); }
`],{input:JSON.stringify(config),encoding:'utf8',windowsHide:true}));

test('studio templates use the same authoritative options and once-per-pair prices; tampering is rejected',async()=>{
 const data=await load('data'),state=await load('state'),{priceDesign}=await load('pricing');
 assert.deepEqual(data.templates.map(t=>t.slug),['white-court','veltra-street','veltra-slip-on']);
 for(const template of data.templates){
  let config=state.defaultDesign(template.id);config.size=42;config.quantity=3;
  assert.deepEqual(state.validateDesign(config,{forCart:true}),[]);
  const first=template.components[0];
  config=state.selectOption(config,first.id,'finish',first.id*1000+203);
  config=state.selectOption(config,first.id,'pattern',first.id*1000+303);
  const snapshot=validatePHP(config),price=priceDesign(config);
  assert(!snapshot.error,snapshot.error);assert.equal(snapshot.template_id,template.id);
  assert.equal(snapshot.pricing.unitCentavos,price.unitCentavos);assert.equal(snapshot.pricing.lineCentavos,price.lineCentavos);
  assert.equal(price.unitCentavos,template.basePriceCentavos+60000);
  const forged=structuredClone(config);forged.selections[0].colorOptionId=first.id*1000+999;
  assert(validatePHP(forged).error);assert(state.validateDesign(forged).length);
  const sole=template.components.find(c=>!c.fabric),badFabric=structuredClone(config);
  badFabric.selections.find(s=>s.componentId===sole.id).finishOptionId=sole.id*1000+203;
  assert(validatePHP(badFabric).error);
  const repeated=structuredClone(config);repeated.selections[1]=repeated.selections[0];assert(validatePHP(repeated).error);
  assert(validatePHP({...config,templateId:999}).error);assert(validatePHP({...config,size:45}).error);
 }
 const street=state.defaultDesign(102);street.size=40;
 assert(validatePHP({...street,accessories:{tongueLogoId:3101}}).error);
 const court=state.defaultDesign(101);court.size=40;court.accessories.charmDesignId=3301;
 assert.equal(validatePHP(court).pricing.unitCentavos,priceDesign(court).unitCentavos);
 court.accessories.charmDesignId=9999;assert(validatePHP(court).error);
 const {accessorySnapshot,selectAccessory}=await load('accessory-data');
 const slipOn=state.defaultDesign(103);slipOn.size=40;
 const {accessories:unused,...oldSlipOn}=slipOn;
 assert.deepEqual(validatePHP(oldSlipOn).accessories,[]);
 assert.deepEqual(state.validateDesign(oldSlipOn,{forCart:true}),[]);
 const branded=selectAccessory(selectAccessory(oldSlipOn,'logo',3102),'label',3202);
 const brandedSnapshot=validatePHP(branded);
 assert.deepEqual(brandedSnapshot.accessories,['VELTRA Full Logo','White']);
 assert.equal(brandedSnapshot.pricing.unitCentavos,240000);
 assert.deepEqual(brandedSnapshot.configuration.accessories,branded.accessories);
 assert.deepEqual(accessorySnapshot(selectAccessory(branded,'logo',3100)).selections.filter(o=>o.applicable),[]);
 assert.throws(()=>selectAccessory(branded,'charm',3301),/unavailable/);
 assert(validatePHP({...branded,accessories:{...branded.accessories,charmDesignId:3301}}).error);
});

test('Street has a grounded matching pair, retained source triangles, valid normals/tangents and shared part materials',async()=>{
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js')));
 const {GLTFLoader}=await import(pathToFileURL(path.resolve('src/vendor/three/addons/loaders/GLTFLoader.js')));
 const {createShoePair}=await load('pair'),{getTemplate}=await load('data');
 const bytes=fs.readFileSync(new URL(getTemplate(102).model));
 const {scene}=await new GLTFLoader().parseAsync(bytes.buffer.slice(bytes.byteOffset,bytes.byteOffset+bytes.byteLength),'');
 const template=getTemplate(102),pair=createShoePair(scene,template.components,template.presentation?.pair);
 assert.equal(pair.pickMeshes.length,20);assert.equal(template.components.reduce((n,c)=>n+c.triangles,0),17068);
 const right=new THREE.Box3().setFromObject(pair.feet.right),left=new THREE.Box3().setFromObject(pair.feet.left);
 assert(Math.abs(right.min.y)<1e-6 && Math.abs(left.min.y)<1e-6);assert(right.max.x<left.min.x);
 for(const c of template.components.filter(c=>!c.retired)){
  const {right:r,left:l}=pair.components.get(c.id);assert.equal(r.material,l.material);
  assert(r.matrixWorld.determinant()>0 && l.matrixWorld.determinant()>0);
  for(const mesh of [r,l])for(const attribute of Object.values(mesh.geometry.attributes))assert(Array.from(attribute.array).every(Number.isFinite));
  const a=r.geometry.attributes,b=l.geometry.attributes;
  for(let i=0;i<a.position.count;i++){
   assert(Math.abs(a.position.getX(i)+b.position.getX(i))<1e-6);
   assert.equal(a.uv.getX(i),b.uv.getX(i));assert.equal(a.uv.getY(i),b.uv.getY(i));
   assert.equal(a.tangent.getW(i),-b.tangent.getW(i));
  }
  // A ray aimed from either foot's part hits meshes carrying stable component IDs.
  assert.equal(r.userData.componentId,c.id);assert.equal(l.userData.componentId,c.id);
 }
});

test('mixed saved designs, sessions and cart snapshots retain their own template and original selections',async()=>{
 const values=new Map();global.localStorage={getItem:k=>values.get(k)??null,setItem:(k,v)=>values.set(k,v),removeItem:k=>values.delete(k),key:i=>[...values.keys()][i],get length(){return values.size}};
 const state=await load('state'),repo=await load('repository'),{enterWorkspace}=await load('session');
 const court=state.defaultDesign(101),street=state.defaultDesign(102);street.size=41;
 const a=await repo.saveDesign({config:court}),b=await repo.saveDesign({config:street});
 const session=await enterWorkspace('https://veltra.test/index.php?page=customize&design='+b.id);
 assert.equal(session.config.templateId,102);assert.equal(new URL(session.href).searchParams.get('template'),'veltra-street');
 assert.deepEqual((await enterWorkspace(session.href)).config,session.config);
 await assert.rejects(enterWorkspace('https://veltra.test/?template=white-court&design='+b.id),/another/);
 await assert.rejects(repo.saveDesign({id:a.id,config:street}),/Save as New/);
 await repo.addDesignToCart(street,'preview');court.size=42;await repo.addDesignToCart(court,'court-preview');
 const rows=await repo.getCart();assert.deepEqual(rows.map(r=>r.templateId),[102,101]);assert(rows.every(r=>!r.pricingError));
 assert.equal((await repo.getSavedDesign(b.id)).config.templateId,102);
 const copy=await repo.saveDesign({config:street});assert.notEqual(copy.id,b.id);
 assert.equal(state.migrateDesign(a.config).config.templateId,101);
 assert.throws(()=>state.migrateDesign({...street,templateId:999}),/unavailable/);
});
