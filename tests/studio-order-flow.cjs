const assert=require('node:assert/strict');
// Both existing studio templates now submit directly to the review/quote lifecycle.
module.exports=async function({buyer,other,admin,go,server,php,adminAction}) {
  for(const slug of ['white-court','veltra-street']) {
    await buyer.setViewportSize({width:1366,height:900});
    await go(buyer,'/views/customer/customize.php?template='+slug+'&mode=new');
    await buyer.waitForFunction(()=>document.querySelector('.workspace-actions .studio-primary')?.disabled===false);
    await buyer.getByRole('button',{name:'Save Draft',exact:true}).click();
    await buyer.locator('#workspace-name').fill('Presentation '+slug);
    await buyer.locator('dialog[open]').getByRole('button',{name:'Save design',exact:true}).click();
    await buyer.waitForFunction(()=>!document.querySelector('dialog[open]'));
    const saved=(await (await buyer.request.get(server.url+'/controllers/studio_designs.php')).json()).designs.find(d=>d.config.name==='Presentation '+slug);
    assert(saved);assert.equal((await other.request.get(server.url+'/controllers/studio_designs.php?id='+saved.id)).status(),404);
    await buyer.getByRole('button',{name:'Review Design',exact:true}).click();
    await buyer.getByRole('button',{name:'Size 40',exact:true}).click();
    await buyer.getByLabel('Quantity',{exact:true}).selectOption('2');
    await buyer.getByRole('button',{name:'Submit for Review',exact:true}).click();
    await buyer.waitForURL('**/views/customer/orders.php?request=*');
    const id=Number(new URL(buyer.url()).searchParams.get('request'));
    const read=()=>JSON.parse(php('require "autoload.php";$conn->exec("USE ".getenv("VELTRA_TEST_DATABASE"));echo $conn->query("SELECT shoe_snapshot FROM custom_design_requests WHERE id='+id+'")->fetchColumn();'));
    const snapshot=read();assert.equal(snapshot.quantity,2);assert.equal(snapshot.eu_size,40);assert.equal(snapshot.configuration.templateId,slug==='white-court'?101:102);
    const body={...saved,config:{...saved.config,name:'Changed saved copy'}};
    const token=await buyer.locator('body').getAttribute('data-studio-csrf');
    const updated=await buyer.request.post(server.url+'/controllers/studio_designs.php',{data:body,headers:{'X-CSRF-Token':token}});assert.equal(updated.status(),200);assert.deepEqual(read(),snapshot);
    await go(admin,'/views/admin/customization-requests.php?request='+id);
    await admin.locator('#customization-cost').fill((snapshot.pricing.lineCentavos/100).toFixed(2));
    await admin.locator('#delivery-cost').fill('0');
    await admin.getByLabel('Payment instructions').fill('Use the project shop GCash instructions.');
    await adminAction('Send Quote');
    await buyer.reload();await buyer.getByRole('button',{name:'Accept Quote',exact:true}).click();
    await admin.reload();await adminAction('Verify Payment');await adminAction('Start Production');await adminAction('Move to Quality Check');await adminAction('Ready for Pickup');await adminAction('Mark Completed');
    await buyer.reload();await buyer.getByRole('heading',{name:'Completed',exact:true}).waitFor();
  }
};
