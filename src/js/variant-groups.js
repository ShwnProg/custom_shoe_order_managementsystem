document.querySelectorAll('[data-variant-groups]').forEach(workspace=>{
 const form=workspace.closest('form'),list=workspace.querySelector('[data-group-list]'),addColor=workspace.querySelector('[data-add-group]');
 const productMode=workspace.classList.contains('variant-groups--product'),baseKey=workspace.dataset.baseGroup;
 const urls=new Map();let nextColor=Math.max(100,...[...list.children].map(group=>Number(group.querySelector('[data-group-color]').name.match(/groups\[(\d+)\]/)?.[1]||0)+1));
 const updateColors=()=>{addColor.disabled=list.children.length>=8;[...list.children].forEach((group,i)=>{const main=productMode&&group.dataset.groupKey===baseKey;group.querySelector('[data-group-title]').textContent=main?'Product options':`Variant ${i+1}`;const price=group.querySelector('[data-group-price]');price.hidden=main;price.querySelector('input').disabled=main;group.querySelector('[data-main-price-note]').hidden=!main;});list.querySelectorAll('[data-remove-group]').forEach(button=>button.hidden=productMode||list.children.length===1);};
 const bind=group=>{
  const color=group.querySelector('[data-group-color]'),fresh=group.querySelector('[data-group-new-color]'),name=group.querySelector('[data-group-name]'),sizes=group.querySelector('[data-size-list]'),fields=group.querySelector('[data-size-fields]'),addSize=group.querySelector('[data-add-size]');let nextRow=Math.max(100,...[...sizes.querySelectorAll('[data-size-select]')].map(select=>Number(select.name.match(/\[rows\]\[(\d+)\]/)?.[1]||0)+1));
  const usedSizes=()=>new Set((color.selectedOptions?.[0]?.dataset.existingSizes||'').split(',').filter(Boolean));
  const updateRows=()=>{
   const used=usedSizes(),rows=[...sizes.children],selected=rows.map(row=>row.querySelector('[data-size-select]').value);
   fields.hidden=false;fields.disabled=false;
   const help=group.querySelector('[data-existing-help]');help.hidden=true;
   color.setCustomValidity('');
   rows.forEach((row,index)=>{const input=row.querySelector('[data-size-select]'),duplicate=selected.some((value,i)=>i!==index&&value!==''&&Number(value)===Number(input.value));input.setCustomValidity(used.has(String(Number(input.value)))?'This size already exists for this color. Use Inventory to adjust its stock.':duplicate?'Enter each size only once for this color.':'');row.querySelector('[data-remove-size]').hidden=rows.length===1;});
   addSize.disabled=rows.length>=50;
   const filled=rows.filter(row=>row.querySelector('[data-size-select]').value&&row.querySelector('[data-size-quantity]').value!=='');
   if(workspace.classList.contains('variant-groups--product'))group.querySelector('[data-group-total]').hidden=!filled.length;
   group.querySelector('[data-group-total]').textContent=filled.length?`${filled.length} ${filled.length===1?'size':'sizes'} · ${filled.reduce((sum,row)=>sum+(Number(row.querySelector('[data-size-quantity]').value)||0),0)} pairs total`:'Enter a size and quantity.';
  };
  const bindRow=row=>{row.querySelector('[data-size-select]').addEventListener('input',updateRows);row.querySelector('[data-size-quantity]').addEventListener('input',updateRows);row.querySelector('[data-remove-size]').addEventListener('click',()=>{if(sizes.children.length>1){row.remove();updateRows();addSize.focus();}});};
  [...sizes.children].forEach(bindRow);
  const updateColor=()=>{const isNew=color.value==='new';const upload=group.querySelector('[data-group-photo]');upload.disabled=!isNew;upload.closest('.variant-group__photo').hidden=!isNew;if(!isNew)upload.value='';fresh.hidden=!isNew;fresh.querySelectorAll('input').forEach(input=>input.disabled=!isNew);name.required=isNew;const used=usedSizes();sizes.querySelectorAll('[data-size-select]').forEach(select=>{select.setCustomValidity('');});updateRows();};
  color.addEventListener('change',updateColor);updateColor();
  addSize.addEventListener('click',()=>{if(addSize.disabled)return;const template=document.createElement('template');template.innerHTML=group.querySelector('[data-size-template]').innerHTML.replaceAll('__ROW__',String(nextRow++));const row=template.content.firstElementChild;sizes.append(row);bindRow(row);updateRows();row.querySelector('[data-size-select]').focus();});
  group.querySelector('[data-remove-group]').addEventListener('click',()=>{if(list.children.length<=1)return;if(urls.has(group))URL.revokeObjectURL(urls.get(group));group.remove();updateColors();addColor.focus();});
  const photo=group.querySelector('[data-group-photo]'),image=group.querySelector('[data-group-image]'),empty=group.querySelector('[data-group-photo-empty]'),error=group.querySelector('[data-group-photo-error]');
  photo.addEventListener('change',()=>{if(urls.has(group)){URL.revokeObjectURL(urls.get(group));urls.delete(group);}error.hidden=true;const file=photo.files[0];image.hidden=true;empty.hidden=false;if(!file)return;if(!['image/jpeg','image/png','image/webp'].includes(file.type)||!file.size||file.size>2*1024*1024){photo.value='';error.textContent='Choose a JPG, PNG or WebP photo up to 2 MB.';error.hidden=false;return;}const url=URL.createObjectURL(file);urls.set(group,url);image.src=url;image.hidden=false;empty.hidden=true;});
 };
 [...list.children].forEach(bind);updateColors();
 const makeGroup=()=>{const template=document.createElement('template');template.innerHTML=workspace.querySelector('[data-group-template]').innerHTML.replaceAll('__INDEX__',String(nextColor++));const group=template.content.firstElementChild;bind(group);return group;};
 if(!productMode){
  addColor.addEventListener('click',()=>{if(addColor.disabled)return;const group=makeGroup();list.append(group);updateColors();group.querySelector('input:not([type=hidden])').focus();});
 }else{
  const dialog=workspace.querySelector('[data-draft-dialog]'),body=dialog.querySelector('[data-draft-fields]'),summary=workspace.querySelector('[data-draft-list]'),empty=workspace.querySelector('[data-draft-empty]'),error=dialog.querySelector('[data-draft-error]'),confirm=dialog.querySelector('[data-draft-confirm]');
  let active=null,marker=null,snapshot=null,returnTo=addColor;
  const extras=()=>[...list.children].filter(group=>group.dataset.groupKey!==baseKey);
  const releaseGroup=group=>{if(urls.has(group)){URL.revokeObjectURL(urls.get(group));urls.delete(group);}};
  const summaries=()=>{
   summary.replaceChildren();empty.hidden=extras().length>0;
   extras().forEach(group=>{
    group.hidden=true;
    const li=document.createElement('li'),identity=document.createElement('div'),title=document.createElement('strong'),details=document.createElement('small'),actions=document.createElement('div');
    const color=group.querySelector('[data-group-color]'),name=color.value==='new'?group.querySelector('[data-group-name]').value:color.selectedOptions[0].textContent;
    title.textContent=name||'Variant needs attention';
    const rows=[...group.querySelectorAll('[data-size-row]')],sizes=rows.map(row=>row.querySelector('[data-size-select]').value).filter(Boolean),quantity=rows.reduce((n,row)=>n+(Number(row.querySelector('[data-size-quantity]').value)||0),0),price=group.querySelector('[data-group-price] input').value;
    details.textContent=`Sizes ${sizes.join(', ')||'not set'} · ${quantity} ${quantity===1?'pair':'pairs'} · ${price!==''?new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(price)):'Product price'}`;
    identity.append(title,details);actions.className='product-draft-actions';
    const image=group.querySelector('[data-group-image]');if(!image.hidden&&image.src){const thumb=document.createElement('img');thumb.src=image.src;thumb.alt='';li.append(thumb);}
    const edit=document.createElement('button');edit.type='button';edit.textContent='Edit';edit.setAttribute('aria-label','Edit '+(name||'variant'));edit.addEventListener('click',()=>openDraft(group,edit));
    const remove=document.createElement('button');remove.type='button';remove.textContent='Remove';remove.className='is-delete';remove.setAttribute('aria-label','Remove '+(name||'variant'));remove.addEventListener('click',()=>{releaseGroup(group);group.remove();updateColors();summaries();addColor.focus();});
    actions.append(edit,remove);li.append(identity,actions);summary.append(li);
   });
  };
  const capture=group=>({node:group.cloneNode(true),fields:[...group.querySelectorAll('input,select,textarea')].map(input=>({name:input.name,value:input.value,checked:input.checked,files:input.type==='file'?[...input.files]:null}))});
  const restore=saved=>{
   const node=saved.node;
   [...node.querySelectorAll('input,select,textarea')].forEach((input,i)=>{const data=saved.fields[i];if(input.type==='file'){const transfer=new DataTransfer();data.files.forEach(file=>transfer.items.add(file));input.files=transfer.files;}else input.value=data.value;if('checked' in input)input.checked=data.checked;});
   bind(node);node.querySelectorAll('[data-group-photo]').forEach(input=>input.dispatchEvent(new Event('change',{bubbles:true})));return node;
  };
  function openDraft(group,trigger){
   if(active)return;returnTo=trigger||addColor;error.hidden=true;
   if(group){snapshot=capture(group);marker=document.createComment('draft variant');group.replaceWith(marker);active=group;confirm.textContent='Save variant';dialog.querySelector('h2').textContent='Edit variant';}
   else{if(list.children.length>=8)return;snapshot=null;marker=null;active=makeGroup();confirm.textContent='Add variant';dialog.querySelector('h2').textContent='Add variant';}
   active.hidden=false;active.querySelector('[data-group-title]').textContent='Variant details';active.querySelector('[data-remove-group]').hidden=true;body.append(active);dialog.showModal();active.querySelector('select,input:not([type=hidden])').focus();
  }
  function cancelDraft(){
   if(active){releaseGroup(active);active.remove();if(snapshot&&marker)marker.replaceWith(restore(snapshot));active=null;snapshot=null;marker=null;updateColors();summaries();}
   if(dialog.open)dialog.close();(returnTo?.isConnected?returnTo:addColor).focus();
  }
  function saveDraft(){
   if(!active)return;
   error.hidden=true;
   const name=active.querySelector('[data-group-name]'),color=active.querySelector('[data-group-color]');name.setCustomValidity('');
   if(color.value==='new'&&[...list.children].some(group=>group.querySelector('[data-group-name]').value.trim().toLocaleLowerCase()===name.value.trim().toLocaleLowerCase()))name.setCustomValidity('This color is already listed. Edit its existing entry to add sizes.');
   for(const input of active.querySelectorAll('input,select,textarea'))if(!input.disabled&&!input.checkValidity()){input.reportValidity();return;}
   const bytes=[...form.querySelectorAll('input[type=file]')].reduce((n,input)=>n+[...input.files].reduce((sum,file)=>sum+file.size,0),0);
   if(bytes>6*1024*1024){error.textContent='Keep combined photos under 6 MB. Choose smaller files.';error.hidden=false;return;}
   if(marker)marker.replaceWith(active);else list.append(active);
   active.hidden=true;active=null;marker=null;snapshot=null;updateColors();summaries();dialog.close();addColor.focus();
  }
  workspace.addEventListener('input',event=>{if(event.target.matches('[data-group-name]'))event.target.setCustomValidity('');});
  addColor.addEventListener('click',()=>openDraft(null,addColor));confirm.addEventListener('click',saveDraft);
  dialog.querySelectorAll('[data-draft-close]').forEach(button=>button.addEventListener('click',cancelDraft));
  dialog.addEventListener('cancel',event=>{event.preventDefault();cancelDraft();});
  dialog.addEventListener('keydown',event=>{if(event.key==='Enter'&&event.target.matches('input:not([type=file])')){event.preventDefault();saveDraft();}});
  form.addEventListener('submit',event=>{if(dialog.open){event.preventDefault();saveDraft();}});
  form.addEventListener('invalid',event=>{const group=event.target.closest('[data-variant-group]');if(group&&group.hidden&&!dialog.open)openDraft(group,addColor);},true);
  form.querySelector('#catalog-price')?.addEventListener('input',summaries);
  summaries();
 }
 form.addEventListener('change',event=>{if(event.target.type==='file')form.querySelectorAll('input[type=file]').forEach(input=>input.setCustomValidity(''));});
 form.addEventListener('submit',event=>{const files=[...form.querySelectorAll('input[type=file]')];const bytes=files.reduce((sum,input)=>sum+[...input.files].reduce((n,file)=>n+file.size,0),0);if(bytes>6*1024*1024){event.preventDefault();files[0].setCustomValidity('Keep combined photos under 6 MB. Choose smaller images.');files[0].reportValidity();}});
 window.addEventListener('pagehide',()=>urls.forEach(url=>URL.revokeObjectURL(url)));
});
