// Reproducible preparation: omit the lower accent and fit the retained side relief.
const fs = require('node:fs');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const load = p => import(pathToFileURL(path.resolve(p)));
global.ProgressEvent ??= class ProgressEvent { constructor(type, data) { Object.assign(this, {type}, data); } };
(async () => {
 const THREE = await load('src/vendor/three/build/three.module.js');
 const {GLTFLoader} = await load('src/vendor/three/addons/loaders/GLTFLoader.js');
 const mergeGeometries = geometries => {
   const result=new THREE.BufferGeometry(), indices=[];let offset=0;
   for(const name of ['position','normal','uv']) {
    const attrs=geometries.map(g=>g.getAttribute(name));
    const values=new Float32Array(attrs.reduce((n,a)=>n+a.array.length,0));let cursor=0;
    attrs.forEach(a=>{values.set(a.array,cursor);cursor+=a.array.length});
    result.setAttribute(name,new THREE.BufferAttribute(values,attrs[0].itemSize));
   }
   geometries.forEach(g=>{for(const index of g.index.array)indices.push(index+offset);offset+=g.attributes.position.count});
   result.setIndex(indices);return result;
 };
 const bytes=fs.readFileSync(process.argv[2] || 'tools/model-sources/stylized-sneaker.glb');
 const {scene:source}=await new GLTFLoader().parseAsync(bytes.buffer.slice(bytes.byteOffset,bytes.byteOffset+bytes.byteLength),'');
 source.rotation.y=Math.PI/2;source.updateMatrixWorld(true);
 let box=new THREE.Box3().setFromObject(source), size=box.getSize(new THREE.Vector3());
 source.scale.setScalar(3/size.z);source.updateMatrixWorld(true);
 box=new THREE.Box3().setFromObject(source);
 const center=box.getCenter(new THREE.Vector3());source.position.set(-center.x,-box.min.y,-center.z);source.updateMatrixWorld(true);
 const groups=[
  ['Upper body','upper',['corps008'],true,'side','The main continuous body, including the toe surface.'],
  ['Toe overlay','toe_overlay',['corps010'],true,'front','The independent wraparound toe panel.'],
  ['Collar panel','collar',['corps011'],true,'rear','The high collar and its interior change together.'],
  ['Tongue','tongue',['int004'],true,'top','The independent padded tongue.'],
  ['Heel overlay','heel',['arriere006'],true,'rear','The rear and side heel reinforcement.'],
  ['Ankle strap','ankle_strap',['arriere008','corps012'],true,'top','Both sections of the ankle strap change together.'],
  ['Laces','laces',['Plane004'],false,'top','The supplied lace geometry.'],
  ['Lace facing','lace_facing',['Cube004'],true,'top','The panels surrounding the lace holes.'],
  ['Sole','sole',['bas002'],false,'bottom','The sidewall and outsole are one continuous mesh and change together.'],
  ['Strap hardware','hardware',['int005','Circle002','Cube007','Plane005'],false,'top','The buckle, loop and small fastening details.'],
  // yk002 is the separate, small lower heel-side accent (176 triangles).
  // Keep yb002, the larger side accent, under the stable component ID 2211.
  ['Outer side accents','side_accents',['yb002'],false,'side','Changes the outer accent on both shoes. Inner sides stay plain.'],
  ['Heel badge','heel_badge',['DB002'],false,'rear','The supplied raised heel detail; no additional logos are offered.'],
 ];
 const scene=new THREE.Scene(); const components=[];
 for(const [i,[name,mesh,names,fabric,view,description]] of groups.entries()) {
   let material;
   const geometries=names.map(n=>{
    const original=source.getObjectByName(n); if(!original?.isMesh)throw Error('Missing source mesh '+n);
    material??=original.material.clone();
    const g=original.geometry.clone().applyMatrix4(original.matrixWorld);g.deleteAttribute('uv1');
    if(original.matrixWorld.determinant()<0) {
      const a=g.index;for(let i=0;i<a.count;i+=3){const b=a.getX(i+1);a.setX(i+1,a.getX(i+2));a.setX(i+2,b)}
    }
    // After toe-forward normalization the supplied sole has its medial arch on
    // +X, matching Court's right source foot. Do not reflect it here: runtime
    // pair generation performs the sole reflection needed for the left foot.
    return g;
   });
   const geometry=mergeGeometries(geometries);if(!geometry)throw Error('Cannot merge '+mesh);
   const retired=[2206,2210,2212].includes(2201+i);
   geometry.computeTangents();const part=new THREE.Mesh(geometry,material);part.name=mesh;
   if(!retired)scene.add(part);
   components.push({id:2201+i,name,mesh,sourceMeshes:names,fabric,view,description,triangles:retired?0:geometry.index.count/3,defaultColorOffset:100,originalHex:'#'+material.color.getHexString(),...(retired?{retired:true}: {})});
 }
 const heelRefinement=require('./refine-street-heel.cjs')(THREE,scene);
 const upperRefinement=require('./redesign-street-upper.cjs')(THREE,scene);
 require('./refine-street-heel.cjs')(THREE,scene);
 components.find(c=>c.id===2201).pricingGroup='street-upper';
 for(const id of [2203,2208])components.find(c=>c.id===id).triangles=scene.getObjectByName(components.find(c=>c.id===id).mesh).geometry.index.count/3;
 components.find(c=>c.id===2201).triangles=scene.getObjectByName('upper').geometry.index.count/3;
 components.push({id:2213,name:'Toe box',mesh:'toe_box',sourceMeshes:['corps008'],fabric:true,view:'front',description:'The toe surface beneath the toe overlay, on both shoes.',triangles:scene.getObjectByName('toe_box').geometry.index.count/3,defaultColorOffset:107,originalHex:'#'+scene.getObjectByName('toe_box').material.color.getHexString(),legacyParentId:2201,introducedUpperLayout:2,editorOrder:2,pricingGroup:'street-upper',materialProfile:{roughness:.72,metalness:0}});
 const accentFit=require('./fit-street-accent.cjs')(THREE,scene);
 const outerAccent=require('./keep-street-outer-accent.cjs')(THREE,scene);
 components.find(c=>c.id===2211).showDescription=true;
 components.find(c=>c.id===2211).triangles=scene.getObjectByName('side_accents').geometry.index.count/3;
 // These meshes have no textures, skins or animations. Write a compact, indexed
 // glTF 2.0 with only the required attributes and all original PBR factors.
 const g={asset:{version:'2.0',generator:'High-Top Sneaker preparation v4 - panel-fitted accent, native right foot',extras:{sourceFoot:'right',preparationReflections:0,accentFit}},scene:0,scenes:[{nodes:[]}],nodes:[],meshes:[],materials:[],accessors:[],bufferViews:[],buffers:[]};
 const buffers=[];let length=0;
 const add=(array,type,componentType,target)=>{
   const bytes=Buffer.from(array.buffer,array.byteOffset,array.byteLength);
   const view=g.bufferViews.push({buffer:0,byteOffset:length,byteLength:bytes.length,target})-1;
   const pad=Buffer.alloc((4-bytes.length%4)%4);buffers.push(bytes,pad);length+=bytes.length+pad.length;
   const accessor={bufferView:view,componentType,count:array.length/({SCALAR:1,VEC2:2,VEC3:3,VEC4:4}[type]),type};
   if(type==='VEC3'&&target===34962){accessor.min=[0,1,2].map(k=>{let v=Infinity;for(let i=k;i<array.length;i+=3)v=Math.min(v,array[i]);return v});accessor.max=[0,1,2].map(k=>{let v=-Infinity;for(let i=k;i<array.length;i+=3)v=Math.max(v,array[i]);return v})}
   return g.accessors.push(accessor)-1;
 };
 scene.children.forEach((part,i)=>{
   const attrs={};for(const [a,n,type] of [['position','POSITION','VEC3'],['normal','NORMAL','VEC3'],['uv','TEXCOORD_0','VEC2'],['tangent','TANGENT','VEC4']])attrs[n]=add(part.geometry.attributes[a].array,type,5126,34962);
   const index=part.geometry.index.array;
   g.meshes.push({name:part.name,primitives:[{attributes:attrs,indices:add(index,'SCALAR',index instanceof Uint16Array?5123:5125,34963),material:i}]});
   const m=part.material;g.materials.push({name:m.name,doubleSided:m.side===THREE.DoubleSide,pbrMetallicRoughness:{baseColorFactor:[...m.color.toArray(),m.opacity],metallicFactor:m.metalness,roughnessFactor:m.roughness}});
   g.nodes.push({name:part.name,mesh:i});g.scenes[0].nodes.push(i);
 });
 g.buffers.push({byteLength:length});let json=Buffer.from(JSON.stringify(g));json=Buffer.concat([json,Buffer.alloc((4-json.length%4)%4,32)]);
 const header=Buffer.alloc(20);header.writeUInt32LE(0x46546c67,0);header.writeUInt32LE(2,4);header.writeUInt32LE(28+json.length+length,8);header.writeUInt32LE(json.length,12);header.writeUInt32LE(0x4e4f534a,16);
 const binHeader=Buffer.alloc(8);binHeader.writeUInt32LE(length,0);binHeader.writeUInt32LE(0x004e4942,4);
 const result=Buffer.concat([header,json,binHeader,...buffers]);
 fs.writeFileSync('assets/models/veltra-street-v7.glb',result);
 const handedness={sourceFoot:'right',preparationReflections:0,oppositeFoot:'runtime X reflection',basis:'Medial sole arch on +X and heel-to-forefoot curvature agree with the normalized Court source; decorative marks are not used as anatomical evidence.'};
 const record={id:102,slug:'veltra-street',name:'High-Top Sneaker',configurationVersion:2,upperLayoutVersion:2,enabled:true,category:'Customizable High Top',description:'A clean high top with independent side panels and toe box, an open collar and a bold sole.',model:'assets/models/veltra-street-v7.glb',presentationVersion:'street-outer-accents-v10',preview:'assets/models/veltra-street-pair-preview.png',mapping:'assets/models/veltra-street-mapping.json',maxQuantity:5,replaceBaseColor:true,handedness,components};
 const catalogPath='assets/models/studio-catalog.json';
 const catalog=JSON.parse(fs.readFileSync(catalogPath,'utf8'));
 const index=catalog.templates.findIndex(t=>t.id===102);
 if(index<0)throw Error('Register Street with confirmed sizes and pricing before preparing it.');
 // Preserve configured defaults, physical material profiles and reviewed labels.
 for(const component of components){
  const configured=catalog.templates[index].components.find(c=>c.id===component.id);
  if(configured)for(const key of ['defaultColorOffset','materialProfile','name','description','editorOrder'])
   if(configured[key]!==undefined && !(component.id===2211 && key==='description'))component[key]=configured[key];
 }
 fs.writeFileSync('assets/models/veltra-street-mapping.json',JSON.stringify({templateId:102,configurationVersion:2,upperLayoutVersion:2,model:record.model,handedness,components},null,2)+'\n');
 // Preserve configured prices, sizes and availability when rebuilding geometry.
 catalog.templates[index]={...catalog.templates[index],...record,preview:catalog.templates[index].preview || record.preview};
 fs.writeFileSync(catalogPath,JSON.stringify(catalog,null,2)+'\n');
 console.log(JSON.stringify({bytes:result.byteLength,parts:components.length,triangles:components.reduce((n,c)=>n+c.triangles,0),accentFit,heelRefinement,outerAccent}));
})().catch(e=>{console.error(e);process.exitCode=1});
