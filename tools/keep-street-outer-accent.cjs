// Native right foot: the sole's medial arch is +X, so the lateral accent is -X.
// Run after the existing two-sided fit: retain the fitted outer surface exactly.
module.exports=function keepOuterAccent(THREE,scene){
 const mesh=scene.getObjectByName('side_accents'),source=mesh.geometry,p=source.attributes.position;
 const kept=[],used=new Map();let removed=0;
 for(let i=0;i<source.index.count;i+=3){
  const ids=[0,1,2].map(k=>source.index.getX(i+k)),xs=ids.map(id=>p.getX(id));
  if(xs.every(x=>x<0))kept.push(...ids);
  else if(xs.every(x=>x>0))removed++;
  else throw Error('Accent triangle crosses the anatomical side boundary; inspect before filtering.');
 }
 const indices=kept.map(id=>{if(!used.has(id))used.set(id,used.size);return used.get(id)}),geometry=new THREE.BufferGeometry();
 for(const [name,attribute]of Object.entries(source.attributes)){
  const values=new attribute.array.constructor(used.size*attribute.itemSize);
  for(const [oldId,newId]of used)for(let k=0;k<attribute.itemSize;k++)values[newId*attribute.itemSize+k]=attribute.array[oldId*attribute.itemSize+k];
  geometry.setAttribute(name,new THREE.BufferAttribute(values,attribute.itemSize,attribute.normalized));
 }
 geometry.setIndex(indices);geometry.computeBoundingBox();geometry.computeBoundingSphere();mesh.geometry=geometry;
 return {sourceFoot:'right',retainedRegion:'lateral (-X)',retainedTriangles:indices.length/3,removedMedialTriangles:removed};
};
