(() => {
    document.addEventListener('click',event=>{
        const link=event.target.closest('a[href^="#"]');if(!link)return;
        const id=link.getAttribute('href').slice(1),target=document.getElementById(id);if(!target)return;
        if(target.matches('details'))target.open=true;
        const details=target.closest('details');if(details)details.open=true;
        target.tabIndex=-1;
        requestAnimationFrame(()=>target.focus({preventScroll:true}));
    });
    if(document.body.classList.contains('admin-page'))return;
    const dialog=document.createElement('dialog');dialog.className='flow-confirm';dialog.setAttribute('aria-labelledby','flow-confirm-title');dialog.setAttribute('aria-describedby','flow-confirm-copy');
    dialog.innerHTML='<h2 id="flow-confirm-title">Cancel this order?</h2><p id="flow-confirm-copy">The order will be closed and any reserved stock released. Refunds are handled separately by VELTRA.</p><div class="flow-confirm-actions"><button type="button" class="request-secondary" data-flow-keep autofocus>Keep order</button><button type="button" class="request-primary" data-flow-confirm>Confirm cancellation</button></div>';
    document.body.append(dialog);
    let pending=null,approved=false,trigger=null;
    document.addEventListener('submit',event=>{
        if(approved||event.defaultPrevented||event.submitter?.name!=='action'||event.submitter.value!=='cancel'||!event.target.querySelector('[name="order_kind"]'))return;
        event.preventDefault();pending={form:event.target,button:event.submitter};trigger=event.submitter;dialog.showModal();
    });
    dialog.addEventListener('click',event=>{if(event.target!==dialog)return;const bounds=dialog.getBoundingClientRect();if(event.clientX<bounds.left||event.clientX>bounds.right||event.clientY<bounds.top||event.clientY>bounds.bottom)dialog.close();});
    const keep=dialog.querySelector('[data-flow-keep]'),apply=dialog.querySelector('[data-flow-confirm]');
    keep.addEventListener('click',()=>dialog.close());
    apply.addEventListener('click',()=>{if(!pending)return;const submission=pending;approved=true;dialog.close();submission.form.requestSubmit(submission.button);approved=false;});
    dialog.addEventListener('close',()=>{trigger?.focus();pending=null;});
    dialog.addEventListener('keydown',event=>{if(event.key!=='Tab')return;if(event.shiftKey&&document.activeElement===keep){event.preventDefault();apply.focus();}else if(!event.shiftKey&&document.activeElement===apply){event.preventDefault();keep.focus();}});
})();
