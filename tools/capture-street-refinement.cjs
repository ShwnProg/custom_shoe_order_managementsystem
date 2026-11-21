const fs=require('node:fs/promises'),path=require('node:path');
const {startPhpServer}=require('./php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
(async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1100,height:800}});
  const errors=[];page.on('console',m=>{if(m.type()==='error')errors.push(m.text())});page.on('pageerror',e=>errors.push(e.message));
  await fs.mkdir('artifacts/street-refinement',{recursive:true});await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(server.url+'/index.php?page=templates');
  await page.evaluate(async()=>{
   document.body.replaceChildren();document.body.style.margin='0';const holder=document.createElement('div');holder.style.cssText='width:1100px;height:800px';document.body.append(holder);
   const {getTemplate}=await import('/src/js/studio/data.js'),{createViewer}=await import('/src/js/studio/viewer.js'),{defaultDesign}=await import('/src/js/studio/state.js');
   window.streetViewer=await createViewer(holder,getTemplate(102));await streetViewer.apply(defaultDesign(102));
  });
  const metrics={};
  for(const view of ['default','side','inner','front','rear','top','bottom']){
   metrics[view]=await page.evaluate(view=>{streetViewer.preset(view);return {visibility:streetViewer.pairVisibility(),frame:streetViewer.viewState().projectedBounds}},view);
   await page.locator('canvas').screenshot({path:`artifacts/street-refinement/${view}.png`});
  }
  await page.evaluate(async()=>{
   const {defaultDesign,selectOption}=await import('/src/js/studio/state.js');let c=defaultDesign(102);c=selectOption(c,2201,'color',2201109);c=selectOption(c,2201,'finish',2201203);c=selectOption(c,2201,'pattern',2201302);await streetViewer.apply(c);streetViewer.reset();
  });
  await page.locator('canvas').screenshot({path:'artifacts/street-refinement/pinstripe.png'});
  await page.evaluate(async()=>{const {defaultDesign,selectOption}=await import('/src/js/studio/state.js');let c=defaultDesign(102);c=selectOption(c,2201,'color',2201104);c=selectOption(c,2201,'finish',2201204);c=selectOption(c,2201,'pattern',2201303);await streetViewer.apply(c)});
  await page.locator('canvas').screenshot({path:'artifacts/street-refinement/microcheck.png'});
  await page.evaluate(()=>streetViewer.dispose());
  await page.setViewportSize({width:390,height:844});await page.goto(server.url+'/index.php?page=customize&template=veltra-street');
  await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.screenshot({path:'artifacts/street-refinement/mobile.png',fullPage:true});
  await page.locator('[data-option-id="2201109"]').click();
  await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.getByRole('tab',{name:'Pattern',exact:true}).click();await page.locator('[data-option-id="2201302"]').click();
  await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.screenshot({path:'artifacts/street-refinement/mobile-pattern.png',fullPage:true});
  await page.setViewportSize({width:1366,height:900});
  await page.screenshot({path:'artifacts/street-refinement/desktop-editor.png',fullPage:true});
  console.log(JSON.stringify({metrics,errors}));await fs.writeFile('artifacts/street-refinement/metrics.json',JSON.stringify({metrics,errors},null,2));
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
