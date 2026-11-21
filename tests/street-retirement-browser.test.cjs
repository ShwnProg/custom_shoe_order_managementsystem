const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path');
const {startPhpServer}=require('../tools/php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('older saved Street designs and drafts open with ten controls, clear current estimates and intact archival selections',{timeout:180000},async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1366,height:900}}),errors=[];
  page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());await page.emulateMedia({reducedMotion:'reduce'});
  const ready=async()=>{await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false||[...document.querySelectorAll('button')].some(b=>b.textContent==='Update design'));const u=page.getByRole('button',{name:'Update design',exact:true});if(await u.isVisible())await u.click();await page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);};
  const config=()=>page.evaluate(async()=>{const r=await import('/src/js/studio/repository.js');return (await r.loadWorkspace(new URL(location.href).searchParams.get('session'))).config;});
  await page.goto(server.url+'/index.php?page=templates');
  const seed=await page.evaluate(async()=>{
   const {defaultDesign,migrateDesign}=await import('/src/js/studio/state.js'),repo=await import('/src/js/studio/repository.js');
   const previous=(await (await fetch('/artifacts/street-simplification/before-catalog.json')).json()).templates.find(t=>t.id===102);
   const old={...defaultDesign(102),upperLayoutVersion:1,name:'Older Street design',size:41,selections:previous.components.map(c=>({componentId:c.id,colorOptionId:c.id*1000+(c.defaultColorOffset||101),finishOptionId:c.id*1000+(c.id===2206?203:201),patternOptionId:c.id*1000+(c.id===2206?302:301),patternToneMode:'auto'}))};
   const saved=await repo.saveDesign({config:old});const rows=JSON.parse(localStorage.soleform_custom_designs_v1);
   rows.find(r=>r.id===saved.id).pricingSnapshot={baseCentavos:240000,unitCentavos:295000,lineCentavos:295000,upgrades:[]};localStorage.soleform_custom_designs_v1=JSON.stringify(rows);
   await repo.persistWorkspace({sessionId:'older-street-draft',savedId:null,config:old,baseline:JSON.stringify(old)});
   return {id:saved.id,old,upgraded:migrateDesign(old).config};
  });
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&design='+seed.id);await ready();
  assert.deepEqual(await config(),seed.upgraded);assert.equal(await page.locator('.workspace-live-price').innerText(),'₱2,400');
  assert.match(await page.locator('.workspace-notice').innerText(),/current estimate excludes removed details/);
  await page.locator('.workspace-part-picker summary').click();assert.equal(await page.locator('.workspace-part-list button').count(),10);
  for(const id of [2206,2210,2212])assert.equal(await page.locator(`[data-part-id="${id}"]`).count(),0);
  await page.locator('.workspace-part-picker summary').click();
  await page.getByText('Color Themes',{exact:true}).click();await page.locator('[data-theme-id="navy-gray"]').click();await ready();await page.keyboard.press('Escape');
  const retired=c=>c.selections.filter(s=>[2206,2210,2212].includes(s.componentId));assert.deepEqual(retired(await config()),retired(seed.old));
  await page.getByRole('button',{name:'More',exact:true}).click();await page.getByRole('menuitem',{name:'Save as New',exact:true}).click();
  const dialog=page.getByRole('dialog',{name:'Save as New',exact:true});await dialog.getByLabel('Design name').fill('Cleaner Street copy');await dialog.getByRole('button',{name:'Save design',exact:true}).click();await dialog.waitFor({state:'hidden'});
  const copyId=new URL(page.url()).searchParams.get('design');assert.notEqual(copyId,seed.id);
  const records=await page.evaluate(()=>JSON.parse(localStorage.soleform_custom_designs_v1));
  assert.equal(records.find(r=>r.id===seed.id).pricingSnapshot.unitCentavos,295000);assert.deepEqual(records.find(r=>r.id===seed.id).config.selections,seed.old.selections);
  assert.equal(records.find(r=>r.id===copyId).pricingSnapshot.unitCentavos,240000);
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&mode=new&session=older-street-draft');await ready();assert.deepEqual(await config(),seed.upgraded);
  await page.reload();await ready();assert.deepEqual(await config(),seed.upgraded);
  await page.setViewportSize({width:320,height:850});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  await page.getByRole('button',{name:'More',exact:true}).click();await page.getByRole('menuitem',{name:'Reset design',exact:true}).click();
  await page.getByRole('dialog',{name:'Reset design?',exact:true}).getByRole('button',{name:'Reset design',exact:true}).click();await ready();assert.equal((await config()).selections.length,10);
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close()}
});
