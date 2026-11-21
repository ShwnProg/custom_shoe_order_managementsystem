const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path');
const {startPhpServer}=require('../tools/php-server.cjs'),{chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('upper upgrade is explicit, survives reload, preserves old saves and allows independent toe edits without duplicate charges',{timeout:180000},async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});const page=await browser.newPage({viewport:{width:1366,height:900}}),errors=[],dialogs=[];
  page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>{dialogs.push(d.type());d.accept()});await page.emulateMedia({reducedMotion:'reduce'});
  const ready=()=>page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  const config=()=>page.evaluate(async()=>{const r=await import('/src/js/studio/repository.js');return (await r.loadWorkspace(new URL(location.href).searchParams.get('session'))).config});
  await page.goto(server.url+'/index.php?page=templates');
  const seed=await page.evaluate(async()=>{
   const S=await import('/src/js/studio/state.js'),r=await import('/src/js/studio/repository.js');let old=S.defaultDesign(102);delete old.upperLayoutVersion;old.selections=old.selections.filter(s=>s.componentId!==2213);old.size=41;old.name='Original upper design';
   old=S.selectOption(old,2201,'color',2201105);old=S.selectOption(old,2201,'finish',2201203);old=S.selectOption(old,2201,'pattern',2201302);
   const saved=await r.saveDesign({config:old});await r.persistWorkspace({sessionId:'legacy-upper-draft',savedId:null,config:old,baseline:JSON.stringify(old)});return {id:saved.id,old,price:saved.pricingSnapshot};
  });
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&design='+seed.id);
  const update=page.getByRole('button',{name:'Update design',exact:true});await update.waitFor();
  assert(await page.getByRole('button',{name:'Finish Editing',exact:true}).isDisabled());assert.deepEqual(await config(),seed.old);
  await page.reload();await update.waitFor();assert.deepEqual(await config(),seed.old);assert(!dialogs.includes('beforeunload'),'unapproved migration is not an unsaved customer edit');
  await update.click();await ready();const adopted=await config();assert.equal(adopted.upperLayoutVersion,2);assert.equal(adopted.selections.length,10);assert.equal(adopted.selections.find(s=>s.componentId===2213).colorOptionId,2213105);
  assert.equal(await page.locator('.workspace-live-price').innerText(),'₱2,950');
  await page.reload();await ready();assert.match(await page.locator('.workspace-state').innerText(),/Unsaved changes/,'approval remains an unsaved account change until the customer saves');
  await page.locator('.workspace-part-picker summary').click();await page.locator('[data-part-id="2213"]').click();assert.equal(await page.locator('.workspace-part-title h1').innerText(),'Toe box');
  await page.locator('[data-option-id="2213113"]').click();await ready();assert.equal((await config()).selections.find(s=>s.componentId===2201).colorOptionId,2201105);
  await page.getByRole('tab',{name:'Material',exact:true}).click();await page.locator('[data-option-id="2213204"]').click();await ready();assert.equal(await page.locator('.workspace-live-price').innerText(),'₱3,100');
  await page.locator('[data-option-id="2213202"]').click();await ready();assert.equal(await page.locator('.workspace-live-price').innerText(),'₱2,950');assert.equal(await page.locator('[data-option-id="2213203"] small').innerText(),'Included in upper');
  await page.getByRole('tab',{name:'Pattern',exact:true}).click();await page.locator('[data-option-id="2213301"]').click();await ready();assert.equal(await page.locator('.workspace-live-price').innerText(),'₱2,950');
  await page.getByRole('button',{name:'More',exact:true}).click();await page.getByRole('menuitem',{name:'Save as New',exact:true}).click();
  const dialog=page.getByRole('dialog',{name:'Save as New',exact:true});await dialog.getByLabel('Design name').fill('Independent toe copy');await dialog.getByRole('button',{name:'Save design',exact:true}).click();await dialog.waitFor({state:'hidden'});
  const saved=await page.evaluate(()=>JSON.parse(localStorage.soleform_custom_designs_v1));assert.deepEqual(saved.find(r=>r.id===seed.id).config.selections,seed.old.selections);assert.deepEqual(saved.find(r=>r.id===seed.id).pricingSnapshot,seed.price);
  await page.getByRole('button',{name:'Finish Editing',exact:true}).click();await page.getByRole('button',{name:'Add to Cart',exact:true}).click();
  const cart=await page.evaluate(async()=> (await (await import('/src/js/studio/repository.js')).getCart())[0]);assert.equal(cart.configuration.upperLayoutVersion,2);assert.equal(cart.selectionSnapshot.length,10);assert.equal(cart.unitPriceCentavos,295000);assert(cart.selectionSnapshot.some(s=>s.componentId===2213&&s.color==='Blush'));
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&mode=new&session=legacy-upper-draft');await update.waitFor();assert.deepEqual(await config(),seed.old);await update.click();await ready();assert.equal((await config()).upperLayoutVersion,2);
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close()}
});
