module.exports=function redesignUpper(THREE,scene){
 const upper=scene.getObjectByName('upper'),heel=scene.getObjectByName('heel'),ray=new THREE.Raycaster();
 scene.updateMatrixWorld(true);
 const hp=heel.geometry.attributes.position,old=hp.array.slice(),index=heel.geometry.index,frontCache=new Map();
 const smooth=(a,b,x)=>{const t=THREE.MathUtils.clamp((x-a)/(b-a),0,1);return t*t*(3-2*t)};
 function frontAt(y){
  if(frontCache.has(y))return frontCache.get(y);
  let max=-Infinity;
  for(let i=0;i<index.count;i+=3)for(let e=0;e<3;e++){
   const a=index.getX(i+e)*3,b=index.getX(i+(e+1)%3)*3,ay=old[a+1],by=old[b+1];
   if(Math.abs(ay-y)<1e-6)max=Math.max(max,old[a+2]);
   if((ay<=y&&by>y)||(by<=y&&ay>y))max=Math.max(max,old[a+2]+(old[b+2]-old[a+2])*(y-ay)/(by-ay));
  }
  frontCache.set(y,max);return max;
 }
 function support(x,y,z){
  const sign=x<.05?-1:1;ray.set(new THREE.Vector3(sign*2,y,z),new THREE.Vector3(-sign,0,0));
  const h=ray.intersectObjects([upper,scene.getObjectByName('collar')],false)[0];
  return h&&h.point.x*sign>0?h.point.x:null;
 }
 let reshaped=0;
 for(let i=0;i<hp.count;i++){
  const x=old[i*3],y=old[i*3+1],z=old[i*3+2],front=frontAt(y);
  if(z<=-1.23||!Number.isFinite(front)||front<=-1.23)continue;
  const target=-.94+.20*smooth(.75,1.35,y)+.14*(1-smooth(.40,.70,y));
  const weight=THREE.MathUtils.clamp((z+1.23)/(front+1.23),0,1),nz=z+(target-front)*weight;
  const before=support(x,y,z),after=support(x,y,nz),sign=x<.05?-1:1;
  hp.setXYZ(i,after===null?x:after+sign*THREE.MathUtils.clamp(before===null?.010:sign*(x-before),.008,.016),y,nz);reshaped++;
 }
 hp.needsUpdate=true;heel.geometry.computeVertexNormals();heel.geometry.computeTangents();heel.geometry.computeBoundingBox();heel.geometry.computeBoundingSphere();
 // The partition is hidden beneath the existing facing/toe-overlay overlap.
 // Interpolate existing attributes at the exact cut: no color masks or cover mesh.
 const g=upper.geometry,p=g.attributes.position,n=g.attributes.normal,uv=g.attributes.uv,plane=.42;
 const rows=[[],[]],trim=[],backing=[];
 const vertex=i=>({p:new THREE.Vector3().fromBufferAttribute(p,i),n:new THREE.Vector3().fromBufferAttribute(n,i),uv:new THREE.Vector2().fromBufferAttribute(uv,i)});
 const mix=(a,b)=>{const t=(plane-a.p.z)/(b.p.z-a.p.z);return {p:a.p.clone().lerp(b.p,t).setZ(plane),n:a.n.clone().lerp(b.n,t).normalize(),uv:a.uv.clone().lerp(b.uv,t)}};
 function clip(poly,side){const out=[];for(let i=0;i<poly.length;i++){const a=poly[i],b=poly[(i+1)%poly.length],ai=side===0?a.p.z<=plane:a.p.z>=plane,bi=side===0?b.p.z<=plane:b.p.z>=plane;if(ai)out.push(a);if(ai!==bi)out.push(mix(a,b));}return out;}
 function horizontal(poly,above){const out=[];for(let i=0;i<poly.length;i++){const a=poly[i],b=poly[(i+1)%poly.length],ai=above?a.p.y>=1.20:a.p.y<=1.20,bi=above?b.p.y>=1.20:b.p.y<=1.20;if(ai)out.push(a);if(ai!==bi){const t=(1.20-a.p.y)/(b.p.y-a.p.y);out.push({p:a.p.clone().lerp(b.p,t).setY(1.20),n:a.n.clone().lerp(b.n,t).normalize(),uv:a.uv.clone().lerp(b.uv,t)});}}return out;}
 function facingClip(poly,above){const out=[],f=v=>v.p.y+.5*v.p.z-.80;for(let i=0;i<poly.length;i++){const a=poly[i],b=poly[(i+1)%poly.length],fa=f(a),fb=f(b),ai=above?fa>=0:fa<=0,bi=above?fb>=0:fb<=0;if(ai)out.push(a);if(ai!==bi){const t=fa/(fa-fb);out.push({p:a.p.clone().lerp(b.p,t),n:a.n.clone().lerp(b.n,t).normalize(),uv:a.uv.clone().lerp(b.uv,t)});}}return out;}
 function emit(poly,output){for(let k=1;k<poly.length-1;k++)output.push(poly[0],poly[k],poly[k+1]);}
 for(let i=0;i<g.index.count;i+=3){
  const tri=[0,1,2].map(k=>vertex(g.index.getX(i+k)));
  emit(clip(tri,1),rows[1]);
  const rear=clip(tri,0);emit(horizontal(rear,true),trim);
  const lower=horizontal(rear,false);
  emit(facingClip(lower,false),rows[0]);emit(facingClip(lower,true),backing);
 }
 function geometry(vertices){
  const out=new THREE.BufferGeometry(),positions=[],normals=[],uvs=[],indices=[],seen=new Map();
  for(const v of vertices){const values=[...v.p,...v.n,...v.uv],key=values.map(x=>Math.round(x*1e7)).join(',');let id=seen.get(key);if(id===undefined){id=positions.length/3;seen.set(key,id);positions.push(...v.p);normals.push(...v.n);uvs.push(...v.uv);}indices.push(id);}
  out.setAttribute('position',new THREE.Float32BufferAttribute(positions,3));out.setAttribute('normal',new THREE.Float32BufferAttribute(normals,3));out.setAttribute('uv',new THREE.Float32BufferAttribute(uvs,2));out.setIndex(indices);out.computeTangents();out.computeBoundingBox();out.computeBoundingSphere();return out;
 }
 upper.geometry=geometry(rows[0]);
 function append(mesh,vertices){
  const old=mesh.geometry,all=[];for(let i=0;i<old.index.count;i++){const id=old.index.getX(i);all.push({p:new THREE.Vector3().fromBufferAttribute(old.attributes.position,id),n:new THREE.Vector3().fromBufferAttribute(old.attributes.normal,id),uv:new THREE.Vector2().fromBufferAttribute(old.attributes.uv,id)});}mesh.geometry=geometry([...all,...vertices]);
 }
 append(scene.getObjectByName('collar'),trim);append(scene.getObjectByName('lace_facing'),backing);
 const toe=new THREE.Mesh(geometry(rows[1]),upper.material.clone());toe.name='toe_box';scene.add(toe);
 return {splitPlane:plane,sideTriangles:rows[0].length/3,toeTriangles:rows[1].length/3,collarRimTriangles:trim.length/3,laceBackingTriangles:backing.length/3,reshapedHeelVertices:reshaped,lining:'upper rim follows collar; eyelet backing follows facing; existing collar lining retained'};
};
