const fs=require('node:fs/promises'),path=require('node:path');
const {startPhpServer}=require('./php-server.cjs'),{chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
const output='artifacts/street-outer-accents';
(async()=>{
 const server=await startPhpServer();let browser;
 try{
  await fs.mkdir(output,{recursive:true});browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1366,height:900}}),errors=[];page.on('pageerror',e=>errors.push(e.message));await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&mode=new');await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.locator('.workspace-part-picker summary').click();await page.locator('[data-part-id="2211"]').click();await page.screenshot({path:output+'/editor-control.png',fullPage:true});
  await page.goto(server.url+'/index.php?page=templates');
  const result=await page.evaluate(async()=>{
   const {getTemplate,asset}=await import('/src/js/studio/data.js'),{defaultDesign,selectOption}=await import('/src/js/studio/state.js'),{applyColorTheme}=await import('/src/js/studio/themes.js'),{createViewer}=await import('/src/js/studio/viewer.js');
   const current=getTemplate(102),previous=(await (await fetch('/artifacts/street-outer-accents/before-catalog.json')).json()).templates.find(t=>t.id===102),shots=[],checks=[];
   document.body.replaceChildren();const host=document.createElement('div');host.style.cssText='width:800px;height:600px';document.body.append(host);
   const base=defaultDesign(102),red=selectOption(base,2211,'color',2211115),navy=applyColorTheme(base,'navy-gray');
   for(const stage of ['before','after']){
    const t={...(stage==='before'?previous:current),model:asset('assets/models/veltra-street-'+(stage==='before'?'v6':'v7')+'.glb'),presentation:{...current.presentation,views:{...current.presentation.views,'right-outer':[-4,.2,.01],'left-outer':[4,.2,.01],'rear-right':[-1.8,1.2,-2.5],'rear-left':[1.8,1.2,-2.5]}}};
    const v=await createViewer(host,t);
    for(const [design,config]of [['neutral',base],['red-accent',red],['navy',navy]]){
     await v.apply(config);checks.push({stage,design,parts:v.inspect().map(p=>({id:p.componentId,color:p.color,feet:p.feet.map(f=>({foot:f.foot,color:f.color}))}))});
     for(const view of ['default','outer','inner','front','rear','top','right-outer','left-outer','rear-right','rear-left']){v.preset(view);shots.push({stage,design,view,image:v.capture({view:'current',width:800,height:600,format:'image/png'})});}
    }
    v.dispose();host.replaceChildren();
   }
   return {shots,checks};
  });
  for(const s of result.shots)await fs.writeFile(`${output}/${s.stage}-${s.design}-${s.view}.png`,Buffer.from(s.image.split(',')[1],'base64'));
  async function sheet(file,title,shots){
   await page.setViewportSize({width:1200,height:1000});await page.setContent('<!doctype html><html><body></body></html>');
   await page.evaluate(async ({title,shots})=>{
    document.body.style.cssText='margin:0;background:white;color:#191919;font:14px Arial';const h=document.createElement('h1');h.textContent=title;h.style.cssText='font-size:22px;margin:24px';document.body.append(h);const grid=document.createElement('div');grid.style.cssText='display:grid;grid-template-columns:repeat(2,600px)';document.body.append(grid);
    for(const s of shots){const cell=document.createElement('section'),label=document.createElement('p'),img=document.createElement('img');cell.style.cssText='padding:12px;border:1px solid #ddd';label.textContent=s.stage.toUpperCase()+' / '+s.design+' / '+s.view;img.src=s.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell);}
   },{title,shots});await page.screenshot({path:output+'/'+file,fullPage:true});
  }
  const select=(design,views)=>views.flatMap(view=>['before','after'].map(stage=>result.shots.find(s=>s.stage===stage&&s.design===design&&s.view===view)));
  await sheet('before-after.png','Street — one outer accent per shoe',select('red-accent',['default','rear-right','rear-left','top']));
  await sheet('outer-sides.png','Anatomical outer sides — right foot (-X), left foot (+X)',select('red-accent',['right-outer','left-outer']));
  await sheet('all-views.png','Street outer-only accent — identical before/after views',['neutral','red-accent','navy'].flatMap(d=>select(d,['default','outer','inner','front','rear','top','right-outer','left-outer','rear-right','rear-left'])));
  await fs.writeFile(output+'/verification.json',JSON.stringify({errors,checks:result.checks},null,2));console.log(JSON.stringify({output,renders:result.shots.length,errors}));
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
