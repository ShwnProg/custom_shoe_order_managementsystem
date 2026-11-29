(() => {
    const fallback = document.querySelector('[data-admin-message]');
    if (!window.Swal) { if(fallback) fallback.hidden=false; return; }
    window.addEventListener('pagehide', () => Swal.close());
    document.addEventListener('submit', () => { if(Swal.getPopup()?.classList.contains('swal2-toast')) Swal.close(); }, true);
    const guide = document.querySelector('[data-payment-guide]');
    const trigger = guide?.querySelector('summary');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const common = {
        buttonsStyling: false,
        showCloseButton: true,
        closeButtonAriaLabel: 'Dismiss message',
        customClass: { popup: 'veltra-message', confirmButton: 'veltra-message-button' },
        ...(reducedMotion ? { showClass: { popup: '' }, hideClass: { popup: '' } } : {}),
    };
    const showGuide = () => {
        Swal.fire({
            ...common,
            titleText: 'How payments work',
            html: guide.querySelector('[data-payment-guide-copy]').innerHTML,
            icon: 'info',
            confirmButtonText: 'Got it',
            returnFocus: false,
            didClose: () => trigger.focus(),
        });
    };
    const toast = (options) => Swal.fire({
        ...common,
        toast: true,
        position: 'bottom-end',
        width: 'min(438px, 100vw)',
        showConfirmButton: false,
        ...options,
        didOpen: (popup) => {
            // Toasts announce updates without taking focus away from the form.
            popup.setAttribute('role', options.icon === 'error' ? 'alert' : 'status');
            popup.setAttribute('aria-live', options.icon === 'error' ? 'assertive' : 'polite');
            popup.addEventListener('mouseenter', () => Swal.stopTimer());
            popup.addEventListener('mouseleave', () => { if (!popup.contains(document.activeElement)) Swal.resumeTimer(); });
            popup.addEventListener('focusin', () => Swal.stopTimer());
            popup.addEventListener('focusout', (event) => { if (!popup.contains(event.relatedTarget) && !popup.matches(':hover')) Swal.resumeTimer(); });
        },
    });
    if (guide) trigger.addEventListener('click', (event) => {
        event.preventDefault();
        showGuide();
    });
    const flash = document.querySelector('[data-admin-message="error"]') || document.querySelector('[data-admin-message]');
    if (flash) {
        const error = flash.dataset.adminMessage === 'error';
        const message = flash.textContent.trim();
        // Keep longer errors in a readable modal, never shorten validation feedback.
        const result = toast({
            icon: error ? 'error' : 'success',
            titleText: error ? 'Changes need attention' : 'Changes saved',
            text: !error && message === 'Changes saved.' ? undefined : message,
            timer: error ? undefined : 6500,
            timerProgressBar: !error,
            showConfirmButton: error,
            confirmButtonText: 'View message',
        });
        flash.hidden = true;
        flash.dataset.messageConsumed = 'true';
        result.then(({ isConfirmed }) => {
            if (isConfirmed) Swal.fire({ ...common, icon: 'error', titleText: 'Changes need attention', text: message, confirmButtonText: 'Got it' });
        });
        return;
    }
    if (!guide) return;
    const key = 'veltra.payment-guide.v1';
    try { if (sessionStorage.getItem(key)) return; } catch {}
    toast({
        icon: 'info',
        titleText: 'Payments, made simple',
        text: 'Stripe confirms card payments automatically. Eligible delivery orders can use COD.',
        showConfirmButton: true,
        confirmButtonText: 'View details',
    }).then(({ isConfirmed }) => { if (isConfirmed) showGuide(); });
    try { sessionStorage.setItem(key, 'seen'); } catch {}
})();
