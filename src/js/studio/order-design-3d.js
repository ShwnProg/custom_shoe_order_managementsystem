const opener = document.querySelector('[data-order-3d-open]');
const dialog = document.querySelector('[data-order-3d-dialog]');
if (opener && dialog) {
    const host = dialog.querySelector('[data-order-3d-canvas]');
    const status = dialog.querySelector('[data-order-3d-status]');
    const controls = dialog.querySelector('[data-order-3d-controls]');
    const retry = dialog.querySelector('[data-order-3d-retry]');
    let viewer, generation = 0, request;
    const messageError = message => Object.assign(new Error(message), { userFacing: true });
    function dispose() {
        generation++; request?.abort(); viewer?.dispose(); viewer = null;
        host.replaceChildren(); controls.hidden = true;
    }
    async function load() {
        dispose();
        const current = generation;
        request = new AbortController();
        retry.hidden = true;
        status.textContent = 'Loading the saved 3D design…';
        host.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(opener.dataset.designUrl, { credentials: 'same-origin', cache: 'no-store', signal: request.signal, headers: { Accept: 'application/json' } });
            if (!(response.headers.get('content-type') || '').includes('application/json')) throw messageError('Your session may have expired. Reload the order and sign in again.');
            const data = await response.json();
            if (!response.ok) throw messageError(data.error || 'The saved design could not be loaded.');
            const [{ templates, options }, { createViewer }] = await Promise.all([import('./data.js'), import('./viewer.js')]);
            if (current !== generation || !dialog.open) return;
            const template = templates.find(item => item.id === data.config?.templateId);
            if (!template) throw messageError('This saved model is unavailable. Please use the submitted image and design specifications.');
            // Never silently render a default color or material for an unavailable saved choice.
            for (const selection of data.config.selections || []) for (const [field, kind] of [['colorOptionId','color'],['finishOptionId','finish'],['patternOptionId','pattern']]) {
                if (!options.some(option => option.id === selection[field] && option.componentId === selection.componentId && option.kind === kind && option.enabled)) throw messageError('A saved material is unavailable in 3D. Please use the submitted image and design specifications.');
            }
            const created = await createViewer(host, template, { onError: () => {
                if (current === generation) { status.textContent = 'The 3D view was interrupted. Retry or use the submitted image.'; retry.hidden = false; }
            } });
            if (current !== generation || !dialog.open) { created.dispose(); return; }
            viewer = created;
            await viewer.apply(data.config);
            if (current !== generation || !dialog.open) return;
            viewer.setAuto(false);
            dialog.querySelector('[data-order-3d-meta]').textContent = `${data.name} · ${data.template}${data.size ? ' · Size ' + data.size : ''} · Qty ${data.quantity}`;
            status.textContent = 'Saved order design loaded. View only.';
            controls.hidden = false;
        } catch (error) {
            if (current !== generation || error.name === 'AbortError') return;
            viewer?.dispose(); viewer = null; host.replaceChildren();
            status.textContent = error.userFacing ? error.message : 'The 3D view could not load. Check your connection and browser 3D support, then retry. The submitted image is still available.';
            retry.hidden = false;
        } finally { if (current === generation) host.removeAttribute('aria-busy'); }
    }
    opener.addEventListener('click', () => { dialog.showModal(); load(); });
    dialog.querySelector('[data-order-3d-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => { dispose(); opener.focus(); });
    retry.addEventListener('click', load);
    controls.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (button?.hasAttribute('data-order-3d-view')) viewer?.preset(button.getAttribute('data-order-3d-view'));
        if (button?.hasAttribute('data-order-3d-zoom')) viewer?.zoom(Number(button.getAttribute('data-order-3d-zoom')));
    });
    window.addEventListener('pagehide', dispose);
}
