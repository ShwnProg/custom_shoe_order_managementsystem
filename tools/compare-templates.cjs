const fs=require('node:fs/promises'),path=require('node:path');
const {startPhpServer}=require('./php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
const output='artifacts/street-composition';
(async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1366,height:900},deviceScaleFactor:1}),errors=[];
  page.on('pageerror',e=>errors.push(e.message));page.on('console',m=>{if(m.type()==='error')errors.push(m.text()+' '+m.location().url)});
  await page.emulateMedia({reducedMotion:'reduce'});await fs.mkdir(output,{recursive:true});
  const rows=[];
  for(const [id,slug] of [[101,'white-court'],[102,'veltra-street']]){
   await page.setViewportSize({width:1366,height:900});await page.goto(server.url+'/index.php?page=templates');
   const card=page.locator(`[data-template-id="${id}"]`);await card.locator('img').evaluate(img=>img.decode());
   await card.screenshot({path:`${output}/${slug}-card.png`});
   await card.getByRole('link',{name:'Customize',exact:true}).click();
   await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
   await page.screenshot({path:`${output}/${slug}-desktop.png`,fullPage:true});
   await page.setViewportSize({width:390,height:900});
   await page.screenshot({path:`${output}/${slug}-mobile.png`,fullPage:true});
   await page.goto(server.url+'/index.php?page=templates');
   const captures=await page.evaluate(async id=>{
    const {getTemplate}=await import('/src/js/studio/data.js'),{createViewer}=await import('/src/js/studio/viewer.js'),{defaultDesign,selectOption}=await import('/src/js/studio/state.js');
    document.body.replaceChildren();const holder=document.createElement('div');holder.style.cssText='width:640px;height:480px';document.body.append(holder);
    const t=getTemplate(id),v=await createViewer(holder,t);let c=defaultDesign(id);await v.apply(c);
    v.preset('side');const side=v.capture({view:'current',width:640,height:480,format:'image/png'});
    const inspectionState=v.viewState();const productFromSide=v.capture({view:'default',width:640,height:480});v.reset();const productFromDefault=v.capture({view:'default',width:640,height:480});
    const visibility=v.pairVisibility();
    for(const part of t.components)if(part.fabric)c=selectOption(c,part.id,'color',part.id*1000+109);
    await v.apply(c);const recolored=v.capture({view:'default',width:640,height:480,format:'image/png'});
    c=selectOption(c,t.components[0].id,'finish',t.components[0].id*1000+203);
    c=selectOption(c,t.components[0].id,'pattern',t.components[0].id*1000+302);await v.apply(c);
    const pattern=v.capture({view:'default',width:640,height:480,format:'image/png'});
    v.dispose();holder.remove();return {side,recolored,pattern,visibility,canonicalEqual:productFromSide===productFromDefault,inspectionState};
   },id);
   for(const key of ['side','recolored','pattern'])await fs.writeFile(`${output}/${slug}-${key}.png`,Buffer.from(captures[key].split(',')[1],'base64'));
   rows.push({id,slug,visibility:captures.visibility,canonicalEqual:captures.canonicalEqual});
  }
  await page.setViewportSize({width:1200,height:1000});
  await page.setContent('<!doctype html><html><head><link rel="icon" href="data:,"></head><body></body></html>');
  const assets={};for(const slug of ['white-court','veltra-street'])for(const view of ['card','desktop','mobile','side','recolored','pattern'])assets[`${slug}-${view}`]='data:image/png;base64,'+(await fs.readFile(`${output}/${slug}-${view}.png`)).toString('base64');
  await page.evaluate(async assets=>{
   document.body.style.cssText='margin:0;background:#fff;font:16px Arial;color:#191919';
   const header=document.createElement('h1');header.textContent='VELTRA · Court / Street comparison';header.style.cssText='font-size:22px;margin:24px';document.body.append(header);
   const grid=document.createElement('div');grid.style.cssText='display:grid;grid-template-columns:repeat(2,600px)';document.body.append(grid);
   for(const [view,label] of [['card','Template card'],['desktop','Desktop editor · 1366 × 900'],['mobile','Mobile editor · 390 × 900'],['side','Side inspection · 640 × 480'],['recolored','Sand recolor · 640 × 480'],['pattern','Canvas + pinstripe · 640 × 480']])for(const [slug,name]of [['white-court','Court'],['veltra-street','Street']]){
    const cell=document.createElement('section');cell.style.cssText='border:1px solid #ddd;padding:14px;box-sizing:border-box;text-align:center';
    const h=document.createElement('h2');h.textContent=name+' — '+label;h.style.cssText='font-size:15px;text-align:left;margin:0 0 12px';
    const img=document.createElement('img');img.src=assets[slug+'-'+view];await img.decode();img.style.cssText='display:block;margin:auto;max-width:100%;height:auto;width:'+(view==='mobile'?300:view==='card'?360:570)+'px';
    cell.append(h,img);grid.append(cell);
   }
  },assets);
  await page.screenshot({path:`${output}/comparison.png`,fullPage:true});
  await fs.writeFile(`${output}/verification.json`,JSON.stringify({rows,errors},null,2));console.log(JSON.stringify({rows,errors}));
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
