const path=require('node:path'),fs=require('node:fs/promises');
const {startPhpServer}=require('./php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
(async()=>{
 const phase=process.argv[2]||'after',dir='artifacts/handedness-review';await fs.mkdir(dir,{recursive:true});
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1200,height:1000}});await page.emulateMedia({reducedMotion:'reduce'});
  const errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('console',m=>{if(m.type()==='error')errors.push(m.text())});
  await page.goto(server.url+'/index.php?page=templates');
  const assets=await page.evaluate(async()=>{
   const THREE=await import('/src/vendor/three/build/three.module.js'),{GLTFLoader}=await import('/src/vendor/three/addons/loaders/GLTFLoader.js');
   const {createViewer}=await import('/src/js/studio/viewer.js'),{getTemplate}=await import('/src/js/studio/data.js'),{defaultDesign}=await import('/src/js/studio/state.js');
   const {createShoePair}=await import('/src/js/studio/pair.js'),{resolvePresentation}=await import('/src/js/studio/presentation.js'),{studioEnvironment}=await import('/src/js/studio/surfaces.js');
   document.body.replaceChildren();document.body.style.margin='0';const holder=document.createElement('div');holder.style.cssText='width:600px;height:500px';document.body.append(holder);
   const assets={};
   for(const id of [101,102]){
    const original=getTemplate(id),t=structuredClone(original);
    t.presentation={...t.presentation,fieldOfView:28,framing:{editorFill:.82,previewFill:.82},views:{top:[0,1,.04],front:[0,.15,3],rear:[0,.15,-3],bottom:[0,-1,.05]}};
    const v=await createViewer(holder,t);await v.apply(defaultDesign(id));
    for(const view of ['top','front','rear','bottom']){v.preset(view);assets[id+'-'+view]=v.capture({view:'current',width:600,height:500,format:'image/png'})}
    v.dispose();
    const product=await createViewer(holder,original);await product.apply(defaultDesign(id));assets[id+'-card']=product.capture({view:'default',purpose:'card',width:600,height:450,format:'image/png'});product.dispose();
   }
   // Diagnostic individual feet use the actual paired geometry and original
   // material factors, without modifying application labels or transforms.
   const t=getTemplate(102),gltf=await new GLTFLoader().loadAsync(t.model),pair=createShoePair(gltf.scene,t.components,resolvePresentation(t).pair);
   const renderer=new THREE.WebGLRenderer({antialias:true,preserveDrawingBuffer:true});renderer.setSize(600,500);renderer.outputColorSpace=THREE.SRGBColorSpace;renderer.toneMapping=THREE.ACESFilmicToneMapping;renderer.toneMappingExposure=1.16;
   const scene=new THREE.Scene();scene.background=new THREE.Color('#f6f6f5');const env=studioEnvironment(renderer);scene.environment=env.texture;scene.environmentIntensity=.45;
   scene.add(new THREE.HemisphereLight(0xffffff,0xc4c4c4,2.5));const light=new THREE.DirectionalLight(0xffffff,2.5);light.position.set(3,6,4);scene.add(light);scene.add(pair.group);
   const camera=new THREE.PerspectiveCamera(28,600/500,.01,100);
   const single=(object,key)=>{
    const box=new THREE.Box3().setFromObject(object),center=box.getCenter(new THREE.Vector3()),size=box.getSize(new THREE.Vector3());
    const d=Math.max(size.z,size.x/camera.aspect)/(2*Math.tan(THREE.MathUtils.degToRad(14)))*1.15;
    camera.position.copy(center).add(new THREE.Vector3(0,1,.04).normalize().multiplyScalar(d));camera.lookAt(center);renderer.render(scene,camera);assets[key]=renderer.domElement.toDataURL('image/png');
   };
   for(const foot of ['right','left']){pair.feet.right.visible=foot==='right';pair.feet.left.visible=foot==='left';single(pair.feet[foot],'street-'+foot)}
   scene.remove(pair.group);
   const source=(await new GLTFLoader().loadAsync('/tools/model-sources/stylized-sneaker.glb')).scene;
   source.rotation.y=Math.PI/2;source.updateMatrixWorld(true);let box=new THREE.Box3().setFromObject(source);source.scale.setScalar(3/box.getSize(new THREE.Vector3()).z);source.updateMatrixWorld(true);box=new THREE.Box3().setFromObject(source);const center=box.getCenter(new THREE.Vector3());source.position.set(-center.x,-box.min.y,-center.z);scene.add(source);source.updateMatrixWorld(true);single(source,'source-original');
   source.visible=false;const prepared=gltf.scene;scene.add(prepared);prepared.updateMatrixWorld(true);single(prepared,'source-prepared');
   renderer.dispose();env.dispose();holder.remove();return assets;
  });
  for(const [key,image] of Object.entries(assets))await fs.writeFile(`${dir}/${phase}-${key}.png`,Buffer.from(image.split(',')[1],'base64'));
  await page.setViewportSize({width:1200,height:1000});await page.setContent('<!doctype html><html><head><link rel="icon" href="data:,"></head><body></body></html>');
  await page.evaluate(async ({assets,phase})=>{
   document.body.style.cssText='margin:0;font:16px Arial;background:#fff';const h=document.createElement('h1');h.textContent='Foot orientation review · '+phase;h.style.cssText='font-size:22px;margin:24px';document.body.append(h);const grid=document.createElement('div');grid.style.cssText='display:grid;grid-template-columns:600px 600px';document.body.append(grid);
   const rows=[['101-top','Court · neutral top'],['102-top','Street · same neutral top'],['street-left',phase==='before'?'Street · current left slot':'Street · Left Foot'],['street-right',phase==='before'?'Street · current right slot':'Street · Right Foot'],['101-front','Court · neutral front'],['102-front','Street · same neutral front'],['101-rear','Court · neutral rear'],['102-rear','Street · same neutral rear'],['101-bottom','Court · neutral underside'],['102-bottom','Street · same neutral underside'],['101-card','Court · normal product presentation'],['102-card','Street · normal product presentation'],['source-original','Street · supplied foot, normalized without reflection'],['source-prepared','Street · prepared source foot']];
   for(const [key,label] of rows){const cell=document.createElement('section');cell.style.cssText='border:1px solid #ddd;padding:12px;box-sizing:border-box';const title=document.createElement('h2');title.textContent=label;title.style.cssText='font-size:15px;margin:0 0 10px';const img=document.createElement('img');img.src=assets[key];await img.decode();img.style.cssText='display:block;width:574px;height:auto';cell.append(title,img);grid.append(cell)}
  },{assets,phase});
  await page.screenshot({path:`${dir}/${phase}-contact-sheet.png`,fullPage:true});console.log(JSON.stringify({phase,errors}));
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
