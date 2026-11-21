// Offline geometry preparation. Fit in physical panel coordinates, then conform
// the original closed accent to the underlying side surface. No runtime masking.
module.exports = function fitStreetAccent(THREE, scene) {
 const accent=scene.getObjectByName('side_accents').geometry;
 const panel=scene.getObjectByName('upper').geometry;
 const step=.006,y0=.25,z0=-1.4,ny=181,nz=321;
 const fields=[-1,1].map(sign=>({sign,depth:new Float64Array(ny*nz).fill(-Infinity),owner:new Array(ny*nz)}));
 function triangles(g){
  const p=g.attributes.position,a=[];
  for(let i=0;i<g.index.count;i+=3)a.push([0,1,2].map(k=>new THREE.Vector3().fromBufferAttribute(p,g.index.getX(i+k))));
  return a;
 }
 function at(tri,y,z){
  const [a,b,c]=tri,det=(b.z-c.z)*(a.y-c.y)+(c.y-b.y)*(a.z-c.z);
  if(Math.abs(det)<1e-10)return null;
  const u=((b.z-c.z)*(y-c.y)+(c.y-b.y)*(z-c.z))/det;
  const v=((c.z-a.z)*(y-c.y)+(a.y-c.y)*(z-c.z))/det,w=1-u-v;
  return u>=-1e-7&&v>=-1e-7&&w>=-1e-7 ? u*a.x+v*b.x+w*c.x : null;
 }
 for(const mesh of scene.children.filter(m=>m.name!=='side_accents'))for(const tri of triangles(mesh.geometry)){
  const loY=Math.max(0,Math.ceil((Math.min(...tri.map(p=>p.y))-y0)/step)),hiY=Math.min(ny-1,Math.floor((Math.max(...tri.map(p=>p.y))-y0)/step));
  const loZ=Math.max(0,Math.ceil((Math.min(...tri.map(p=>p.z))-z0)/step)),hiZ=Math.min(nz-1,Math.floor((Math.max(...tri.map(p=>p.z))-z0)/step));
  for(let iy=loY;iy<=hiY;iy++)for(let iz=loZ;iz<=hiZ;iz++){
   const x=at(tri,y0+iy*step,z0+iz*step);if(x===null)continue;
   const index=iy*nz+iz;
   for(const f of fields)if(x*f.sign>f.depth[index]){f.depth[index]=x*f.sign;f.owner[index]=mesh.name;}
  }
 }
 // Erode the visible upper mask in all directions, keeping a deliberate border.
 const radius=4;
 for(const f of fields){f.safe=new Uint8Array(ny*nz);for(let y=radius;y<ny-radius;y++)for(let z=radius;z<nz-radius;z++){
  let safe=true;
  for(let dy=-radius;dy<=radius&&safe;dy++)for(let dz=-radius;dz<=radius;dz++)if(dy*dy+dz*dz<=radius*radius&&f.owner[(y+dy)*nz+z+dz]!=='upper'){safe=false;break;}
  f.safe[y*nz+z]=safe?1:0;
 }}
 const samples=[[],[]];
 for(const tri of triangles(accent)){
  const side=tri[0].x<0?0:1;
  const n=Math.max(1,Math.ceil(Math.max(...tri.map((p,i)=>p.distanceTo(tri[(i+1)%3])))/.018));
  for(let i=0;i<=n;i++)for(let j=0;j<=n-i;j++)samples[side].push({y:tri[0].y+(tri[1].y-tri[0].y)*i/n+(tri[2].y-tri[0].y)*j/n,z:tri[0].z+(tri[1].z-tri[0].z)*i/n+(tri[2].z-tri[0].z)*j/n});
 }
 const cy=.675,cz=-.59;
 const inside=(f,y,z)=>{const iy=Math.round((y-y0)/step),iz=Math.round((z-z0)/step);return iy>=0&&iy<ny&&iz>=0&&iz<nz&&!!f.safe[iy*nz+iz]};
 let best=null;
 for(const sy of [.72,.8,.88,.96,1])for(const sz of [.48,.54,.6,.66,.72,.78,.84,.9])for(let dy=-.04;dy<=.1001;dy+=.02)for(let dz=.04;dz<=.3601;dz+=.02){
  const score=sy*sz-.12*Math.abs(sy-sz)-.05*(Math.abs(dy)+Math.abs(dz));if(best&&score<=best.score)continue;
  let valid=true;
  for(let side=0;side<2&&valid;side++)for(const p of samples[side])if(!inside(fields[side],cy+(p.y-cy)*sy+dy,cz+(p.z-cz)*sz+dz)){valid=false;break;}
  if(valid)best={sy,sz,dy,dz,score};
 }
 if(!best)throw Error('No accent fit inside the visible side panel with the required margin.');
 const panelTriangles=triangles(panel);
 function surfaceX(y,z,sign){let depth=-Infinity;for(const tri of panelTriangles){const x=at(tri,y,z);if(x!==null)depth=Math.max(depth,x*sign)}if(!Number.isFinite(depth))throw Error('Accent left the upper panel.');return depth*sign;}
 const p=accent.attributes.position,old=p.array.slice(),offsets=[];
 for(let i=0;i<p.count;i++){const sign=p.getX(i)<0?-1:1;offsets.push(sign*(p.getX(i)-surfaceX(p.getY(i),p.getZ(i),sign)));}
 const low=Math.min(...offsets),high=Math.max(...offsets);
 for(let i=0;i<p.count;i++){
  const sign=old[i*3]<0?-1:1,y=cy+(old[i*3+1]-cy)*best.sy+best.dy,z=cz+(old[i*3+2]-cz)*best.sz+best.dz;
  const relief=.002+.006*THREE.MathUtils.clamp((offsets[i]-low)/(high-low),0,1);
  p.setXYZ(i,surfaceX(y,z,sign)+sign*relief,y,z);
 }
 // Split shared long edges before reprojecting, so a straight triangle cannot
 // cut through the curved panel between otherwise correctly seated vertices.
 const uv=accent.attributes.uv,vertices=[];
 for(let i=0;i<p.count;i++)vertices.push({x:p.getX(i),y:p.getY(i),z:p.getZ(i),u:uv.getX(i),v:uv.getY(i),relief:.002+.006*THREE.MathUtils.clamp((offsets[i]-low)/(high-low),0,1)});
 let indices=Array.from(accent.index.array);
 for(let pass=0;pass<8;pass++){
  const edges=new Map(),key=(a,b)=>a<b?a+':'+b:b+':'+a;
  for(let i=0;i<indices.length;i+=3)for(let k=0;k<3;k++){
   const ai=indices[i+k],bi=indices[i+(k+1)%3],a=vertices[ai],b=vertices[bi],id=key(ai,bi);
   if(edges.has(id)||Math.hypot(a.y-b.y,a.z-b.z)<=.06)continue;
   const y=(a.y+b.y)/2,z=(a.z+b.z)/2,sign=a.x<0?-1:1,relief=(a.relief+b.relief)/2;
   edges.set(id,vertices.length);vertices.push({x:surfaceX(y,z,sign)+sign*relief,y,z,u:(a.u+b.u)/2,v:(a.v+b.v)/2,relief});
  }
  if(!edges.size)break;
  const next=[];
  for(let i=0;i<indices.length;i+=3){
   const v=indices.slice(i,i+3),m=v.map((a,k)=>edges.get(key(a,v[(k+1)%3]))),n=m.filter(x=>x!==undefined).length;
   if(n===0)next.push(...v);
   else if(n===1){const e=m.findIndex(x=>x!==undefined),a=v[e],b=v[(e+1)%3],c=v[(e+2)%3];next.push(a,m[e],c,m[e],b,c);}
   else if(n===2){const e=(m.findIndex(x=>x===undefined)+1)%3,a=v[e],b=v[(e+1)%3],c=v[(e+2)%3],ab=m[e],bc=m[(e+1)%3];next.push(b,bc,ab,a,ab,c,ab,bc,c);}
   else next.push(v[0],m[0],m[2],m[0],v[1],m[1],m[2],m[1],v[2],m[0],m[1],m[2]);
  }
  indices=next;
 }
 const fitted=new THREE.BufferGeometry();
 fitted.setAttribute('position',new THREE.Float32BufferAttribute(vertices.flatMap(v=>[v.x,v.y,v.z]),3));
 fitted.setAttribute('uv',new THREE.Float32BufferAttribute(vertices.flatMap(v=>[v.u,v.v]),2));
 fitted.setIndex(indices);fitted.computeVertexNormals();fitted.computeTangents();fitted.computeBoundingBox();fitted.computeBoundingSphere();
 scene.getObjectByName('side_accents').geometry=fitted;
 return {method:'panel-mask fit, adaptive subdivision and surface projection',...best,projectedMargin:.024,reliefRange:[.002,.008],samples:samples.map(s=>s.length),triangles:fitted.index.count/3};
};
