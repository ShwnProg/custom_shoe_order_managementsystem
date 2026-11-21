const fs=require('node:fs'),path=require('node:path'),{pathToFileURL}=require('node:url');
(async()=>{
 const THREE=await import(pathToFileURL(path.resolve('src/vendor/three/build/three.module.js')));
 function readModel(file){
  const b=fs.readFileSync(file),length=b.readUInt32LE(12),g=JSON.parse(b.toString('utf8',20,20+length)),bin=28+length;
  const nodes=g.nodes.map(n=>{const o=new THREE.Object3D();o.name=n.name||'';if(n.matrix)o.applyMatrix4(new THREE.Matrix4().fromArray(n.matrix));else{if(n.translation)o.position.fromArray(n.translation);if(n.rotation)o.quaternion.fromArray(n.rotation);if(n.scale)o.scale.fromArray(n.scale)}return o});
  g.nodes.forEach((n,i)=>(n.children||[]).forEach(j=>nodes[i].add(nodes[j])));const root=new THREE.Group();g.scenes[g.scene||0].nodes.forEach(i=>root.add(nodes[i]));root.updateMatrixWorld(true);
  return {g,root,meshes:g.nodes.flatMap((n,i)=>n.mesh===undefined?[]:g.meshes[n.mesh].primitives.map(p=>{
   const a=g.accessors[p.attributes.POSITION],v=g.bufferViews[a.bufferView],points=[];
   for(let k=0;k<a.count;k++){const offset=bin+(v.byteOffset||0)+(a.byteOffset||0)+k*(v.byteStride||12);points.push(new THREE.Vector3(b.readFloatLE(offset),b.readFloatLE(offset+4),b.readFloatLE(offset+8)).applyMatrix4(nodes[i].matrixWorld))}
   const ix=g.accessors[p.indices],iv=g.bufferViews[ix.bufferView],indices=[],step=ix.componentType===5125?4:2;
   for(let k=0;k<ix.count;k++){const o=bin+(iv.byteOffset||0)+(ix.byteOffset||0)+k*step;indices.push(step===4?b.readUInt32LE(o):b.readUInt16LE(o))}
   return {name:n.name.replaceAll('.',''),points,indices};
  }))};
 }
 const catalog=JSON.parse(fs.readFileSync('assets/models/studio-catalog.json','utf8'));
 const source=readModel('tools/model-sources/stylized-sneaker.glb'),prepared=readModel(catalog.templates.find(t=>t.id===102).model),court=readModel('assets/models/white-court-v2.glb');
 const raw=source.meshes.find(m=>m.name==='bas002');
 const all=source.meshes.flatMap(m=>m.points).map(p=>p.clone().applyAxisAngle(new THREE.Vector3(0,1,0),Math.PI/2));
 const box=new THREE.Box3().setFromPoints(all),size=box.getSize(new THREE.Vector3()),center=box.getCenter(new THREE.Vector3());
 const normalized={...raw,points:raw.points.map(p=>p.clone().applyAxisAngle(new THREE.Vector3(0,1,0),Math.PI/2).sub(new THREE.Vector3(center.x,box.min.y,center.z)).multiplyScalar(3/size.z))};
 function profile(mesh){
  const b=new THREE.Box3().setFromPoints(mesh.points),s=b.getSize(new THREE.Vector3()),rows=[];
  for(let t=.05;t<.96;t+=.05){const z=b.min.z+t*s.z,xs=[];
   for(let i=0;i<mesh.indices.length;i+=3){const triangle=mesh.indices.slice(i,i+3).map(k=>mesh.points[k]);for(let j=0;j<3;j++){const a=triangle[j],c=triangle[(j+1)%3];if((a.z<=z&&c.z>z)||(c.z<=z&&a.z>z))xs.push(a.x+(c.x-a.x)*(z-a.z)/(c.z-a.z))}}
   rows.push({lengthFraction:+t.toFixed(2),minX:Math.min(...xs),maxX:Math.max(...xs)});
  }
  return {bounds:{min:b.min.toArray(),max:b.max.toArray()},rows};
 }
 const report={sourceNormalized:profile(normalized),streetPrepared:profile(prepared.meshes.find(m=>m.name==='sole')),courtPrepared:profile(court.meshes.find(m=>m.name==='outsole'))};
 fs.mkdirSync('artifacts/handedness-review',{recursive:true});fs.writeFileSync('artifacts/handedness-review/sole-profiles.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report));
})().catch(e=>{console.error(e);process.exitCode=1});
