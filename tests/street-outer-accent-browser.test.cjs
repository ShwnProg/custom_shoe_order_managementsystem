const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path');
const {startPhpServer}=require('../tools/php-server.cjs'),{chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('outer accents on each foot select 2211; former medial locations hit plain side panels; color changes preserve other parts and camera',{timeout:120000},async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});const page=await browser.newPage({viewport:{width:1000,height:750}}),errors=[];page.on('pageerror',e=>errors.push(e.message));await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&mode=new');await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.locator('.workspace-part-picker summary').click();await page.locator('[data-part-id="2211"]').click();assert.equal(await page.locator('.workspace-part-title h1').innerText(),'Outer side accents');assert.equal(await page.locator('.workspace-part-help').innerText(),'Changes the outer accent on both shoes. Inner sides stay plain.');
  await page.goto(server.url+'/index.php?page=templates');
  const result=await page.evaluate(async()=>{
   const THREE=await import('/src/vendor/three/build/three.module.js'),{GLTFLoader}=await import('/src/vendor/three/addons/loaders/GLTFLoader.js'),{getTemplate}=await import('/src/js/studio/data.js'),{defaultDesign,selectOption}=await import('/src/js/studio/state.js'),{createViewer}=await import('/src/js/studio/viewer.js'),{createShoePair}=await import('/src/js/studio/pair.js'),{resolvePresentation}=await import('/src/js/studio/presentation.js'),{priceDesign}=await import('/src/js/studio/pricing.js');
   document.body.replaceChildren();document.body.style.margin='0';const host=document.createElement('div');host.style.cssText='width:1000px;height:750px';document.body.append(host);
   const original=getTemplate(102),t={...original,presentation:{...original.presentation,views:{...original.presentation.views,'right-outer':[-4,.2,.01],'left-outer':[4,.2,.01]}}},config=defaultDesign(102);
   window.outerClicks=[];const v=await createViewer(host,t,{onPartSelect:id=>outerClicks.push(id)});window.outerViewer=v;await v.apply(config);const before=v.inspect(),camera=v.viewState().position,next=selectOption(config,2211,'color',2211115);await v.apply(next);const after=v.inspect(),afterCamera=v.viewState().position;
   const pair=createShoePair((await new GLTFLoader().loadAsync(t.model)).scene,t.components,t.presentation.pair),old=(await new GLTFLoader().loadAsync('/assets/models/veltra-street-v6.glb')).scene.getObjectByName('side_accents').geometry;
   const points=[],medial=[];
   for(const foot of ['right','left']){
    v.preset(foot+'-outer');const state=v.viewState(),cam=new THREE.PerspectiveCamera(resolvePresentation(t).fieldOfView,1000/750,.05,100);cam.position.fromArray(state.position);cam.lookAt(new THREE.Vector3().fromArray(state.target));cam.updateMatrixWorld();
    const mesh=pair.components.get(2211)[foot],g=mesh.geometry,ray=new THREE.Raycaster();let found;
    for(let i=0;i<g.index.count&&!found;i+=3){const point=new THREE.Vector3();for(let k=0;k<3;k++)point.add(new THREE.Vector3().fromBufferAttribute(g.attributes.position,g.index.getX(i+k)));point.multiplyScalar(1/3).applyMatrix4(mesh.matrixWorld).project(cam);if(Math.abs(point.x)>.9||Math.abs(point.y)>.9)continue;ray.setFromCamera(new THREE.Vector2(point.x,point.y),cam);const h=ray.intersectObjects(pair.pickMeshes,false)[0];if(h?.object.userData.componentId===2211&&h.object.userData.foot===foot)found={foot,x:(point.x+1)*500,y:(1-point.y)*375};}
    if(!found)throw Error('No clickable outer accent for '+foot);points.push(found);
    let point;
    for(let i=0;i<old.index.count&&!point;i+=3)if([0,1,2].every(k=>old.attributes.position.getX(old.index.getX(i+k))>0)){point=new THREE.Vector3();for(let k=0;k<3;k++)point.add(new THREE.Vector3().fromBufferAttribute(old.attributes.position,old.index.getX(i+k)));point.multiplyScalar(1/3);}
    if(foot==='left')point.x=-point.x;point=pair.feet[foot].localToWorld(point);const sign=foot==='right'?1:-1;ray.set(point.clone().add(new THREE.Vector3(sign*.04,0,0)),new THREE.Vector3(-sign,0,0));const h=ray.intersectObjects(pair.pickMeshes,false)[0];medial.push({foot,id:h?.object.userData.componentId,hitFoot:h?.object.userData.foot});
   }
   return {before,after,camera,afterCamera,points,medial,price:priceDesign(config),afterPrice:priceDesign(next)};
  });
  for(const foot of result.points){await page.evaluate(f=>outerViewer.preset(f+'-outer'),foot.foot);await page.mouse.click(foot.x,foot.y);assert.equal(await page.evaluate(()=>outerClicks.at(-1)),2211);}
  assert(result.medial.every(m=>m.id===2201&&m.foot===m.hitFoot),'old medial accent area is now plain side-panel geometry');assert.deepEqual(result.price,result.afterPrice);assert(result.camera.every((x,i)=>Math.abs(x-result.afterCamera[i])<1e-7));
  for(const p of result.after){assert.equal(p.feet[0].color,p.feet[1].color);if(p.componentId!==2211)assert.equal(p.color,result.before.find(b=>b.componentId===p.componentId).color);else assert.equal(p.color,'b92b35');}
  await page.evaluate(()=>outerViewer.dispose());assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close()}
});
