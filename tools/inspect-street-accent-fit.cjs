// Independent verification by raycasting actual triangles, not the preparation mask.
module.exports=function inspectAccent(THREE,scene){
 scene.updateMatrixWorld(true);
 const accent=scene.getObjectByName('side_accents').geometry,p=accent.attributes.position;
 const panels=scene.children.filter(m=>m.name!=='side_accents'),ray=new THREE.Raycaster();
 let samples=0,wrongPanel=0,minGap=Infinity,maxGap=-Infinity,marginFailures=0;
 const owners={};
 function hit(y,z,sign){ray.set(new THREE.Vector3(sign*2,y,z),new THREE.Vector3(-sign,0,0));return ray.intersectObjects(panels,false)[0];}
 for(let i=0;i<accent.index.count;i+=3){
  const v=[0,1,2].map(k=>new THREE.Vector3().fromBufferAttribute(p,accent.index.getX(i+k)));
  const n=Math.max(2,Math.ceil(Math.max(...v.map((a,k)=>a.distanceTo(v[(k+1)%3])))/.025));
  for(let a=0;a<=n;a++)for(let b=0;b<=n-a;b++){
   const point=v[0].clone().addScaledVector(v[1].clone().sub(v[0]),a/n).addScaledVector(v[2].clone().sub(v[0]),b/n),sign=point.x<0?-1:1;
   const h=hit(point.y,point.z,sign);samples++;owners[h?.object.name||'none']=(owners[h?.object.name||'none']||0)+1;
   if(h?.object.name!=='upper'){wrongPanel++;continue;}
   const gap=sign*(point.x-h.point.x);minGap=Math.min(minGap,gap);maxGap=Math.max(maxGap,gap);
  }
 }
 // Probe the entire vertex outline with a 1.6 mm projected border in eight directions.
 for(let i=0;i<p.count;i++)for(let j=0;j<8;j++){
  const angle=j*Math.PI/4,h=hit(p.getY(i)+Math.sin(angle)*.016,p.getZ(i)+Math.cos(angle)*.016,p.getX(i)<0?-1:1);
  if(h?.object.name!=='upper')marginFailures++;
 }
 return {samples,wrongPanel,owners,minGap,maxGap,marginFailures};
};
