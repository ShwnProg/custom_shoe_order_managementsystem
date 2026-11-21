const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url');
const load=p=>import(pathToFileURL(path.resolve(p)));
test('only the 176-triangle lower accent is removed; all other geometry and larger-accent vertices remain exact',async()=>{
 const {GLTFLoader}=await load('src/vendor/three/addons/loaders/GLTFLoader.js');
 const parse=async file=>{const b=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength),'')).scene};
 const before=await parse('assets/models/veltra-street-v2.glb'),after=await parse('assets/models/veltra-street-v3.glb');
 assert.equal(before.children.length,12);assert.equal(after.children.length,12);
 for(const mesh of after.children){
  const old=before.getObjectByName(mesh.name),a=old.geometry,b=mesh.geometry;
  if(mesh.name==='side_accents'){
   assert.equal(a.index.count/3,672);assert.equal(b.index.count/3,496);
   for(const name of Object.keys(b.attributes))assert.deepEqual(b.attributes[name].array,a.attributes[name].array.slice(0,b.attributes[name].array.length),name+' retained on larger accent');
   assert.deepEqual(b.index.array,a.index.array.slice(0,b.index.count));
  }else{
   for(const name of Object.keys(a.attributes))assert.deepEqual(b.attributes[name].array,a.attributes[name].array,mesh.name+' '+name);
   assert.deepEqual(b.index.array,a.index.array,mesh.name+' indices');
  }
  assert(mesh.visible);assert.equal(mesh.material.opacity,1);assert.equal(mesh.material.transparent,false);
  assert.equal(mesh.material.color.getHexString(),old.material.color.getHexString());
 }
 const catalog=JSON.parse(fs.readFileSync('assets/models/studio-catalog.json')),street=catalog.templates.find(t=>t.id===102);
 assert.equal(street.slug,'veltra-street');assert.equal(street.configurationVersion,2);
 assert.deepEqual(street.components.find(c=>c.id===2211).sourceMeshes,['yb002']);
 assert.equal(street.presentationVersion,'street-outer-accents-v10');
});
