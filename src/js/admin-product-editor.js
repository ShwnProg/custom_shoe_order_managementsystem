(() => {
    const workspace=document.querySelector('[data-product-workspace]');
    if(workspace){
        const links=[...workspace.querySelectorAll('[data-editor-section]')],panels=[...workspace.querySelectorAll('[data-editor-panel]')];
        const show=(section,updateUrl=false)=>{
            links.forEach(link=>{if(link.dataset.editorSection===section)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
            panels.forEach(panel=>panel.hidden=panel.dataset.editorPanel!==section);
            if(updateUrl){const link=links.find(link=>link.dataset.editorSection===section);history.replaceState(null,'',link.href);}
        };
        links.forEach(link=>link.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;event.preventDefault();show(link.dataset.editorSection,true);}));
        if(location.hash==='#product-variants'&&!document.querySelector('[data-admin-message="error"]'))show('variants');
        // Keep native validation visible if a browser targets a field in the other section.
        workspace.addEventListener('invalid',event=>{const panel=event.target.closest('[data-editor-panel]');if(panel)show(panel.dataset.editorPanel);},true);
    }
    const addDialog=document.querySelector('[data-variant-add-modal]'),addShell=document.querySelector('[data-variant-add-shell]');
    if(addDialog&&addShell&&typeof addDialog.showModal==='function'){
        const trigger=document.querySelector('[data-open-variant-add]'),addForm=addShell.querySelector('form');
        let returnTo=trigger,saving=false;
        addDialog.querySelector('[data-variant-modal-body]').append(addShell);addShell.hidden=false;
        const open=source=>{returnTo=source||trigger;if(!addDialog.open)addDialog.showModal();addForm.querySelector('select,input:not([type=hidden])')?.focus();};
        trigger?.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;event.preventDefault();open(trigger);});
        addDialog.querySelectorAll('[data-close-variant-add]').forEach(button=>button.addEventListener('click',event=>{event.preventDefault();if(!saving)addDialog.close();}));
        addDialog.addEventListener('cancel',event=>{if(saving)event.preventDefault();});
        addDialog.addEventListener('close',()=>returnTo?.focus());
        addForm.addEventListener('submit',event=>{if(event.defaultPrevented)return;saving=true;addDialog.querySelector('.variant-add-modal__close').disabled=true;});
        if(addShell.dataset.autoOpen==='true')open(trigger);
    }
    const form = document.querySelector('[data-product-editor]');
    if (!form) return;
    const file = form.querySelector('[data-product-file]');
    const photo = form.querySelector('[data-product-photo]');
    const empty = form.querySelector('[data-product-photo-empty]');
    const status = form.querySelector('[data-product-file-status]');
    const error = form.querySelector('[data-product-photo-error]');
    const undo = form.querySelector('[data-product-photo-undo]');
    const original = photo.getAttribute('src') || '';
    const originalStatus = status.textContent;
    let objectUrl;
    const release = () => { if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = undefined; };
    function previewMainColor(){
        if(!form.hasAttribute('data-new-product')||file.files.length)return;
        release();
        const selected=form.querySelector('[data-group-list] > [data-variant-group] [data-group-photo]')?.files[0];
        const valid=selected&&['image/jpeg','image/png','image/webp'].includes(selected.type)&&selected.size>0&&selected.size<=2*1024*1024;
        photo.hidden=!valid;empty.hidden=!!valid;undo.hidden=true;
        if(valid){objectUrl=URL.createObjectURL(selected);photo.src=objectUrl;photo.alt='Product color photo used as cover';status.textContent='Using the product color photo as the cover.';}
        else{photo.removeAttribute('src');status.textContent=originalStatus;}
    }
    const restore = () => {
        release();
        file.value = '';
        photo.hidden = !original;
        photo.alt = original ? 'Current product cover' : 'Selected product cover';
        empty.hidden = !!original;
        if (original) photo.src = original; else photo.removeAttribute('src');
        status.textContent = originalStatus;
        undo.hidden = true;
        previewMainColor();
    };
    file.addEventListener('change', () => {
        release();
        error.hidden = true;
        file.removeAttribute('aria-invalid');
        const selected = file.files[0];
        if (!selected) { restore(); return; }
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) || selected.size > 2 * 1024 * 1024 || selected.size === 0) {
            restore();
            error.textContent = 'Choose a JPG, PNG or WebP photo up to 2 MB.';
            error.hidden = false;
            file.setAttribute('aria-invalid', 'true');
            return;
        }
        objectUrl = URL.createObjectURL(selected);
        photo.src = objectUrl;
        photo.alt = 'Selected product cover';
        photo.hidden = false;
        empty.hidden = true;
        status.textContent = `${selected.name} · ${(selected.size / 1024).toFixed(0)} KB · Ready to save`;
        undo.hidden = false;
    });
    photo.addEventListener('error', () => {
        if (file.files.length) {
            restore();
            error.textContent = 'This photo could not be opened. Please choose another image.';
            error.hidden = false;
        } else {
            photo.hidden = true;
            empty.hidden = false;
        }
    });
    undo.addEventListener('click', () => {
        restore();
        error.hidden = true;
        file.removeAttribute('aria-invalid');
        file.focus();
    });
    if(form.hasAttribute('data-new-product')){
        form.addEventListener('change',event=>{if(event.target.matches('[data-group-photo]'))previewMainColor();});
        const groups=form.querySelector('[data-group-list]');
        if(groups){const observer=new MutationObserver(previewMainColor);observer.observe(groups,{childList:true});window.addEventListener('pagehide',()=>observer.disconnect());}
    }
    window.addEventListener('pagehide', release);
})();
