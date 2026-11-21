const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url'),{execFileSync}=require('node:child_process'),{phpExecutable}=require('../tools/php-server.cjs');
const load=name=>import(pathToFileURL(path.resolve(`src/js/studio/${name}.js`)));
const snapshot=c=>JSON.parse(execFileSync(phpExecutable(),['-r',`require 'classes/StudioCatalog.php';$c=json_decode(file_get_contents('php://stdin'),true);try{echo json_encode(StudioCatalog::snapshot($c,$c['quantity']));}catch(DomainException $e){echo json_encode(['error'=>$e->getMessage()]);}`],{input:JSON.stringify(c),encoding:'utf8',windowsHide:true}));
test('upper layout upgrade requires confirmation, carries selections and charges each upper material/pattern once',async()=>{
 const S=await load('state'),P=await load('pricing'),D=await load('data');
 const old=S.defaultDesign(102);delete old.upperLayoutVersion;old.selections=old.selections.filter(s=>s.componentId!==2213);old.size=41;old.quantity=3;
 let legacy=S.selectOption(old,2201,'color',2201105);legacy=S.selectOption(legacy,2201,'finish',2201203);legacy=S.selectOption(legacy,2201,'pattern',2201302);legacy=S.selectPatternTone(legacy,2201,'light');
 const before=structuredClone(legacy),migration=S.migrateDesign(legacy),next=migration.config;
 assert(migration.needsConfirmation);assert.equal(migration.kind,'upper-layout');assert.deepEqual(legacy,before);
 assert.equal(next.upperLayoutVersion,2);assert.equal(next.selections.length,10);
 const toe=next.selections.find(s=>s.componentId===2213);assert.equal(toe.colorOptionId,2213105);assert.equal(toe.finishOptionId,2213203);assert.equal(toe.patternOptionId,2213302);assert.equal(toe.patternToneMode,'light');
 assert.deepEqual(D.componentSelection(legacy,D.getTemplate(102).components.find(c=>c.id===2213)),toe);
 assert.equal(P.priceDesign(legacy).unitCentavos,295000);assert.equal(P.priceDesign(next).unitCentavos,295000);
 for(const config of [legacy,next,S.selectOption(next,2213,'finish',2213204),S.selectOption(S.selectOption(next,2213,'finish',2213204),2213,'pattern',2213303)]){
  assert.deepEqual(S.validateDesign(config,{forCart:true}),[]);const result=snapshot(config);assert(!result.error,result.error);assert.equal(result.pricing.unitCentavos,P.priceDesign(config).unitCentavos);assert.equal(result.pricing.lineCentavos,P.priceDesign(config).lineCentavos);
  assert.deepEqual(result.configuration.selections,config.selections);assert.equal(result.configuration.upperLayoutVersion,config.upperLayoutVersion);
 }
 const mixed=S.selectOption(S.selectOption(next,2213,'finish',2213204),2213,'pattern',2213303);assert.equal(P.priceDesign(mixed).unitCentavos,315000);assert.equal(P.priceDesign(mixed).upgrades.length,2);
 const edited=S.selectOption(next,2213,'color',2213113);assert.equal(edited.selections.find(s=>s.componentId===2201).colorOptionId,2201105);
 for(const bad of [{...next,upperLayoutVersion:3},{...next,upperLayoutVersion:null},{...next,upperLayoutVersion:1},{...next,selections:next.selections.filter(s=>s.componentId!==2213)}]){assert(S.validateDesign(bad).length);assert(snapshot(bad).error);}
});
test('upper partition conserves the original surface, preserves UVs and excludes every retired mesh',async()=>{
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js'))),{GLTFLoader}=await import(pathToFileURL(path.resolve('src/vendor/three/addons/loaders/GLTFLoader.js')));
 const parse=async file=>{const b=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength),'')).scene};
 const before=await parse('assets/models/veltra-street-v5.glb'),after=await parse('assets/models/veltra-street-v6.glb');
 const area=g=>{let total=0;for(let i=0;i<g.index.count;i+=3){const v=[0,1,2].map(k=>new THREE.Vector3().fromBufferAttribute(g.attributes.position,g.index.getX(i+k)));total+=new THREE.Triangle(...v).getArea();}return total;};
 const source=area(before.getObjectByName('upper').geometry);
 const partition=area(after.getObjectByName('upper').geometry)+area(after.getObjectByName('toe_box').geometry)+area(after.getObjectByName('collar').geometry)-area(before.getObjectByName('collar').geometry)+area(after.getObjectByName('lace_facing').geometry)-area(before.getObjectByName('lace_facing').geometry);
 assert(Math.abs(source-partition)<1e-5,'partitioned faces cover exactly the existing upper, with no cover geometry or missing strips');
 assert.equal(after.children.length,10);for(const name of ['ankle_strap','hardware','heel_badge'])assert.equal(after.getObjectByName(name),undefined);
 for(const mesh of after.children)for(const attribute of Object.values(mesh.geometry.attributes))assert(Array.from(attribute.array).every(Number.isFinite));
 for(const name of ['toe_overlay','tongue','laces','sole']){const a=before.getObjectByName(name).geometry,b=after.getObjectByName(name).geometry;assert.deepEqual(a.index.array,b.index.array);for(const key of Object.keys(a.attributes))assert.deepEqual(a.attributes[key].array,b.attributes[key].array);}
 const toe=after.getObjectByName('toe_box').geometry,side=after.getObjectByName('upper').geometry;toe.computeBoundingBox();side.computeBoundingBox();assert(toe.boundingBox.min.z>=.42-1e-6);assert(side.boundingBox.max.z<=.42+1e-6);
});
