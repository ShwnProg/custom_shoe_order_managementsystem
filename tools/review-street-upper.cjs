const fs=require('node:fs/promises'),path=require('node:path');
const {startPhpServer}=require('./php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
const output='artifacts/street-upper';
(async()=>{
 const server=await startPhpServer();let browser;
 try{
  await fs.mkdir(output,{recursive:true});browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1200,height:900}}),errors=[];page.on('pageerror',e=>errors.push(e.message));
  await page.emulateMedia({reducedMotion:'reduce'});await page.goto(server.url+'/index.php?page=templates');
  await page.setViewportSize({width:1366,height:900});
  await page.locator('[data-template-id="102"]').getByRole('link',{name:'Customize',exact:true}).click();
  await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  await page.screenshot({path:output+'/desktop-editor.png',fullPage:true});
  await page.setViewportSize({width:390,height:900});await page.screenshot({path:output+'/mobile-editor.png',fullPage:true});
  await page.getByText('Color Themes',{exact:true}).click();await page.screenshot({path:output+'/mobile-themes.png',fullPage:true});
  await page.goto(server.url+'/index.php?page=templates');
  const result=await page.evaluate(async()=>{
   const {getTemplate,asset}=await import('/src/js/studio/data.js'),{defaultDesign,selectOption}=await import('/src/js/studio/state.js'),{applyColorTheme,streetThemes}=await import('/src/js/studio/themes.js'),{createViewer}=await import('/src/js/studio/viewer.js');
   document.body.replaceChildren();const host=document.createElement('div');host.style.cssText='width:800px;height:600px';document.body.append(host);
   const template=getTemplate(102),previous=(await (await fetch('/artifacts/street-upper/before-catalog.json')).json()).templates.find(t=>t.id===102),shots=[],checks=[];
   const legacyBase={...defaultDesign(102),upperLayoutVersion:1,selections:previous.components.map(c=>({componentId:c.id,colorOptionId:c.id*1000+(c.defaultColorOffset||101),finishOptionId:c.id*1000+201,patternOptionId:c.id*1000+301,patternToneMode:'auto'}))};
   let contrast=applyColorTheme(legacyBase,'original');
   for(const id of [2202,2205,2208])contrast=selectOption(contrast,id,'color',id*1000+115);
   contrast=selectOption(contrast,2201,'color',2201111);contrast=selectOption(contrast,2211,'color',2211115);for(const id of [2203,2207])contrast=selectOption(contrast,id,'color',id*1000+102);contrast=selectOption(contrast,2204,'color',2204101);
   const highlighted=selectOption(legacyBase,2211,'color',2211115);
   let toeEdit=applyColorTheme(defaultDesign(102),'navy-gray');
   for(const row of toeEdit.selections)if(row.colorOptionId%1000!==105)toeEdit=selectOption(toeEdit,row.componentId,'color',row.componentId*1000+108);
   toeEdit=selectOption(toeEdit,2213,'color',2213108);
   for(const stage of ['before','after']){
    // Extra inspection angles exist only in this review tool, not the editor.
    const t={...(stage==='before'?previous:template),model:asset('assets/models/veltra-street-'+(stage==='before'?'v5':'v6')+'.glb'),
     presentation:{...template.presentation,views:{...template.presentation.views,'heel-outer':[-1.8,1.2,-2.5],'heel-inner':[1.8,1.2,-2.5],'side-left':[-4,.14,.01],'side-right':[4,.14,.01]}}};
    const v=await createViewer(host,t);
    for(const [design,config]of [['contrast',contrast],['default',stage==='before'?legacyBase:defaultDesign(102)],['larger-accent-edited',highlighted],...(stage==='after'?[['toe-edit',toeEdit]]:[])]){
     await v.apply(config);const parts=v.inspect();checks.push({stage,design,parts:parts.map(p=>({id:p.componentId,color:p.color,feet:p.feet.map(f=>({foot:f.foot,color:f.color}))}))});
     for(const view of ['default','outer','inner','rear','heel-outer','heel-inner','side-left','side-right','top']){
      v.preset(view);shots.push({stage,design,view,image:v.capture({view:'current',width:800,height:600,format:'image/png'})});
     }
    }
    if(stage==='after'){
     let neutral=defaultDesign(102);for(const c of t.components.filter(c=>!c.retired))neutral=selectOption(neutral,c.id,'color',c.id*1000+111);
     for(const c of t.components.filter(c=>!c.retired)){
      await v.apply(selectOption(neutral,c.id,'color',c.id*1000+115));
      for(const view of ['outer','inner','top']){v.preset(view);shots.push({stage,design:'mapping-'+c.id+'-'+c.name,view,image:v.capture({view:'current',width:800,height:600,format:'image/png'})});}
     }
     for(const offset of [201,202,203,204]){
      let sample=defaultDesign(102);for(const id of [2201,2213]){sample=selectOption(sample,id,'color',id*1000+112);sample=selectOption(sample,id,'finish',id*1000+offset);}
      await v.apply(sample);v.reset();shots.push({stage,design:'material-'+['Original','Matte','Canvas','Fine Grain'][offset-201],view:'default',image:v.capture({view:'current',width:1000,height:750,format:'image/png'})});
     }
     let patterned=applyColorTheme(defaultDesign(102),'sand-cream');patterned=selectOption(patterned,2201,'finish',2201203);patterned=selectOption(patterned,2201,'pattern',2201303);
     for(const [design,config]of [...streetThemes.map(theme=>['theme-'+theme.id,applyColorTheme(defaultDesign(102),theme.id)]),['restrained-pattern',patterned]]){
      await v.apply(config);
      for(const view of ['default','rear','top']){v.preset(view);shots.push({stage,design,view,image:v.capture({view:'current',width:800,height:600,format:'image/png'})});}
     }
    }
    v.dispose();host.replaceChildren();
    const closeTemplate={...t,presentation:{...t.presentation,framing:{...t.presentation.framing,previewFill:1.08}}};
    const close=await createViewer(host,closeTemplate);await close.apply(contrast);
    for(const view of ['side-left','side-right','heel-outer','heel-inner']){
     close.preset(view);shots.push({stage,design:'close-up',view,image:close.capture({view:'current',width:1000,height:750,format:'image/png'})});
    }
    close.dispose();host.replaceChildren();
   }
   return {shots,checks};
  });
  for(const s of result.shots)await fs.writeFile(`${output}/${s.stage}-${s.design}-${s.view}.png`,Buffer.from(s.image.split(',')[1],'base64'));
  const sorted=[];for(const design of ['contrast','default','larger-accent-edited'])for(const view of ['default','outer','inner','rear','heel-outer','heel-inner','side-left','side-right','top'])for(const stage of ['before','after'])sorted.push(result.shots.find(s=>s.design===design&&s.view===view&&s.stage===stage));
  await page.setViewportSize({width:1200,height:900});await page.setContent('<!doctype html><html><body></body></html>');
  await page.evaluate(async shots=>{
   document.body.style.cssText='margin:0;background:white;color:#191919;font:14px Arial';const h=document.createElement('h1');h.textContent='VELTRA Street — upper panel redesign';h.style.cssText='font-size:22px;margin:24px';document.body.append(h);
   const grid=document.createElement('div');grid.style.cssText='display:grid;grid-template-columns:repeat(2,600px)';document.body.append(grid);
   for(const s of shots){const cell=document.createElement('section');cell.style.cssText='border:1px solid #ddd;padding:12px';const label=document.createElement('p');label.textContent=s.stage.toUpperCase()+' / '+s.design+' / '+s.view;const img=document.createElement('img');img.src=s.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell)}
  },sorted);
  await page.screenshot({path:output+'/all-views.png',fullPage:true});
  const sheet=await page.content();
  await page.evaluate(()=>{const cells=[...document.querySelectorAll('section')];document.querySelector('body > div').replaceChildren(...[18,19,24,25,10,11].map(i=>cells[i]));});
  await page.screenshot({path:output+'/before-after.png',fullPage:true});
  await page.setContent(sheet);
  await page.evaluate(async shots=>{
   document.querySelector('h1').textContent='Side accent clearance — identical close-up views';
   const grid=document.querySelector('body > div');grid.replaceChildren();
   for(const view of ['side-left','side-right','heel-outer','heel-inner'])for(const stage of ['before','after']){
    const s=shots.find(s=>s.design==='close-up'&&s.view===view&&s.stage===stage),cell=document.createElement('section'),label=document.createElement('p'),img=document.createElement('img');
    cell.style.cssText='border:1px solid #ddd;padding:12px';label.textContent=stage.toUpperCase()+' / '+view;img.src=s.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell);
   }
  },result.shots);
  await page.screenshot({path:output+'/close-ups.png',fullPage:true});
  await page.setViewportSize({width:1440,height:1000});
  await page.evaluate(async shots=>{
   document.querySelector('h1').textContent='Street — independent upper zones and coordinated colors';
   const grid=document.querySelector('body > div');grid.replaceChildren();grid.style.gridTemplateColumns='repeat(3,480px)';
   const selected=shots.filter(s=>s.stage==='after'&&s.view==='default'&&!s.design.startsWith('material-'));
   for(const s of selected){const cell=document.createElement('section'),label=document.createElement('p'),img=document.createElement('img');cell.style.cssText='padding:12px;border:1px solid #ddd';label.textContent=s.design.replace('theme-','');img.src=s.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell);}
  },result.shots);
  await page.screenshot({path:output+'/color-comparison.png',fullPage:true});
  for(const [prefix,title,file,columns,width]of [['mapping-','Active component red; neighbors gray','component-highlights.png',3,480],['material-','Same Charcoal upper: Original, Matte, Canvas and Fine Grain','materials.png',2,600]]){
   await page.setViewportSize({width:columns*width,height:1000});
   await page.evaluate(async ({shots,prefix,title,columns,width})=>{
    document.querySelector('h1').textContent=title;const grid=document.querySelector('body > div');grid.replaceChildren();grid.style.gridTemplateColumns=`repeat(${columns},${width}px)`;
    for(const s of shots.filter(s=>s.design.startsWith(prefix))){const cell=document.createElement('section'),label=document.createElement('p'),img=document.createElement('img');cell.style.cssText='padding:12px;border:1px solid #ddd';label.textContent=s.design.replace(prefix,'')+' / '+s.view;img.src=s.image;img.style.width='100%';await img.decode();cell.append(label,img);grid.append(cell);}
   },{shots:result.shots,prefix,title,columns,width});
   await page.screenshot({path:output+'/'+file,fullPage:true});
  }
  await fs.writeFile(output+'/verification.json',JSON.stringify({errors,checks:result.checks},null,2));console.log(JSON.stringify({output,errors,renders:result.shots.length}));
 }finally{await browser?.close();await server.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
