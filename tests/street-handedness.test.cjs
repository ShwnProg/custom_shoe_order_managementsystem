const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url');
const load=p=>import(pathToFileURL(path.resolve(p)));
test('Street keeps the normalized source foot and reflects only its opposite; medial arches face inward',async()=>{
 const THREE=await load('src/vendor/three/build/three.module.js'),{GLTFLoader}=await load('src/vendor/three/addons/loaders/GLTFLoader.js');
 const {getTemplate}=await load('src/js/studio/data.js'),{createShoePair}=await load('src/js/studio/pair.js'),{resolvePresentation}=await load('src/js/studio/presentation.js');
 const parse=async file=>{const bytes=fs.readFileSync(file);return (await new GLTFLoader().parseAsync(bytes.buffer.slice(bytes.byteOffset,bytes.byteOffset+bytes.byteLength),'')).scene};
 const source=await parse('tools/model-sources/stylized-sneaker.glb');source.rotation.y=Math.PI/2;source.updateMatrixWorld(true);
 let bounds=new THREE.Box3().setFromObject(source);source.scale.setScalar(3/bounds.getSize(new THREE.Vector3()).z);source.updateMatrixWorld(true);
 bounds=new THREE.Box3().setFromObject(source);const center=bounds.getCenter(new THREE.Vector3());source.position.set(-center.x,-bounds.min.y,-center.z);source.updateMatrixWorld(true);
 const template=getTemplate(102),prepared=await parse(new URL(template.model)),sole=prepared.getObjectByName('sole').geometry;
 const original=source.getObjectByName('bas002'),normalized=original.geometry.clone().applyMatrix4(original.matrixWorld);
 assert.equal(sole.attributes.position.count,normalized.attributes.position.count);
 for(let i=0;i<sole.attributes.position.count;i++){
  for(const axis of ['X','Y','Z'])assert(Math.abs(sole.attributes.position['get'+axis](i)-normalized.attributes.position['get'+axis](i))<1e-6,'preparation must not reflect the native sole');
 }
 assert.deepEqual(sole.attributes.uv.array,normalized.attributes.uv.array);
 assert.deepEqual(sole.index.array,normalized.index.array,'native source winding is retained');
 function section(geometry,t){
  geometry.computeBoundingBox();const z=geometry.boundingBox.min.z+t*(geometry.boundingBox.max.z-geometry.boundingBox.min.z),xs=[];
  const v=new THREE.Vector3(),p=[];for(let i=0;i<geometry.index.count;i+=3){p.length=0;for(let k=0;k<3;k++)p.push(v.fromBufferAttribute(geometry.attributes.position,geometry.index.getX(i+k)).clone());for(let k=0;k<3;k++){const a=p[k],b=p[(k+1)%3];if((a.z<=z&&b.z>z)||(b.z<=z&&a.z>z))xs.push(a.x+(b.x-a.x)*(z-a.z)/(b.z-a.z))}}
  return {min:Math.min(...xs),max:Math.max(...xs),z};
 }
 const heel=section(sole,.15),arch=section(sole,.45),fore=section(sole,.75),heelCenter=(heel.min+heel.max)/2,foreCenter=(fore.min+fore.max)/2;
 const axis=(heelCenter+foreCenter)/2;
 const medialInset=(fore.max-foreCenter)-(arch.max-axis),lateralInset=(foreCenter-fore.min)-(axis-arch.min);
 assert(medialInset>.12 && medialInset>lateralInset+.1,'the normalized source medial arch is +X, independent of its decorative accents');
 const pair=createShoePair(prepared,template.components,resolvePresentation(template).pair),right=pair.components.get(2209).right,left=pair.components.get(2209).left;
 assert.equal(right.userData.foot,'right');assert.equal(left.userData.foot,'left');
 assert(new THREE.Box3().setFromObject(pair.feet.right).max.x<new THREE.Box3().setFromObject(pair.feet.left).min.x);
 for(const component of pair.components.values()){
  const a=component.right.geometry,b=component.left.geometry;
  assert.equal(component.right.material,component.left.material);
  assert(component.right.matrixWorld.determinant()>0 && component.left.matrixWorld.determinant()>0);
  for(let i=0;i<a.attributes.position.count;i++){
   assert(Math.abs(a.attributes.position.getX(i)+b.attributes.position.getX(i))<1e-6);
   assert(Math.abs(a.attributes.normal.getX(i)+b.attributes.normal.getX(i))<1e-6);
   assert.equal(a.attributes.tangent.getW(i),-b.attributes.tangent.getW(i));
  }
  assert.deepEqual(a.attributes.uv.array,b.attributes.uv.array);
  assert.deepEqual(a.attributes.surfacePosition.array,b.attributes.surfacePosition.array,'physical pattern coordinates follow the same anatomical points');
  for(let i=0;i<a.index.count;i+=3){assert.equal(a.index.getX(i+1),b.index.getX(i+2));assert.equal(a.index.getX(i+2),b.index.getX(i+1))}
 }
 assert.equal(pair.feet.right.rotation.y,pair.feet.left.rotation.y);
 assert(pair.feet.right.position.z>pair.feet.left.position.z,'the same right foot leads as in Court');
 const r=section(right.geometry,.45),l=section(left.geometry,.45);
 const rightMedial=right.localToWorld(new THREE.Vector3(r.max,0,r.z)),rightLateral=right.localToWorld(new THREE.Vector3(r.min,0,r.z));
 const leftMedial=left.localToWorld(new THREE.Vector3(l.min,0,l.z)),leftLateral=left.localToWorld(new THREE.Vector3(l.max,0,l.z));
 assert(rightMedial.x>rightLateral.x && leftMedial.x<leftLateral.x,'both medial sides point toward the separating gap');
});
