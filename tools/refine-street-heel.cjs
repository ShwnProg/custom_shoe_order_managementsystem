// The old badge covered intersections between the existing heel shell and upper.
// Seat that same shell just outside the upper; keep its thickness and topology.
module.exports=function refineHeel(THREE,scene){
 const g=scene.getObjectByName('heel').geometry,p=g.attributes.position;
 let moved=0;
 for(let i=0;i<p.count;i++){
  const z=p.getZ(i),t=THREE.MathUtils.clamp((-z-1.05)/.15,0,1),offset=.005*t*t*(3-2*t);
  if(offset>0){p.setZ(i,z-offset);moved++;}
 }
 p.needsUpdate=true;g.computeVertexNormals();g.computeTangents();g.computeBoundingBox();g.computeBoundingSphere();
 return {movedVertices:moved,maxRearOffset:.005,method:'feathered outward seating of existing heel shell'};
};
