(() => {
 document.querySelectorAll('[data-inventory-product]').forEach(card=>{
  const buttons=[...card.querySelectorAll('[data-stock-color]')],panels=[...card.querySelectorAll('[data-stock-color-panel]')];
  try{const open=sessionStorage.getItem('veltra-stock-open-'+card.dataset.inventoryProduct);if(open!==null)card.open=open==='true';}catch{}
  card.addEventListener('toggle',()=>{try{sessionStorage.setItem('veltra-stock-open-'+card.dataset.inventoryProduct,String(card.open));}catch{}});
  let selected;try{selected=sessionStorage.getItem('veltra-stock-color-'+card.dataset.inventoryProduct);}catch{}
  if(card.hasAttribute('data-stock-target-color')){card.open=true;selected=card.dataset.stockTargetColor;}
  const select=button=>{buttons.forEach(item=>item.setAttribute('aria-pressed',String(item===button)));panels.forEach(panel=>panel.hidden=panel.dataset.stockColorPanel!==button.dataset.stockColor);
   const image=panels.find(panel=>panel.dataset.stockColorPanel===button.dataset.stockColor)?.querySelector('img'),thumbnail=card.querySelector('[data-stock-thumbnail]');
   if(image&&thumbnail){thumbnail.src=image.src;thumbnail.style.cssText=image.style.cssText;}
   if(card.hasAttribute('data-stock-target-color')){const context=document.querySelector('.inventory-focus-notice span');const colorLabel=button.querySelector('.inventory-color-label')?.textContent.trim()||button.textContent.trim();if(context)context.textContent=card.querySelector('h2').textContent.trim()+' · '+colorLabel;}
   try{sessionStorage.setItem('veltra-stock-color-'+card.dataset.inventoryProduct,button.dataset.stockColor);}catch{}};
  buttons.forEach(button=>button.addEventListener('click',()=>select(button)));
  if(buttons.length)select(buttons.find(button=>button.dataset.stockColor===selected)||buttons[0]);
 });

 document.querySelectorAll('[data-inventory-template]').forEach(card=>{
  const id=card.dataset.inventoryTemplate;
  if(card.hasAttribute('data-stock-target-template')){card.open=true;}
  else{try{const open=sessionStorage.getItem('veltra-template-stock-open-'+id);if(open!==null)card.open=open==='true';}catch{}}
  card.addEventListener('toggle',()=>{try{sessionStorage.setItem('veltra-template-stock-open-'+id,String(card.open));}catch{}});
 });

 const target=document.querySelector('[data-stock-target-color], [data-stock-target-template]');
 if(target)target.scrollIntoView({block:'start',behavior:'instant'});

 const variantTemplate=document.querySelector('[data-stock-modal-template]');
 const tplStockTemplate=document.querySelector('[data-template-stock-modal]');
 if((!variantTemplate&&!tplStockTemplate)||!window.Swal){
  const fallback=document.querySelector('[data-stock-fallback]');
  if(fallback)fallback.hidden=false;
  return;
 }

 const key=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');

 function openStockDialog({modalTemplate,titleText,stock,direction,label,values={},error='',trigger=null,populateFields,addReasonPlaceholder}){
  let saving=false;
  Swal.fire({
   titleText,
   html:modalTemplate.innerHTML,
   showConfirmButton:false,
   showCloseButton:true,
   closeButtonAriaLabel:'Close stock movement',
   customClass:{popup:'veltra-message stock-modal'},
   returnFocus:false,
   allowOutsideClick:()=>!saving,
   allowEscapeKey:()=>!saving,
   didClose:()=>(trigger||document.getElementById('inventory-search'))?.focus(),
   didOpen:popup=>{
    const form=popup.querySelector('form'),quantity=form.elements.quantity;
    populateFields(form,trigger);
    form.elements.direction.value=direction;
    form.elements.expected_stock.value=stock;
    form.elements.submission_key.value=values.submission_key||key();
    quantity.value=values.quantity||'';
    form.elements.reason.value=values.reason||'';
    popup.querySelector('[data-modal-product]').textContent=label;
    popup.querySelector('[data-modal-before]').textContent=`${stock} ${stock===1?'pair':'pairs'}`;
    const save=popup.querySelector('[data-modal-save]'),choices=[...form.querySelectorAll('[name="movement_choice"]')];
    choices.forEach(choice=>{choice.checked=choice.value===direction;choice.disabled=(choice.value==='out'&&stock===0)||(choice.value==='in'&&stock>=99999);});
    const setDirection=()=>{
     form.elements.direction.value=direction;
     quantity.max=direction==='in'?99999-stock:stock;
     popup.querySelector('[data-modal-quantity-label]').textContent=direction==='in'?'Pairs to add':'Pairs to remove';
     popup.querySelector('[data-modal-help]').textContent=direction==='in'?'Add newly received stock.':`Remove up to ${stock} available ${stock===1?'pair':'pairs'}.`;
     form.elements.reason.placeholder=direction==='in'?(addReasonPlaceholder||'e.g. New delivery from supplier'):'e.g. Damaged pair';
     save.textContent=direction==='in'?'Save Stock In':'Save Stock Out';
    };
    setDirection();
    if(error){const message=popup.querySelector('[data-modal-error]');message.textContent=error;message.hidden=false;}
    const update=()=>{
     if(quantity.value&&quantity.validity.valid){
      const next=stock+(direction==='in'?1:-1)*Number(quantity.value);
      popup.querySelector('[data-modal-after]').textContent=`${next} ${next===1?'pair':'pairs'}`;
     }else{
      popup.querySelector('[data-modal-after]').textContent='—';
     }
    };
    quantity.addEventListener('input',update);
    choices.forEach(choice=>choice.addEventListener('change',()=>{direction=choice.value;setDirection();update();}));
    update();
    popup.querySelector('[data-modal-cancel]').addEventListener('click',()=>Swal.close());
    form.addEventListener('submit',event=>{
     if(saving){event.preventDefault();return;}
     saving=true;
     save.disabled=true;
     popup.querySelector('[data-modal-cancel]').disabled=true;
     popup.querySelector('.swal2-close').disabled=true;
     choices.forEach(choice=>choice.disabled=true);
     save.textContent='Saving…';
    });
    quantity.focus();
   }
  });
 }

 document.addEventListener('click',event=>{
  const tplTrigger=event.target.closest('[data-template-stock-open]');
  if(tplTrigger&&tplStockTemplate){
   event.preventDefault();
   const stock=Number(tplTrigger.dataset.stock||0);
   openStockDialog({
    modalTemplate:tplStockTemplate,
    titleText:'Adjust 3D template stock',
    stock,
    direction:stock>=99999?'out':'in',
    label:tplTrigger.dataset.label||'',
    trigger:tplTrigger,
    addReasonPlaceholder:'e.g. Restocked blank pairs',
    populateFields:(form,triggerEl)=>{
     form.elements.template_id.value=tplTrigger.dataset.templateId;
     form.elements.eu_size.value=tplTrigger.dataset.euSize;
     if(triggerEl&&triggerEl.closest('[data-inventory-template]')){
      const action=new URL(form.action,window.location.href);
      action.searchParams.set('focus_template',tplTrigger.dataset.templateId);
      form.action=action.href;
     }
    }
   });
   return;
  }

  const link=event.target.closest('[data-stock-open]');
  if(!link||!variantTemplate||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
  event.preventDefault();
  const stock=Number(link.dataset.stock||0);
  openStockDialog({
   modalTemplate:variantTemplate,
   titleText:'Adjust stock',
   stock,
   direction:stock>=99999?'out':new URL(link.href).searchParams.get('direction')==='out'?'out':'in',
   label:link.dataset.label||'',
   trigger:link,
   populateFields:(form,triggerEl)=>{
    if(triggerEl){
     const product=triggerEl.closest('[data-inventory-product]'),color=triggerEl.closest('[data-stock-color-panel]');
     if(product&&color){
      const action=new URL(form.action,window.location.href);
      action.searchParams.set('focus_product',product.dataset.inventoryProduct);
      action.searchParams.set('focus_color',color.dataset.stockColorPanel);
      form.action=action.href;
     }
    }
    form.elements.variant_id.value=link.dataset.variant;
   }
  });
 });

 const fallback=document.querySelector('[data-stock-fallback] [data-stock-adjustment]');
 if(fallback&&variantTemplate){
  openStockDialog({
   modalTemplate:variantTemplate,
   titleText:'Adjust stock',
   stock:Number(fallback.dataset.stock),
   direction:fallback.dataset.direction,
   label:fallback.dataset.label,
   values:{quantity:fallback.elements.quantity.value,reason:fallback.elements.reason.value,submission_key:fallback.elements.submission_key.value},
   error:document.querySelector('[data-admin-message="error"]')?.textContent.trim()||'',
   populateFields:form=>{form.elements.variant_id.value=fallback.elements.variant_id.value;}
  });
 }
})();
