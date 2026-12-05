(() => {
    const backdropDismiss = (dialog, canClose, onDismiss) => {
        dialog.addEventListener('click', event => {
            if (event.target !== dialog || !canClose()) return;
            const rect = dialog.getBoundingClientRect();
            const outside = event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
            if (outside) onDismiss();
        });
    };

    // Manage Sizes toggle button synced with collapsed <details>
    document.querySelectorAll('[data-toggle-sizes]').forEach(button => {
        const colorId = button.dataset.toggleSizes;
        const details = document.querySelector(`[data-color-sizes="${colorId}"]`);
        if (!details) return;
        const sync = () => {
            button.setAttribute('aria-expanded', String(details.open));
            const label = button.querySelector('span');
            if (label) label.textContent = details.open ? 'Hide Sizes' : 'Manage Sizes';
        };
        button.addEventListener('click', () => {
            details.open = !details.open;
            sync();
        });
        details.addEventListener('toggle', sync);
        sync();
    });

    // Inline Edit Color fallback photo preview & remove
    const inlineColorPhoto = document.querySelector('#color-photo');
    if (inlineColorPhoto) {
        const container = inlineColorPhoto.closest('.admin-variant-photo');
        const preview = container.querySelector('.admin-variant-photo__preview');
        const removeBtn = container.querySelector('[data-inline-color-photo-remove]');
        const removeInput = inlineColorPhoto.closest('form')?.querySelector('[data-remove-color-photo-input]');
        const original = preview.innerHTML;
        const error = document.createElement('p');
        error.className = 'admin-field-error';
        error.setAttribute('role', 'alert');
        error.hidden = true;
        inlineColorPhoto.after(error);
        let previewUrl;
        inlineColorPhoto.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            preview.innerHTML = original;
            error.hidden = true;
            if (removeInput) removeInput.value = '0';
            const file = inlineColorPhoto.files[0];
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024 || !file.size) {
                inlineColorPhoto.value = '';
                error.textContent = 'Choose a JPG, PNG or WebP photo up to 2 MB.';
                error.hidden = false;
                return;
            }
            previewUrl = URL.createObjectURL(file);
            const image = document.createElement('img');
            image.alt = 'New shared color photo';
            image.src = previewUrl;
            preview.replaceChildren(image);
        });
        removeBtn?.addEventListener('click', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            inlineColorPhoto.value = '';
            if (removeInput) removeInput.value = '1';
            preview.innerHTML = '<span>Photo will be removed on save</span>';
            removeBtn.hidden = true;
        });
    }

    // Edit Color Modal
    const colorDialog = document.querySelector('[data-color-edit-modal]');
    if (colorDialog && typeof colorDialog.showModal === 'function') {
        const form = colorDialog.querySelector('[data-color-edit-form]');
        const idInput = form.querySelector('[data-modal-color-id]');
        const versionInput = form.querySelector('[data-modal-color-version]');
        const nameInput = form.querySelector('[data-modal-color-name]');
        const swatchInput = form.querySelector('[data-modal-color-swatch]');
        const photoInput = form.querySelector('[data-modal-color-photo]');
        const preview = form.querySelector('[data-modal-color-preview]');
        const photoBtnLabel = form.querySelector('[data-modal-color-photo-btn]');
        const undoBtn = form.querySelector('[data-modal-color-photo-undo]');
        const removeBtn = form.querySelector('[data-modal-color-photo-remove]');
        const removeInput = form.querySelector('[data-modal-remove-color-photo]');
        const errorEl = form.querySelector('[data-modal-color-photo-error]');

        let returnTo = null;
        let saving = false;
        let previewUrl = null;
        let originalPhoto = '';
        let originalStyle = '';
        let hasUploaded = false;

        const release = () => { if (previewUrl) { URL.revokeObjectURL(previewUrl); previewUrl = null; } };
        const renderOriginalPreview = () => {
            release();
            photoInput.value = '';
            removeInput.value = '0';
            errorEl.hidden = true;
            if (originalPhoto) {
                const img = document.createElement('img');
                img.src = originalPhoto;
                img.alt = (nameInput.value || 'Color') + ' shoe';
                if (originalStyle) img.setAttribute('style', originalStyle);
                preview.replaceChildren(img);
                photoBtnLabel.textContent = 'Replace photo';
            } else {
                const span = document.createElement('span');
                span.textContent = 'No color photo yet';
                preview.replaceChildren(span);
                photoBtnLabel.textContent = 'Choose photo';
            }
            undoBtn.hidden = true;
            removeBtn.hidden = !hasUploaded;
        };

        const closeDialog = () => { if (!saving && colorDialog.open) colorDialog.close(); };

        document.querySelectorAll('[data-open-color-edit]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                returnTo = link;
                idInput.value = link.dataset.colorId || '';
                versionInput.value = link.dataset.colorVersion || '';
                nameInput.value = link.dataset.colorName || '';
                swatchInput.value = link.dataset.colorSwatch || '#8c6c51';
                originalPhoto = link.dataset.colorPhoto || '';
                originalStyle = link.dataset.colorPhotoStyle || '';
                hasUploaded = link.dataset.colorHasUploaded === '1';
                renderOriginalPreview();
                colorDialog.showModal();
                nameInput.focus();
            });
        });

        photoInput.addEventListener('change', () => {
            release();
            errorEl.hidden = true;
            const file = photoInput.files[0];
            if (!file) { renderOriginalPreview(); return; }
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || !file.size || file.size > 2 * 1024 * 1024) {
                renderOriginalPreview();
                errorEl.textContent = 'Choose a JPG, PNG or WebP photo up to 2 MB.';
                errorEl.hidden = false;
                return;
            }
            removeInput.value = '0';
            previewUrl = URL.createObjectURL(file);
            const img = document.createElement('img');
            img.src = previewUrl;
            img.alt = 'New shared color photo';
            preview.replaceChildren(img);
            photoBtnLabel.textContent = 'Replace photo';
            undoBtn.hidden = false;
            removeBtn.hidden = true;
        });

        undoBtn.addEventListener('click', () => { renderOriginalPreview(); });
        removeBtn.addEventListener('click', () => {
            release();
            photoInput.value = '';
            removeInput.value = '1';
            const span = document.createElement('span');
            span.textContent = 'Shared photo will be removed on save';
            preview.replaceChildren(span);
            photoBtnLabel.textContent = 'Choose photo';
            removeBtn.hidden = true;
            undoBtn.hidden = false;
        });

        colorDialog.querySelectorAll('[data-close-color-edit]').forEach(btn => btn.addEventListener('click', closeDialog));
        colorDialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
        backdropDismiss(colorDialog, () => !saving, closeDialog);
        colorDialog.addEventListener('close', () => { release(); returnTo?.focus(); });
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            saving = true;
            colorDialog.querySelectorAll('[data-close-color-edit]').forEach(btn => { btn.disabled = true; });
        });
    }

    // Edit Size Modal
    const sizeDialog = document.querySelector('[data-size-edit-modal]');
    if (sizeDialog && typeof sizeDialog.showModal === 'function') {
        const form = sizeDialog.querySelector('[data-size-edit-form]');
        const idInput = form.querySelector('[data-modal-variant-id]');
        const versionInput = form.querySelector('[data-modal-variant-version]');
        const colorInput = form.querySelector('[data-modal-size-color-id]');
        const stockInput = form.querySelector('[data-modal-original-stock]');
        const sizeInput = form.querySelector('[data-modal-size-value]');
        const overrideInput = form.querySelector('[data-modal-price-override]');
        const resetPriceBtn = form.querySelector('[data-modal-reset-price]');
        const subtitle = sizeDialog.querySelector('[data-modal-size-subtitle]');
        const stockLabel = form.querySelector('[data-modal-stock-label]');
        const stockLink = form.querySelector('[data-modal-stock-link]');

        let returnTo = null;
        let saving = false;

        const syncResetButton = () => {
            resetPriceBtn.hidden = overrideInput.readOnly || overrideInput.value.trim() === '';
        };
        const closeDialog = () => { if (!saving && sizeDialog.open) sizeDialog.close(); };

        document.querySelectorAll('[data-open-size-edit]').forEach(link => {
            link.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                returnTo = link;
                idInput.value = link.dataset.variantId || '';
                versionInput.value = link.dataset.variantVersion || '';
                colorInput.value = link.dataset.colorId || '';
                stockInput.value = link.dataset.stockQty || '0';
                sizeInput.value = link.dataset.sizeValue || '';
                overrideInput.value = link.dataset.priceOverride || '';
                const qty = Number(link.dataset.stockQty || 0);
                subtitle.textContent = `${link.dataset.colorName || 'Color'} · Size ${link.dataset.sizeValue || ''}`;
                stockLabel.textContent = `${qty} ${qty === 1 ? 'pair' : 'pairs'}`;
                stockLink.href = link.dataset.stockUrl || '#';
                syncResetButton();
                sizeDialog.showModal();
                sizeInput.focus();
            });
        });

        overrideInput.addEventListener('input', syncResetButton);
        resetPriceBtn.addEventListener('click', () => {
            overrideInput.value = '';
            syncResetButton();
            overrideInput.focus();
        });

        sizeDialog.querySelectorAll('[data-close-size-edit]').forEach(btn => btn.addEventListener('click', closeDialog));
        sizeDialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
        backdropDismiss(sizeDialog, () => !saving, closeDialog);
        sizeDialog.addEventListener('close', () => returnTo?.focus());
        form.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            saving = true;
            sizeDialog.querySelectorAll('[data-close-size-edit]').forEach(btn => { btn.disabled = true; });
        });
    }
})();
