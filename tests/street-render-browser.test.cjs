const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path'),fs=require('node:fs/promises');
const {startPhpServer}=require('../tools/php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('Street renders both feet, changes every mapped part, restores originals and fits all camera presets on mobile and desktop',{timeout:120000},async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',headless:true,args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1000,height:750}}),errors=[];
  page.on('pageerror',e=>errors.push(e.message));page.on('console',m=>{if(m.type()==='error'&&/THREE|WebGL|shader|GL_INVALID/.test(m.text()))errors.push(m.text())});
  page.on('response',r=>{if(r.status()>=400&&/assets\//.test(r.url()))errors.push(r.status()+' '+r.url())});
  await page.emulateMedia({reducedMotion:'reduce'});await page.goto(server.url+'/index.php?page=templates');
  const result=await page.evaluate(async()=>{
   const {getTemplate}=await import('/src/js/studio/data.js'),{defaultDesign,selectOption}=await import('/src/js/studio/state.js'),{createViewer}=await import('/src/js/studio/viewer.js');
   document.body.replaceChildren();document.body.style.margin='0';const holder=document.createElement('div');holder.style.cssText='width:1000px;height:750px';document.body.append(holder);
   window.selectedParts=[];
   const template=getTemplate(102),config=defaultDesign(102),v=await createViewer(holder,template,{onPartSelect:id=>window.selectedParts.push(id)});window.reviewViewer=v;
   await v.apply(config);const original=v.inspect(),defaultPreview=v.capture();
   const changes=[];
   for(const c of template.components.filter(c=>!c.retired)){
    let next=selectOption(config,c.id,'color',c.id*1000+115);next=selectOption(next,c.id,'finish',c.id*1000+202);
    if(c.fabric){next=selectOption(next,c.id,'finish',c.id*1000+203);next=selectOption(next,c.id,'pattern',c.id*1000+302)}
    const position=v.viewState().position;await v.apply(next);changes.push({id:c.id,parts:v.inspect(),position,afterPosition:v.viewState().position});
   }
   await v.apply(config);const restored=v.inspect();
   const appearances=[];
   for(const finish of [201,202,203,204])for(const pattern of [301,302,303]){
    let next=selectOption(config,2201,'finish',2201000+finish);next=selectOption(next,2201,'pattern',2201000+pattern);await v.apply(next);
    appearances.push(v.capture());
   }
   await v.apply(config);const frames=[],canonicalChecks=[];
   for(const [width,height] of [[1000,750],[1366,413],[390,414],[320,310],[667,280]]){
    holder.style.width=width+'px';holder.style.height=height+'px';await new Promise(requestAnimationFrame);await new Promise(requestAnimationFrame);
    const canonical=v.capture();
    for(const view of ['default','front','side','outer','inner','rear','top','bottom']){
      v.preset(view);frames.push({width,view,...v.viewState().projectedBounds,visibility:v.pairVisibility()});
      const before=v.viewState(),preview=v.capture(),after=v.viewState();
      canonicalChecks.push({width,view,samePreview:preview===canonical,sameOrbit:JSON.stringify(before)===JSON.stringify(after)});
    }
   }
   holder.style.width='1000px';holder.style.height='750px';await new Promise(requestAnimationFrame);await new Promise(requestAnimationFrame);v.reset();
   const THREE=await import('/src/vendor/three/build/three.module.js'),{GLTFLoader}=await import('/src/vendor/three/addons/loaders/GLTFLoader.js'),{createShoePair}=await import('/src/js/studio/pair.js');
   const pair=createShoePair((await new GLTFLoader().loadAsync(template.model)).scene,template.components,template.presentation?.pair),state=v.viewState();
   const {resolvePresentation}=await import('/src/js/studio/presentation.js');
   const camera=new THREE.PerspectiveCamera(resolvePresentation(template).fieldOfView,1000/750,.05,100);camera.position.fromArray(state.position);camera.lookAt(new THREE.Vector3().fromArray(state.target));camera.updateMatrixWorld();
   const points=[];
   for(const foot of ['right','left']){
    const mesh=pair.components.get(2201)[foot],geometry=mesh.geometry,ray=new THREE.Raycaster();let found;
    for(let i=0;i<geometry.index.count&&!found;i+=90){
     const point=new THREE.Vector3();for(let k=0;k<3;k++)point.add(new THREE.Vector3().fromBufferAttribute(geometry.attributes.position,geometry.index.getX(i+k)));
     point.multiplyScalar(1/3).applyMatrix4(mesh.matrixWorld).project(camera);
     if(Math.abs(point.x)>.8||Math.abs(point.y)>.8)continue;
     ray.setFromCamera(new THREE.Vector2(point.x,point.y),camera);const hit=ray.intersectObjects(pair.pickMeshes,false)[0];
     if(hit?.object.userData.foot===foot)found={foot,id:hit.object.userData.componentId,x:(point.x+1)*500,y:(1-point.y)*375};
    }
    if(!found)throw Error('No visible click target for '+foot);points.push(found);
   }
   const beforeFocus=v.viewState().position;v.focusPart(2201,{fromPointer:true});const pointerFocus=v.viewState().position;
   v.focusPart(2201);const visibleFocus=v.viewState().position;
   return {original,restored,changes,frames,defaultPreview,appearances,points,beforeFocus,pointerFocus,visibleFocus,canonicalChecks};
  });
  assert.equal(result.original.length,10);
  for(const part of result.original){assert.equal(part.feet.length,2);assert.equal(part.feet[0].materialUUID,part.feet[1].materialUUID);assert(part.feet.every(f=>f.worldDeterminant>0))}
  for(const change of result.changes){
   assert(change.position.every((value,i)=>Math.abs(value-change.afterPosition[i])<1e-7),'option changes preserve the current view');
   for(const part of change.parts){assert.equal(part.feet[0].color,part.feet[1].color);if(part.componentId===change.id)assert.notEqual(part.color,result.original.find(p=>p.componentId===change.id).color);else assert.equal(part.color,result.original.find(p=>p.componentId===part.componentId).color)}
  }
  for(let i=0;i<10;i++){assert.equal(result.original[i].color,result.restored[i].color);assert.equal(result.original[i].roughness,result.restored[i].roughness)}
  for(const b of result.frames){
   assert(b.minX>=-.91&&b.maxX<=.91&&b.minY>=-.91&&b.maxY<=.91,JSON.stringify(b));
   for(const foot of Object.values(b.visibility))assert(foot.visibleFraction>=.6 && foot.pixels>100,'both feet remain distinguishable: '+JSON.stringify(b));
  }
  assert(result.beforeFocus.every((value,i)=>Math.abs(value-result.pointerFocus[i])<1e-7));
  assert(result.beforeFocus.every((value,i)=>Math.abs(value-result.visibleFocus[i])<1e-7));
  assert(result.canonicalChecks.every(row=>row.samePreview && row.sameOrbit),'inspection cannot change canonical previews or the live orbit while capturing');
  assert(new Set(result.appearances).size>=10,'materials and patterns create distinct rendered previews');
  for(const point of result.points){await page.mouse.click(point.x,point.y);assert.equal(await page.evaluate(()=>selectedParts.at(-1)),point.id,'click selects the correct part on the '+point.foot+' foot')}
  await fs.mkdir('artifacts/street-review',{recursive:true});
  await fs.writeFile('artifacts/street-review/street-default.jpg',Buffer.from(result.defaultPreview.split(',')[1],'base64'));
  await page.locator('canvas').screenshot({path:'artifacts/street-review/street-pair.png'});
  await page.evaluate(()=>reviewViewer.preset('rear'));await page.locator('canvas').screenshot({path:'artifacts/street-review/street-rear.png'});
  await page.evaluate(async()=>{const {defaultDesign,selectOption}=await import('/src/js/studio/state.js');let c=defaultDesign(102);for(const s of c.selections)c=selectOption(c,s.componentId,'color',s.componentId*1000+104);await reviewViewer.apply(c);reviewViewer.reset()});
  await page.locator('canvas').screenshot({path:'artifacts/street-review/street-forest.png'});
  await page.emulateMedia({reducedMotion:'no-preference'});
  const motion=await page.evaluate(async()=>{
    const {defaultDesign,selectOption}=await import('/src/js/studio/state.js');
    const bounds=[];reviewViewer.preset('rear');
    for(let i=0;i<90;i++){await new Promise(requestAnimationFrame);bounds.push(reviewViewer.viewState().projectedBounds)}
    reviewViewer.preset('side');for(let i=0;i<5;i++)await new Promise(requestAnimationFrame);
    const before=reviewViewer.viewState().position;
    await reviewViewer.apply(selectOption(defaultDesign(102),2201,'color',2201109));
    for(let i=0;i<15;i++)await new Promise(requestAnimationFrame);
    const after=reviewViewer.viewState().position;
    return {bounds,before,after};
  });
  assert(motion.before.every((value,i)=>Math.abs(value-motion.after[i])<1e-7),'a new color stops a pending automatic movement at the current view');
  for(const b of motion.bounds)assert(b.minX>=-.93&&b.maxX<=.93&&b.minY>=-.93&&b.maxY<=.93,'smooth transition keeps the pair framed');
  await page.evaluate(()=>reviewViewer.dispose());assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close()}
});
