const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url');
test('one exact lateral accent per anatomical foot; medial geometry is absent and all other geometry is unchanged',async()=>{
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js'))),{GLTFLoader}=await import(pathToFileURL(path.resolve('src/vendor/three/addons/loaders/GLTFLoader.js')));
 const {createShoePair}=await import(pathToFileURL(path.resolve('src/js/studio/pair.js'))),{getTemplate}=await import(pathToFileURL(path.resolve('src/js/studio/data.js')));
 const parse=async file=>{const b=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(b.buffer.slice(b.byteOffset,b.byteOffset+b.byteLength),'')).scene};
 const before=await parse('assets/models/veltra-street-v6.glb'),after=await parse('assets/models/veltra-street-v7.glb');
 const old=before.getObjectByName('side_accents').geometry,current=after.getObjectByName('side_accents').geometry,kept=[];
 for(let i=0;i<old.index.count;i+=3)if([0,1,2].every(k=>old.attributes.position.getX(old.index.getX(i+k))<0))kept.push(...[0,1,2].map(k=>old.index.getX(i+k)));
 assert.equal(kept.length/3,968);assert.equal(current.index.count/3,968);assert.equal(old.index.count/3-current.index.count/3,966);
 for(let i=0;i<kept.length;i++)for(const [name,attribute]of Object.entries(old.attributes))for(let k=0;k<attribute.itemSize;k++)assert.equal(current.attributes[name].getComponent(current.index.getX(i),k),attribute.getComponent(kept[i],k),name+' retained exactly');
 for(const mesh of after.children){
  const previous=before.getObjectByName(mesh.name);
  assert(mesh.visible&&!mesh.material.transparent&&mesh.material.opacity===1);
  assert.equal(mesh.material.color.getHexString(),previous.material.color.getHexString());assert.equal(mesh.material.roughness,previous.material.roughness);assert.equal(mesh.material.metalness,previous.material.metalness);
  if(mesh.name==='side_accents')continue;
  assert.deepEqual(mesh.geometry.index.array,previous.geometry.index.array);
  for(const name of Object.keys(mesh.geometry.attributes))assert.deepEqual(mesh.geometry.attributes[name].array,previous.geometry.attributes[name].array,mesh.name+' '+name);
 }
 const t=getTemplate(102),pair=createShoePair(after,t.components,t.presentation.pair),accent=pair.components.get(2211);
 accent.right.geometry.computeBoundingBox();accent.left.geometry.computeBoundingBox();
 assert(accent.right.geometry.boundingBox.max.x<0,'native right outer side is -X');assert(accent.left.geometry.boundingBox.min.x>0,'mirrored left outer side is +X');assert.equal(accent.right.material,accent.left.material);
 function islands(g){
  const p=g.attributes.position,faces=new Map(),keys=[];for(let i=0;i<p.count;i++){const key=[p.getX(i),p.getY(i),p.getZ(i)].map(x=>Math.round(x*1e6)).join(',');keys[i]=key;if(!faces.has(key))faces.set(key,[]);}
  for(let f=0;f<g.index.count/3;f++)for(let k=0;k<3;k++)faces.get(keys[g.index.getX(f*3+k)]).push(f);
  const seen=new Set();let count=0;for(let f=0;f<g.index.count/3;f++)if(!seen.has(f)){count++;const queue=[f];seen.add(f);while(queue.length){const row=queue.pop();for(let k=0;k<3;k++)for(const next of faces.get(keys[g.index.getX(row*3+k)]))if(!seen.has(next)){seen.add(next);queue.push(next);}}}return count;
 }
 assert.equal(islands(accent.right.geometry),1);assert.equal(islands(accent.left.geometry),1);
 assert.equal(t.components.find(c=>c.id===2211).name,'Outer side accents');assert.equal(t.components.find(c=>c.id===2211).description,'Changes the outer accent on both shoes. Inner sides stay plain.');
 const prior=JSON.parse(fs.readFileSync('artifacts/street-outer-accents/before-catalog.json')).templates.find(t=>t.id===102);assert.deepEqual(t.presentation,prior.presentation);assert.equal(t.configurationVersion,prior.configurationVersion);assert.equal(t.upperLayoutVersion,prior.upperLayoutVersion);
});
