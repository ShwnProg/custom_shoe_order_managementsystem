const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const streetVersion = require('../assets/models/studio-catalog.json').templates.find(t=>t.id===102).presentationVersion;
module.exports = async function studioOrderFlow({buyer, other, admin, go, server, php, adminAction, quote}) {
  await fs.mkdir('artifacts/street-review', {recursive:true});
  buyer.on('dialog', dialog => dialog.accept());
  await buyer.emulateMedia({reducedMotion:'reduce'});
  const ready = () => buyer.waitForFunction(() => document.querySelector('.workspace-actions .studio-primary')?.disabled === false, {timeout:30000});
  const api = server.url + '/controllers/studio_designs.php';
  for (const [id,slug,title,component,width] of [[102,'veltra-street','High-Top Sneaker',2201,390],[101,'white-court','Low-Top Sneaker',1201,1366]]) {
    await buyer.setViewportSize({width,height:844});
    await go(buyer,'/views/customer/templates.php');
    await buyer.locator(`[data-template-id="${id}"]`).getByRole('link',{name:'Customize',exact:true}).click();
    await ready();
    assert.equal(new URL(buyer.url()).searchParams.get('template'),slug);
    assert.match(await buyer.locator('.workspace-meta > span').innerText(),new RegExp(title));
    assert(await buyer.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
    // A real control change survives refresh in the same draft, then resets to
    // this template's defaults rather than Court's configuration.
    await buyer.locator(`[data-option-id="${component*1000+115}"]`).click();await ready();
    await buyer.reload();await ready();
    assert.equal(await buyer.locator(`[data-option-id="${component*1000+115}"]`).getAttribute('aria-pressed'),'true');
    await buyer.getByRole('button',{name:'More',exact:true}).click();
    await buyer.getByRole('menuitem',{name:'Reset design',exact:true}).click();
    await buyer.getByRole('dialog',{name:'Reset design?',exact:true}).getByRole('button',{name:'Reset design',exact:true}).click();await ready();
    const defaultOffset=require('../assets/models/studio-catalog.json').templates.find(t=>t.id===id).components[0].defaultColorOffset || 101;
    assert.equal(await buyer.locator(`[data-option-id="${component*1000+defaultOffset}"]`).getAttribute('aria-pressed'),'true');
    if(id===102){
      await buyer.getByText('Color Themes',{exact:true}).click();
      await buyer.locator('[data-theme-id="navy-gray"]').click();await ready();
      await buyer.getByRole('button',{name:'Undo theme',exact:true}).click();await ready();
      assert.equal(await buyer.locator('[data-option-id="2201107"]').getAttribute('aria-pressed'),'true');
      await buyer.locator('[data-theme-id="navy-gray"]').click();await ready();
      await buyer.keyboard.press('Escape');
    }
    await buyer.locator(`[data-option-id="${component*1000+115}"]`).click();await ready();
    await buyer.getByRole('tab',{name:'Material',exact:true}).click();
    await buyer.locator(`[data-option-id="${component*1000+203}"]`).click();await ready();
    await buyer.getByRole('tab',{name:'Pattern',exact:true}).click();
    await buyer.locator(`[data-option-id="${component*1000+302}"]`).click();await ready();
    await buyer.screenshot({path:`artifacts/street-review/${slug}-${width}.png`,fullPage:true});
    const label='Flow '+title;
    if(width<=900){await buyer.getByRole('button',{name:'More',exact:true}).click();await buyer.getByRole('menuitem',{name:'Save Design',exact:true}).click()}
    else await buyer.getByRole('button',{name:'Save Design',exact:true}).click();
    let dialog=buyer.getByRole('dialog',{name:'Save your design',exact:true});
    await dialog.getByLabel('Design name').fill(label);
    await dialog.getByRole('button',{name:'Save design',exact:true}).click();
    await dialog.waitFor({state:'hidden'});
    const firstSaved=new URL(buyer.url()).searchParams.get('design');assert(firstSaved);
    await buyer.getByRole('button',{name:'More',exact:true}).click();
    await buyer.getByRole('menuitem',{name:'Save as New',exact:true}).click();
    dialog=buyer.getByRole('dialog',{name:'Save as New',exact:true});
    await dialog.getByLabel('Design name').fill(label+' copy');
    await dialog.getByRole('button',{name:'Save design',exact:true}).click();await dialog.waitFor({state:'hidden'});
    const savedId=new URL(buyer.url()).searchParams.get('design');assert.notEqual(savedId,firstSaved);
    const savedResponse=await buyer.request.get(api+'?id='+savedId);assert.equal(savedResponse.status(),200);
    assert.equal((await savedResponse.json()).design.config.templateId,id);
    assert.equal((await other.request.get(api+'?id='+savedId)).status(),404);
    const token=await buyer.locator('body').getAttribute('data-studio-csrf');
    const saved=(await savedResponse.json()).design;
    assert.equal((await buyer.request.post(api,{data:saved,headers:{'X-CSRF-Token':'invalid'}})).status(),403);
    const otherToken=await other.locator('body').getAttribute('data-studio-csrf');
    assert.equal((await other.request.post(api,{data:saved,headers:{'X-CSRF-Token':otherToken}})).status(),404);
    let oldSaved;
    if(id===102){
      php(`require 'autoload.php';$conn->exec('USE '.getenv('VELTRA_TEST_DATABASE'));$conn->prepare("UPDATE studio_saved_designs SET presentation_version='street-old', updated_at='2026-01-01 00:00:00' WHERE id=?")->execute(['${savedId}']);`);
      oldSaved=(await (await buyer.request.get(api+'?id='+savedId)).json()).design;
    }
    // Remove the browser cache: the account copy must still open and update.
    await buyer.evaluate(()=>localStorage.removeItem('soleform_custom_designs_v1'));
    await go(buyer,'/views/customer/saved.php');
    const card=buyer.locator('.studio-card').filter({has:buyer.getByRole('heading',{name:label+' copy',exact:true})});
    await card.getByRole('link',{name:/Continue Design/}).click();await ready();
    if(oldSaved){
      const refreshed=(await (await buyer.request.get(api+'?id='+savedId)).json()).design;
      assert.equal(refreshed.previewPresentationVersion,streetVersion);
      assert.deepEqual(refreshed.config,oldSaved.config);assert.deepEqual(refreshed.pricingSnapshot,oldSaved.pricingSnapshot);
      assert.equal(refreshed.updatedAt,oldSaved.updatedAt);assert.equal(refreshed.createdAt,oldSaved.createdAt);
    }
    assert.equal(new URL(buyer.url()).searchParams.get('template'),slug);
    await buyer.getByRole('button',{name:'Finish Editing',exact:true}).click();
    await buyer.getByRole('button',{name:'Size 40',exact:true}).click();
    await buyer.getByLabel('Quantity',{exact:true}).selectOption('2');
    await buyer.getByRole('button',{name:'Save Design',exact:true}).click();
    dialog=buyer.getByRole('dialog',{name:'Save your design',exact:true});
    await dialog.getByRole('button',{name:'Save design',exact:true}).click();await dialog.waitFor({state:'hidden'});
    assert.match(await buyer.locator('.workspace-review-bill').innerText(),/5,900/);
    await buyer.getByRole('button',{name:'Add to Cart',exact:true}).click();
    await buyer.getByRole('link',{name:'View Cart',exact:true}).click();
    assert.equal((await buyer.request.get(api+'?id='+firstSaved)).status(),200);
  }
  await buyer.locator('.cart-item').first().waitFor();
  assert.equal(await buyer.locator('.cart-item').count(),2);
  const oldCart=await buyer.evaluate(()=>{
    const rows=JSON.parse(localStorage.soleform_cart),row=rows.find(r=>r.templateId===102);
    row.previewPresentationVersion='street-old';localStorage.soleform_cart=JSON.stringify(rows);return structuredClone(row);
  });
  await buyer.reload();await buyer.waitForFunction(version=>JSON.parse(localStorage.soleform_cart).find(r=>r.templateId===102).previewPresentationVersion===version,streetVersion);
  const newCart=await buyer.evaluate(()=>JSON.parse(localStorage.soleform_cart).find(r=>r.templateId===102));
  assert.deepEqual(newCart.configuration,oldCart.configuration);assert.deepEqual(newCart.pricingSnapshot,oldCart.pricingSnapshot);assert.deepEqual(newCart.selectionSnapshot,oldCart.selectionSnapshot);
  await buyer.getByRole('button',{name:/Continue to checkout/}).click();
  await buyer.waitForURL('**/views/customer/checkout.php?cart=1');
  await buyer.getByText(/High-Top Sneaker/).waitFor();
  const submitData=await buyer.locator('form.ready-checkout-grid').evaluate(form=>Object.fromEntries(new FormData(form)));
  await buyer.getByRole('button',{name:'Submit for review',exact:true}).click();
  await buyer.waitForURL('**/views/customer/orders.php');
  const studioRows=()=>JSON.parse(php(`require 'autoload.php';$conn->exec('USE '.getenv('VELTRA_TEST_DATABASE'));echo json_encode($conn->query("SELECT id, shoe_snapshot FROM custom_design_requests WHERE shoe_source='studio' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC));`));
  const rows=studioRows();assert.equal(rows.length,2);
  await buyer.request.post(server.url+'/views/customer/checkout.php?cart=1',{form:submitData});assert.equal(studioRows().length,2);
  for(const row of rows){
    const shoe=JSON.parse(row.shoe_snapshot);assert.equal(shoe.quantity,2);assert.equal(shoe.configuration.templateId,shoe.template_id);
    assert.equal(shoe.pricing.unitCentavos,295000);assert.equal(shoe.pricing.lineCentavos,590000);
    assert.equal(shoe.components[0].color,'Red');assert.equal(shoe.components[0].finish,'Canvas weave');
    if(shoe.template_id===102){
      assert.equal(shoe.configuration.selections.find(s=>s.componentId===2202).colorOptionId,2202105);
      assert.equal(shoe.components.find(c=>c.componentId===2202 || c.component_id===2202)?.color || shoe.components[1].color,'Deep Navy');
    }
    const request='/views/customer/orders.php?request='+row.id;
    const image=server.url+'/controllers/custom_request_image.php?request='+row.id+'&kind=reference';
    assert.equal((await other.request.get(server.url+request)).status(),404);
    assert.equal((await other.request.get(image)).status(),404);assert.equal((await admin.request.get(image)).status(),200);
    await go(admin,'/views/admin/customization-requests.php?request='+row.id);
    await admin.getByText(new RegExp(shoe.template_name)).first().waitFor();
    if(shoe.template_id===102){
      php(`require 'autoload.php';$conn->exec('USE '.getenv('VELTRA_TEST_DATABASE'));$conn->prepare("UPDATE custom_design_requests SET shoe_snapshot=JSON_SET(shoe_snapshot, '$.presentation_version', 'street-old') WHERE id=?")->execute([${Number(row.id)}]);`);
      await go(admin,'/views/admin/customization-requests.php?request='+row.id);
      await admin.locator(`[data-studio-reference-preview] img[data-presentation-version="${streetVersion}"]`).waitFor();
      await go(buyer,request);
      await buyer.locator(`[data-studio-reference-preview] img[data-presentation-version="${streetVersion}"]`).waitFor();
      await admin.getByText('Request changes',{exact:true}).click();
      await admin.getByLabel('What should the customer change?').fill('Confirm the ankle strap should stay gray.');await adminAction('Request Changes');
      await go(buyer,request);await buyer.getByLabel('Describe the changes for VELTRA').fill('Keep the ankle strap gray.');
      await buyer.getByRole('button',{name:'Send changes for review',exact:true}).click();
      await go(admin,'/views/admin/customization-requests.php?request='+row.id);
    }
    await quote(false);await go(buyer,request);await buyer.getByRole('button',{name:'Accept Quote',exact:true}).click();
    await go(admin,'/views/admin/customization-requests.php?request='+row.id);
    assert.equal(await admin.getByRole('button',{name:'Start Production',exact:true}).count(),0);
    await adminAction('Verify Payment');await adminAction('Start Production');await adminAction('Move to Quality Check');
    await adminAction('Ready for Pickup');await adminAction('Mark Completed');
    await go(buyer,request);await buyer.locator('.request-summary').getByText('Completed',{exact:true}).waitFor();
    await buyer.getByText(shoe.template_name,{exact:false}).first().waitFor();
  }
};
