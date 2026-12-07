(() => {
    let dialog, opener, backdropPress;

    function createViewer() {
        const viewer = document.createElement('dialog');
        viewer.className = 'image-preview-dialog';
        viewer.setAttribute('aria-labelledby', 'image-preview-title');
        viewer.innerHTML = `
            <header class="image-preview-header">
                <h2 id="image-preview-title">Image preview</h2>
                <button class="image-preview-close" type="button" aria-label="Close image preview" autofocus>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
                    Close
                </button>
            </header>
            <div class="image-preview-stage"><img alt="" hidden></div>
            <p class="image-preview-status" role="status"></p>`;
        const close = viewer.querySelector('button');
        const stage = viewer.querySelector('.image-preview-stage');
        const image = stage.querySelector('img');
        const status = viewer.querySelector('[role="status"]');
        const backdrop = event => {
            if (event.target !== viewer) return false;
            const bounds = viewer.getBoundingClientRect();
            return event.clientX < bounds.left || event.clientX >= bounds.right ||
                event.clientY < bounds.top || event.clientY >= bounds.bottom;
        };
        close.addEventListener('click', () => viewer.close());
        viewer.addEventListener('pointerdown', event => { backdropPress = backdrop(event); });
        viewer.addEventListener('click', event => {
            if (backdropPress && backdrop(event)) viewer.close();
            backdropPress = false;
        });
        image.addEventListener('load', () => {
            if (!viewer.open) return;
            status.textContent = '';
            stage.hidden = image.hidden = false;
        });
        image.addEventListener('error', () => {
            if (!viewer.open) return;
            stage.hidden = image.hidden = true;
            status.textContent = 'This image could not load. Close the preview and try again.';
        });
        viewer.addEventListener('close', () => {
            if (viewer.open) return;
            image.removeAttribute('src');
            status.textContent = '';
            backdropPress = false;
            if (opener?.isConnected) opener.focus({ preventScroll: true });
            opener = null;
        });
        document.body.append(viewer);
        return viewer;
    }

    document.addEventListener('click', event => {
        const trigger = event.target.closest('[data-image-preview]');
        if (!trigger || event.defaultPrevented || event.button !== 0 ||
            event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const thumbnail = trigger.querySelector('img');
        const source = trigger.getAttribute('href') || thumbnail?.getAttribute('src');
        if (!source || typeof HTMLDialogElement === 'undefined' ||
            typeof HTMLDialogElement.prototype.showModal !== 'function') return;
        event.preventDefault();
        dialog ??= createViewer();
        if (dialog.open) return;
        opener = trigger;
        const title = trigger.dataset.imagePreview || thumbnail?.alt || trigger.textContent.trim() || 'Image preview';
        const stage = dialog.querySelector('.image-preview-stage');
        const image = stage.querySelector('img');
        const cropped = trigger.hasAttribute('data-image-preview-crop') && thumbnail?.hasAttribute('style');
        stage.classList.toggle('is-cropped', cropped);
        stage.hidden = image.hidden = true;
        image.style.cssText = cropped ? thumbnail.style.cssText : '';
        image.alt = thumbnail?.alt || title;
        dialog.querySelector('h2').textContent = title;
        dialog.querySelector('[role="status"]').textContent = 'Loading image…';
        dialog.showModal();
        image.src = source;
    });
})();
