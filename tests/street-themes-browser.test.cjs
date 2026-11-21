const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path');
const {startPhpServer}=require('../tools/php-server.cjs');
const {chromium}=require(path.join(process.env.TEMP,'soleform-dom-check/node_modules/playwright'));
test('theme controls preserve material/pattern choices, undo colors, recover drafts, restore source and fit mobile',{timeout:180000},async()=>{
 const server=await startPhpServer();let browser;
 try{
  browser=await chromium.launch({channel:'msedge',args:['--enable-unsafe-swiftshader']});
  const page=await browser.newPage({viewport:{width:1366,height:900}}),errors=[];
  page.on('pageerror',e=>errors.push(e.message));page.on('dialog',d=>d.accept());
  await page.emulateMedia({reducedMotion:'reduce'});
  const ready=()=>page.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
  const config=()=>page.evaluate(async()=>{
   const r=await import('/src/js/studio/repository.js');return (await r.loadWorkspace(new URL(location.href).searchParams.get('session'))).config;
  });
  await page.goto(server.url+'/index.php?page=customize&template=veltra-street&mode=new');await ready();
  await page.getByRole('tab',{name:'Material',exact:true}).click();await page.locator('[data-option-id="2201203"]').click();await ready();
  await page.getByRole('tab',{name:'Pattern',exact:true}).click();await page.locator('[data-option-id="2201303"]').click();await ready();
  const before=await config();
  await page.getByText('Color Themes',{exact:true}).click();
  await page.locator('[data-theme-id="navy-gray"]').click();await ready();
  const themed=await config();
  const nonColors=c=>({...c,selections:c.selections.map(({colorOptionId,...row})=>row)});
  assert.deepEqual(nonColors(before),nonColors(themed));assert.notDeepEqual(before,themed);
  assert.equal(await page.locator('.workspace-live-price').innerText(),'₱3,000');
  await page.getByRole('button',{name:'Undo theme',exact:true}).click();await ready();assert.deepEqual(await config(),before);
  await page.locator('[data-theme-id="blush-ivory"]').click();await ready();
  await page.keyboard.press('Escape');assert.equal(await page.locator('.workspace-theme-menu').getAttribute('open'),null);
  await page.getByRole('tab',{name:'Color',exact:true}).click();await page.locator('[data-option-id="2201105"]').click();await ready();
  const edited=await config();assert.equal(edited.selections[0].colorOptionId,2201105);
  assert.equal(edited.selections.find(s=>s.componentId===2202).colorOptionId,2202107);
  await page.reload();await ready();assert.deepEqual(await config(),edited);
  await page.setViewportSize({width:320,height:800});
  await page.getByText('Color Themes',{exact:true}).click();
  assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
  const box=await page.locator('.workspace-theme-choices').boundingBox();assert(box.x>=0&&box.x+box.width<=320);
  await page.getByRole('button',{name:'Restore Original colors',exact:true}).click();await ready();
  const originalColors=await config();assert(originalColors.selections.every(s=>s.colorOptionId===s.componentId*1000+100));
  assert.deepEqual(nonColors(originalColors),nonColors(edited));
  await page.keyboard.press('Escape');
  await page.getByRole('button',{name:'More',exact:true}).click();await page.getByRole('menuitem',{name:'Restore Original appearance',exact:true}).click();
  await page.getByRole('dialog',{name:'Restore Original appearance?',exact:true}).getByRole('button',{name:'Restore Original',exact:true}).click();await ready();
  const source=await config();assert(source.selections.every(s=>s.colorOptionId===s.componentId*1000+100&&s.finishOptionId===s.componentId*1000+201&&s.patternOptionId===s.componentId*1000+301));
  assert.equal(await page.locator('.workspace-live-price').innerText(),'₱2,400');
  assert.deepEqual(errors,[]);
 }finally{await browser?.close();await server.close()}
});
