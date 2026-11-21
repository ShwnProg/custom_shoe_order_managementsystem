import {getTemplate} from './data.js';
import {defaultDesign} from './state.js';
import {createViewer} from './viewer.js';
export async function refreshTemplatePreview(img,template){
  if(!template?.componentDefaults)return;
  const key='veltra_template_preview:'+template.id,version=template.presentationVersion;
  img.style.display='none';const status=document.createElement('span');status.textContent='Loading current starting design…';status.setAttribute('role','status');img.after(status);
  let host,viewer;
  try{
    let cached;try{cached=JSON.parse(sessionStorage.getItem(key)||'null');}catch{}
    if(cached?.version===version)img.src=cached.image;
    else{
      host=document.createElement('div');host.style.cssText='position:fixed;left:-10000px;top:0;width:800px;height:600px';document.body.append(host);
      viewer=await createViewer(host,template);await viewer.apply(defaultDesign(template.id));const result=viewer.capture({width:800,height:600});img.src=result;
      try{sessionStorage.setItem(key,JSON.stringify({version,image:result}));}catch{}
    }
    await img.decode();img.style.display='';status.remove();
  }catch{status.textContent='Open the editor to view this starting design.';}
  finally{viewer?.dispose();host?.remove();}
}
for(const img of document.querySelectorAll('[data-template-preview]'))refreshTemplatePreview(img,getTemplate(Number(img.dataset.templatePreview)));
