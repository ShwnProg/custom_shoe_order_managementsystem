const test=require('node:test'),assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
test('card fields explain loading, ready and failed provider states without making a payment',async()=>{
 const events={},error={hidden:true,textContent:''},target={insertAdjacentElement(){}},form={dataset:{stripeKey:'pk_test_fixture'},querySelector:s=>s==='[data-card-error]'?error:target};
 const element={on:(name,fn)=>{events[name]=fn;},mount(){},destroy(){}};
 let elementOptions,elementsOptions;
 const context={window:{Stripe:()=>({elements:options=>{elementsOptions=options;return {create:(type,options)=>{assert.equal(type,'payment');elementOptions=options;return element;}};}})},document:{querySelectorAll:()=>[],createElement:()=>({hidden:false,setAttribute(){}})},setTimeout,clearTimeout,Promise,Error};
 vm.runInNewContext(fs.readFileSync('src/js/card-payment.js','utf8'),context);
 const fields=new context.window.VeltraCardFields(form,10000);assert.equal(fields.loading.hidden,true);
 await fields.mount();assert.equal(fields.loading.hidden,false);assert.equal(fields.loading.textContent,'Loading secure card fields…');
 assert.deepEqual(Array.from(elementsOptions.paymentMethodTypes),['card']);
 assert.equal(elementOptions.wallets.link,'never','the Stripe Link selector must not duplicate VELTRA Card/COD choices');
 assert.equal(elementOptions.wallets.applePay,'never');assert.equal(elementOptions.wallets.googlePay,'never');
 events.ready();assert.equal(fields.loading.hidden,true);
 events.loaderror();assert.equal(error.hidden,false);assert(error.textContent.includes('could not be loaded'));assert.equal(fields.loading.hidden,true);
 const unavailable=new context.window.VeltraCardFields({...form,dataset:{}},10000);await assert.rejects(unavailable.mount(),/temporarily unavailable/);assert.equal(unavailable.loading.hidden,true);
});
