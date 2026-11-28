// Both audiences use the same authenticated fragment and current session.
(() => {
    const toggle=document.querySelector('[data-notification-toggle], [data-admin-notification-toggle]');
    const panel=document.querySelector('[data-notification-panel], [data-admin-notification-panel]');
    if(!toggle||!panel?.dataset.refreshUrl)return;
    let loading=false,expired=false;
    const status=message=>{
        let node=panel.querySelector('[data-refresh-status]');
        if(!node){node=document.createElement('p');node.dataset.refreshStatus='';node.className='notification-refresh-status';node.setAttribute('role','status');panel.prepend(node);}
        node.textContent=message;
    };
    async function refresh(explicit=false){
        if(loading||expired||document.hidden)return;
        loading=true;panel.setAttribute('aria-busy','true');
        if(explicit)status('Checking for updates…');
        try{
            const response=await fetch(panel.dataset.refreshUrl,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:AbortSignal.timeout(12000)});
            const data=await response.json();
            if(response.status===401)expired=true;
            if(!response.ok||!data.success)throw Error(data.message||'Updates could not refresh.');
            // Avoid interrupting someone tabbing through an open notification.
            if(explicit||!panel.contains(document.activeElement))panel.innerHTML=data.html;
            let badge=toggle.querySelector('[data-notification-count], .admin-unread-count');
            if(!badge&&toggle.hasAttribute('data-admin-notification-toggle')){badge=document.createElement('span');badge.className='admin-unread-count';badge.setAttribute('aria-hidden','true');toggle.append(badge);}
            if(badge){badge.textContent=data.unread>99?'99+':String(data.unread);badge.hidden=data.unread===0;}
            if(toggle.hasAttribute('data-admin-notification-toggle'))toggle.setAttribute('aria-label',`Notifications, ${data.unread} unread`);
            else toggle.setAttribute('aria-description',`${data.unread} unread updates`);
        }catch(error){
            status(expired?'Your session expired. Sign in again to see new updates.':'Couldn’t refresh updates. Close and reopen Notifications to retry. Previously loaded updates are shown below.');
        }finally{loading=false;panel.removeAttribute('aria-busy');}
    }
    toggle.addEventListener('click',()=>{if(!panel.hidden)refresh(true);});
    window.addEventListener('focus',()=>refresh());
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
    setInterval(()=>refresh(),30000);
})();
