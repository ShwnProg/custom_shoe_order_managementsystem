const recovery = document.getElementById('operation-form-recovery');
const kind=document.getElementById('entry-kind'),date=document.getElementById('entry-date');
const updateEntryDate=()=>{if(kind&&date){date.disabled=kind.value==='refund';date.required=kind.value!=='refund';}};
if(kind&&date)kind.addEventListener('change',updateEntryDate);
if (recovery) {
  try {
    const saved=JSON.parse(recovery.textContent);
    const form=[...document.forms].find(f=>[...f.elements].some(e=>e.name==='action'&&e.value===saved.action)&&(!saved.id||(f.elements.namedItem('order_id')||f.elements.namedItem('request'))?.value===String(saved.id)));
    if(form){for(const element of form.elements){if(!element.name||element.readOnly||['hidden','file','submit','button'].includes(element.type))continue;const value=saved.values[element.name.replace(/\[\]$/,'')];if(element.type==='checkbox'){element.checked=Array.isArray(value)?value.includes(element.value):String(value??'')===element.value;continue;}if(value===undefined)continue;element.value=value;}form.closest('details')?.setAttribute('open','');}
  } catch { /* A failed restoration never changes the saved server record. */ }
}
updateEntryDate();
