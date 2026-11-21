const fs=require('node:fs/promises'),path=require('node:path');
const {startPhpServer}=require('./php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
(async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1200,height:860},deviceScaleFactor:1});
  await page.emulateMedia({reducedMotion:'reduce'});await page.goto(server.url+'/index.php?page=templates');
  await fs.mkdir('artifacts/street-composition',{recursive:true});
  const variants=[
   {label:'Court reference',id:101},
   {label:'Street before refinement',id:102,pair:{gapRatio:.32,staggerRatio:-.065,toeOut:.045},view:[-.85,1.15,2.8],fov:36},
   {label:'A · Parallel, compact, 28° lens',id:102,pair:{gapRatio:.12,staggerRatio:.025,toeOut:0},view:[-1.2,1.15,2.8],fov:28},
   {label:'B · Parallel, gentle stagger, 24° lens',id:102,pair:{gapRatio:.14,staggerRatio:.045,toeOut:0},view:[-1.35,1.2,2.8],fov:24},
   {label:'C · Close parallel pair, 26° lens',id:102,pair:{gapRatio:.08,staggerRatio:.035,toeOut:0},view:[-1.1,1.15,2.8],fov:26},
   {label:'D · Nearly aligned pair, 28° lens',id:102,pair:{gapRatio:.13,staggerRatio:0,toeOut:0},view:[-1.1,1.15,2.8],fov:28},
  ];
  await page.evaluate(async variants=>{
   const {getTemplate}=await import('/src/js/studio/data.js'),{createViewer}=await import('/src/js/studio/viewer.js'),{defaultDesign}=await import('/src/js/studio/state.js');
   document.body.replaceChildren();document.body.style.cssText='margin:0;background:white;font:15px Arial';
   const grid=document.createElement('div');grid.style.cssText='display:grid;grid-template-columns:repeat(3,400px)';document.body.append(grid);
   for(const item of variants){
    const section=document.createElement('section');section.style.cssText='border:1px solid #ddd;box-sizing:border-box';
    const label=document.createElement('div');label.textContent=item.label;label.style.cssText='padding:12px;font-weight:bold';
    const holder=document.createElement('div');holder.style.cssText='width:398px;height:365px';section.append(label,holder);grid.append(section);
    const t=structuredClone(getTemplate(item.id));
    if(item.pair)t.presentation={...t.presentation,pair:item.pair,defaultView:item.view,fieldOfView:item.fov};
    const viewer=await createViewer(holder,t);await viewer.apply(defaultDesign(item.id));
    const img=document.createElement('img');img.width=398;img.height=365;img.src=viewer.capture();
    // Retain the exact live composition, without the old square-preview camera.
    img.src=holder.querySelector('canvas').toDataURL('image/png');await img.decode();viewer.dispose();holder.replaceChildren(img);
   }
  },variants);
  await page.screenshot({path:'artifacts/street-composition/candidates.png',fullPage:true});
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
