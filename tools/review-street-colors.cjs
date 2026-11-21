const fs = require('node:fs/promises'), path = require('node:path');
const {startPhpServer} = require('./php-server.cjs');
const {chromium} = require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
const output = 'artifacts/street-colors';
(async () => {
 const server = await startPhpServer(); let browser;
 try {
  await fs.mkdir(output,{recursive:true});
  browser = await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page = await browser.newPage({viewport:{width:1366,height:900}}), errors=[];
  page.on('pageerror',e=>errors.push(e.message));
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(server.url+'/index.php?page=templates');
  await page.locator('[data-template-id="102"]').getByRole('link',{name:'Customize',exact:true}).click();
  await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.screenshot({path:output+'/desktop-editor.png',fullPage:true});
  await page.getByText('Color Themes',{exact:true}).click();
  await page.screenshot({path:output+'/desktop-themes.png',fullPage:true});
  await page.setViewportSize({width:390,height:900});
  await page.screenshot({path:output+'/mobile-themes.png',fullPage:true});
  await page.getByText('Color Themes',{exact:true}).click();
  await page.screenshot({path:output+'/mobile-editor.png',fullPage:true});
  await page.setViewportSize({width:1366,height:900});
  const result = await page.evaluate(async () => {
   const {getTemplate}=await import('/src/js/studio/data.js');
   const {defaultDesign,selectOption}=await import('/src/js/studio/state.js');
   const {streetThemes,applyColorTheme}=await import('/src/js/studio/themes.js');
   const {createViewer}=await import('/src/js/studio/viewer.js');
   document.body.replaceChildren();const holder=document.createElement('div');holder.style.cssText='width:640px;height:480px';document.body.append(holder);
   const t=getTemplate(102),v=await createViewer(holder,t),base=defaultDesign(102);
   const original=applyColorTheme(base,'original');
   const pink=selectOption(original,2201,'color',2201114);
   let edited=applyColorTheme(base,'navy-gray');
   edited=selectOption(edited,2206,'color',2206103);edited=selectOption(edited,2211,'color',2211103);
   let patterned=applyColorTheme(base,'sand-cream');
   patterned=selectOption(patterned,2201,'finish',2201203);patterned=selectOption(patterned,2201,'pattern',2201303);
   const designs=[{id:'before-pink',name:'Before: pink + factory gray/purple (reconstructed)',config:pink},
    {id:'default',name:'New default: Ivory & Stone',config:base},
    ...streetThemes.map(theme=>({id:theme.id,name:theme.name,config:applyColorTheme(base,theme.id)})),
    {id:'individual-edits',name:'Navy theme + stone strap and side accents',config:edited},
    {id:'restrained-pattern',name:'Sand & Cream + canvas microcheck upper',config:patterned}];
   const shots=[], verification=[];
   for(const design of designs){
    v.reset();const before=v.viewState();await v.apply(design.config);
    const after=v.viewState();
    const cameraDelta=Math.max(...before.position.map((n,i)=>Math.abs(n-after.position[i])),...before.target.map((n,i)=>Math.abs(n-after.target[i])));
    if(cameraDelta>1e-7)throw Error('Theme changed the camera: '+design.id+' '+cameraDelta);
    verification.push({id:design.id,cameraPreserved:cameraDelta<1e-7,cameraDelta,parts:v.inspect(),visibility:v.pairVisibility()});
    for(const view of ['default','front','outer','inner','rear','top']){
     v.preset(view);shots.push({id:design.id,name:design.name,view,image:v.capture({view:'current',width:640,height:480,format:'image/png'})});
    }
   }
   const mapping=[];
   for(const component of t.components){
    let config=base;for(const c of t.components)config=selectOption(config,c.id,'color',c.id*1000+112);
    config=selectOption(config,component.id,'color',component.id*1000+115);
    await v.apply(config);
    for(const view of ['front','outer','inner','rear','top','bottom']){
     v.preset(view);mapping.push({id:component.id,name:component.name+' — '+component.description,view,image:v.capture({view:'current',width:400,height:300,format:'image/png'})});
    }
   }
   const materials=[];
   for(const offset of [201,202,203,204]){
    let config=base;for(const c of t.components)config=selectOption(config,c.id,'color',c.id*1000+112);
    for(const c of t.components.filter(c=>c.fabric))config=selectOption(config,c.id,'finish',c.id*1000+offset);
    await v.apply(config);v.reset();materials.push({id:offset,name:['Original finish','Matte','Canvas','Fine Grain'][offset-201],view:'default',image:v.capture({view:'current',width:800,height:600,format:'image/png'})});
   }
   v.dispose();return {shots,mapping,materials,verification};
  });
  for(const shot of [...result.shots,...result.materials]) await fs.writeFile(`${output}/${shot.id}-${shot.view}.png`,Buffer.from(shot.image.split(',')[1],'base64'));
  async function sheet(file,heading,shots,columns,width){
   await page.setViewportSize({width:columns*width,height:900});
   await page.setContent('<!doctype html><html><body></body></html>');
   await page.evaluate(async ({heading,shots,columns,width})=>{
    document.body.style.cssText='margin:0;background:#fff;color:#191919;font:14px Arial';
    const h=document.createElement('h1');h.textContent=heading;h.style.cssText='font-size:22px;margin:24px';document.body.append(h);
    const grid=document.createElement('div');grid.style.cssText=`display:grid;grid-template-columns:repeat(${columns},${width}px)`;document.body.append(grid);
    for(const shot of shots){const cell=document.createElement('section');cell.style.cssText='border:1px solid #ddd;padding:12px';const label=document.createElement('p');label.textContent=shot.name+' / '+shot.view;label.style.cssText='min-height:32px;margin:0;font-size:12px';const img=document.createElement('img');img.src=shot.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell)}
   },{heading,shots,columns,width});
   await page.screenshot({path:output+'/'+file,fullPage:true});
  }
  await sheet('comparison.png','VELTRA Street — rendered color comparison',result.shots.filter(s=>s.view==='default'),3,480);
  const editorImages = await Promise.all(['desktop-editor.png','mobile-editor.png'].map(async name => 'data:image/png;base64,'+(await fs.readFile(output+'/'+name)).toString('base64')));
  await page.evaluate(async images => {
   const section=document.createElement('section');section.style.cssText='display:grid;grid-template-columns:960px 480px;border-top:1px solid #ccc';
   for(const [i,src]of images.entries()){
    const cell=document.createElement('div');cell.style.cssText='padding:16px;text-align:center';
    const label=document.createElement('p');label.textContent=i?'Mobile editor — 390 × 900':'Desktop editor — 1366 × 900';
    const img=document.createElement('img');img.src=src;img.style.cssText='width:100%;max-width:'+(i?'390px':'928px');await img.decode();cell.append(label,img);section.append(cell);
   }
   document.body.append(section);
  },editorImages);
  await page.screenshot({path:output+'/comparison.png',fullPage:true});
  await sheet('all-angles.png','Street — front, outer/inner sides, rear and top',result.shots.filter(s=>s.view!=='default'),5,320);
  await sheet('component-boundaries.png','Mapped surfaces — active part red on both feet',result.mapping,6,240);
  await sheet('materials.png','Same Charcoal — original, matte, canvas and fine grain',result.materials,2,640);
  await fs.writeFile(output+'/verification.json',JSON.stringify({errors,designs:result.verification},null,2));
  console.log(JSON.stringify({output,designs:result.verification.length,errors}));
 } finally {await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
