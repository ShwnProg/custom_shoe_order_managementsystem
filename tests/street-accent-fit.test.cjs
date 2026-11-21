const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url'),load=p=>import(pathToFileURL(path.resolve(p)));
test('fitted accent clears the intended panel, conforms to its curvature, and preserves all unrelated geometry',{timeout:90000},async()=>{
 const THREE=await load('src/vendor/three/build/three.module.js'),{GLTFLoader}=await load('src/vendor/three/addons/loaders/GLTFLoader.js');
 const parse=async file=>{const b=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength),'')).scene};
 const old=await parse('assets/models/veltra-street-v3.glb'),current=await parse('assets/models/veltra-street-v4.glb');
 assert.equal(current.children.length,12);
 for(const mesh of current.children){
  const previous=old.getObjectByName(mesh.name);
  assert(mesh.visible&&!mesh.material.transparent&&mesh.material.opacity===1);
  assert.equal(mesh.material.color.getHexString(),previous.material.color.getHexString());
  if(mesh.name==='side_accents')continue;
  for(const name of Object.keys(previous.geometry.attributes))assert.deepEqual(mesh.geometry.attributes[name].array,previous.geometry.attributes[name].array,mesh.name+' '+name+' must not change');
  assert.deepEqual(mesh.geometry.index.array,previous.geometry.index.array);
 }
 const accent=current.getObjectByName('side_accents').geometry;
 assert.equal(accent.index.count/3,2008);
 for(const attr of Object.values(accent.attributes))assert(Array.from(attr.array).every(Number.isFinite));
 const check=require('../tools/inspect-street-accent-fit.cjs')(THREE,current);
 assert(check.samples>10000);assert.equal(check.wrongPanel,0,'the entire accent belongs over the upper panel');
 assert.equal(check.marginFailures,0,'a 1.6 mm projected border stays on the same visible panel');
 assert(check.minGap>.0005,'no sampled accent face intersects the underlying surface');
 assert(check.maxGap<.012,'relief stays below 1.2 mm rather than floating above the panel');
 const catalog=JSON.parse(fs.readFileSync('assets/models/studio-catalog.json')),t=catalog.templates.find(t=>t.id===102);
 assert.equal(t.model,'assets/models/veltra-street-v7.glb');assert.equal(t.configurationVersion,2);
 assert.deepEqual(t.components.find(c=>c.id===2211).sourceMeshes,['yb002']);
});
