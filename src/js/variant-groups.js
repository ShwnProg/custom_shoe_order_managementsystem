document.querySelectorAll('[data-variant-groups]').forEach(workspace=>{
 const form=workspace.closest('form'),list=workspace.querySelector('[data-group-list]'),addColor=workspace.querySelector('[data-add-group]');
 const urls=new Map();let nextColor=Math.max(100,...[...list.children].map(group=>Number(group.querySelector('[data-group-color]').name.match(/groups\[(\d+)\]/)?.[1]||0)+1));
 const updateColors=()=>{addColor.disabled=list.children.length>=8;list.querySelectorAll('[data-group-title]').forEach((title,i)=>title.textContent=`Color ${i+1}`);list.querySelectorAll('[data-remove-group]').forEach(button=>button.hidden=list.children.length===1);};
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
   group.querySelector('[data-group-total]').textContent=filled.length?`${filled.length} ${filled.length===1?'size':'sizes'} · ${filled.reduce((sum,row)=>sum+(Number(row.querySelector('[data-size-quantity]').value)||0),0)} pairs starting stock`:'Enter a size and its starting quantity.';
  };
  const bindRow=row=>{row.querySelector('[data-size-select]').addEventListener('input',updateRows);row.querySelector('[data-size-quantity]').addEventListener('input',updateRows);row.querySelector('[data-remove-size]').addEventListener('click',()=>{if(sizes.children.length>1){row.remove();updateRows();addSize.focus();}});};
  [...sizes.children].forEach(bindRow);
  const updateColor=()=>{const isNew=color.value==='new';fresh.hidden=!isNew;fresh.querySelectorAll('input').forEach(input=>input.disabled=!isNew);name.required=isNew;const used=usedSizes();sizes.querySelectorAll('[data-size-select]').forEach(select=>{select.setCustomValidity('');});updateRows();};
  color.addEventListener('change',updateColor);updateColor();
  addSize.addEventListener('click',()=>{if(addSize.disabled)return;const template=document.createElement('template');template.innerHTML=group.querySelector('[data-size-template]').innerHTML.replaceAll('__ROW__',String(nextRow++));const row=template.content.firstElementChild;sizes.append(row);bindRow(row);updateRows();row.querySelector('[data-size-select]').focus();});
  group.querySelector('[data-remove-group]').addEventListener('click',()=>{if(list.children.length<=1)return;if(urls.has(group))URL.revokeObjectURL(urls.get(group));group.remove();updateColors();addColor.focus();});
  const photo=group.querySelector('[data-group-photo]'),image=group.querySelector('[data-group-image]'),empty=group.querySelector('[data-group-photo-empty]'),error=group.querySelector('[data-group-photo-error]');
  photo.addEventListener('change',()=>{if(urls.has(group)){URL.revokeObjectURL(urls.get(group));urls.delete(group);}error.hidden=true;const file=photo.files[0];image.hidden=true;empty.hidden=false;if(!file)return;if(!['image/jpeg','image/png','image/webp'].includes(file.type)||!file.size||file.size>2*1024*1024){photo.value='';error.textContent='Choose a JPG, PNG or WebP photo up to 2 MB.';error.hidden=false;return;}const url=URL.createObjectURL(file);urls.set(group,url);image.src=url;image.hidden=false;empty.hidden=true;});
 };
 [...list.children].forEach(bind);updateColors();
 addColor.addEventListener('click',()=>{if(addColor.disabled)return;const template=document.createElement('template');template.innerHTML=workspace.querySelector('[data-group-template]').innerHTML.replaceAll('__INDEX__',String(nextColor++));const group=template.content.firstElementChild;list.append(group);bind(group);updateColors();group.querySelector('input:not([type=hidden])').focus();});
 form.addEventListener('change',event=>{if(event.target.type==='file')form.querySelectorAll('input[type=file]').forEach(input=>input.setCustomValidity(''));});
 form.addEventListener('submit',event=>{const files=[...form.querySelectorAll('input[type=file]')];const bytes=files.reduce((sum,input)=>sum+[...input.files].reduce((n,file)=>n+file.size,0),0);if(bytes>6*1024*1024){event.preventDefault();files[0].setCustomValidity('Keep combined photos under 6 MB. Choose smaller images.');files[0].reportValidity();}});
 window.addEventListener('pagehide',()=>urls.forEach(url=>URL.revokeObjectURL(url)));
});
