const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path');
const {pathToFileURL}=require('node:url'),{execFileSync}=require('node:child_process');
const {phpExecutable}=require('../tools/php-server.cjs');
const load=name=>import(pathToFileURL(path.resolve(`src/js/studio/${name}.js`)));
test('Street themes are atomic allowed color choices; preserve all non-color fields, prices and saved originals',async()=>{
 const S=await load('state'),T=await load('themes'),P=await load('pricing');
 let config=S.defaultDesign(102);config.size=41;config.quantity=3;config.name='Customer design';
 config=S.selectOption(config,2201,'finish',2201203);config=S.selectOption(config,2201,'pattern',2201303);
 config=S.selectPatternTone(config,2201,'light');
 const original=T.applyColorTheme(config,'original'),copy=structuredClone(original);
 assert.deepEqual(S.defaultDesign(102),T.applyColorTheme(S.defaultDesign(102),'ivory-stone'));
 assert(S.defaultDesign(102).selections.every(s=>s.colorOptionId!==s.componentId*1000+100));
 assert.deepEqual(S.migrateDesign(original).config,copy,'opening old factory colors cannot recolor them');
 const withoutColors=c=>({...c,selections:c.selections.map(({colorOptionId,...row})=>row)});
 for(const theme of T.streetThemes){
  const next=T.applyColorTheme(original,theme.id);
  assert.deepEqual(S.validateDesign(next,{forCart:true}),[]);
  assert.deepEqual(withoutColors(next),withoutColors(original));
  assert.deepEqual(P.priceDesign(next),P.priceDesign(original));
  assert.deepEqual(original,copy,'theme must not mutate input');
  assert.equal(new Set(next.selections.map(s=>s.colorOptionId%1000)).size<=3,true);
  const snapshot=JSON.parse(execFileSync(phpExecutable(),['-r',`require 'classes/StudioCatalog.php';$c=json_decode(file_get_contents('php://stdin'),true);echo json_encode(StudioCatalog::snapshot($c,$c['quantity']));`],{input:JSON.stringify(next),encoding:'utf8',windowsHide:true}));
  assert.equal(snapshot.pricing.lineCentavos,P.priceDesign(next).lineCentavos);
  const edited=S.selectOption(next,2211,'color',2211115);
  for(const row of edited.selections)if(row.componentId!==2211)assert.deepEqual(row,next.selections.find(s=>s.componentId===row.componentId));
  const materialEdit=S.selectOption(edited,2202,'finish',2202204);
  const undone=T.restoreThemeColors(materialEdit,original);
  assert.deepEqual(undone.selections.map(s=>s.colorOptionId),original.selections.map(s=>s.colorOptionId));
  assert.equal(undone.selections.find(s=>s.componentId===2202).finishOptionId,2202204);
 }
 assert.deepEqual(T.applyColorTheme(T.applyColorTheme(original,'navy-gray'),'original'),original);
 assert.throws(()=>T.applyColorTheme(S.defaultDesign(101),'navy-gray'),/unavailable/);
 assert.throws(()=>T.applyColorTheme(original,'missing'),/unavailable/);
});
test('Street palette responses remove inherited metalness; Original restores all source factors',async()=>{
 const {getTemplate,finishes,patterns,colors}=await load('data');
 const {composeSurface,prepareSurfaceMaterial,snapshotSurface,applySurface}=await load('surfaces');
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js')));
 const material=prepareSurfaceMaterial(new THREE.MeshStandardMaterial({color:'#49455c',metalness:1,roughness:.3}));
 const base=snapshotSurface(material),profile=getTemplate(102).components.find(c=>c.id===2212).materialProfile;
 const settings={base,finish:finishes[0],pattern:patterns[0],color:colors.find(c=>c.id===2105),preserveBaseColor:false,materialProfile:profile};
 applySurface(material,await composeSurface(settings));
 assert.equal(material.metalness,0);assert.equal(material.roughness,.72);assert.equal(material.color.getHexString(),'34465f');
 applySurface(material,await composeSurface({...settings,color:colors[0],preserveBaseColor:true}));
 assert.equal(material.metalness,base.metalness);assert.equal(material.roughness,base.roughness);assert(material.color.equals(base.color));
});
