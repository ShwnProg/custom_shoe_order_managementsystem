(() => {
    const backdropDismiss = (dialog, canClose, onDismiss) => {
        dialog.addEventListener('click', event => {
            if (event.target !== dialog || !canClose()) return;
            const rect = dialog.getBoundingClientRect();
            const outside = event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
            if (outside) onDismiss();
        });
    };

    // Category filter auto-submit on change in Product List
    const filterForm = document.querySelector('[data-product-filter-form]');
    if (filterForm) {
        filterForm.querySelectorAll('#product-category-filter, #catalog-state').forEach(select => select.addEventListener('change', () => filterForm.requestSubmit()));
    }

    // Compact Category Management modal on Product List
    const categoryDialog = document.querySelector('[data-category-modal]');
    const categoryOpenBtn = document.querySelector('[data-open-category-modal]');
    if (categoryDialog && typeof categoryDialog.showModal === 'function') {
        let catReturnTo = categoryOpenBtn;
        let catSaving = false;
        const closeCategoryModal = () => {
            if (catSaving) return;
            if (categoryDialog.open) categoryDialog.close();
        };
        const openCategoryModal = source => {
            catReturnTo = source || categoryOpenBtn;
            if (!categoryDialog.open) categoryDialog.showModal();
            categoryDialog.querySelector('#new-category-name')?.focus();
        };
        categoryOpenBtn?.addEventListener('click', () => openCategoryModal(categoryOpenBtn));
        categoryDialog.querySelectorAll('[data-close-category-modal]').forEach(btn => btn.addEventListener('click', closeCategoryModal));
        categoryDialog.addEventListener('cancel', event => { if (catSaving) event.preventDefault(); });
        backdropDismiss(categoryDialog, () => !catSaving, closeCategoryModal);
        categoryDialog.addEventListener('close', () => catReturnTo?.focus());
        categoryDialog.querySelectorAll('form').forEach(f => {
            f.addEventListener('submit', event => {
                if (event.defaultPrevented) return;
                catSaving = true;
                categoryDialog.querySelectorAll('[data-close-category-modal]').forEach(b => { b.disabled = true; });
            });
        });
        const hideAllInlineForms = () => {
            categoryDialog.querySelectorAll('[data-category-rename-form], [data-category-delete-form]').forEach(f => { f.hidden = true; });
        };
        categoryDialog.querySelectorAll('[data-category-rename-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.categoryRenameToggle;
                const target = categoryDialog.querySelector(`[data-category-rename-form="${id}"]`);
                const wasOpen = target && !target.hidden;
                hideAllInlineForms();
                if (target && !wasOpen) {
                    target.hidden = false;
                    target.querySelector('input[name="category_name"]')?.focus();
                }
            });
        });
        categoryDialog.querySelectorAll('[data-category-delete-toggle]').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.categoryDeleteToggle;
                const target = categoryDialog.querySelector(`[data-category-delete-form="${id}"]`);
                const wasOpen = target && !target.hidden;
                hideAllInlineForms();
                if (target && !wasOpen) {
                    target.hidden = false;
                    (target.querySelector('select') || target.querySelector('button[type="submit"]'))?.focus();
                }
            });
        });
        categoryDialog.querySelectorAll('[data-category-inline-cancel]').forEach(btn => {
            btn.addEventListener('click', () => {
                const row = btn.closest('[data-category-row]');
                hideAllInlineForms();
                row?.querySelector('[data-category-rename-toggle]')?.focus();
            });
        });
        if (categoryDialog.dataset.autoOpen === 'true') openCategoryModal(categoryOpenBtn);
    }

    // Track unsaved changes in Product Details form on Edit Product
    const form = document.querySelector('[data-product-editor]');
    let detailsDirty = false;
    let formSubmitting = false;
    if (form && form.hasAttribute('data-edit-product')) {
        const markDirty = () => { detailsDirty = true; };
        form.addEventListener('input', markDirty);
        form.addEventListener('change', markDirty);
        form.addEventListener('submit', event => { if (!event.defaultPrevented) formSubmitting = true; });
        window.addEventListener('beforeunload', event => {
            if (detailsDirty && !formSubmitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }

    // Edit Product 2-tab workspace with unsaved-changes guard
    const workspace = document.querySelector('[data-product-workspace]');
    if (workspace) {
        const links = [...workspace.querySelectorAll('[data-editor-section]')];
        const panels = [...workspace.querySelectorAll('[data-editor-panel]')];
        const show = (section, updateUrl = false) => {
            links.forEach(link => {
                if (link.dataset.editorSection === section) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
            panels.forEach(panel => { panel.hidden = panel.dataset.editorPanel !== section; });
            if (updateUrl) {
                const link = links.find(l => l.dataset.editorSection === section);
                if (link) history.replaceState(null, '', link.href);
            }
        };
        links.forEach(link => link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            const targetSection = link.dataset.editorSection;
            const currentSection = links.find(l => l.getAttribute('aria-current') === 'page')?.dataset.editorSection;
            if (currentSection === 'details' && targetSection !== 'details' && detailsDirty && !formSubmitting) {
                const proceed = window.confirm('You have unsaved changes in Product Details. Switch tabs without saving?');
                if (!proceed) return;
            }
            show(targetSection, true);
        }));
        if (location.hash === '#product-variants' && !document.querySelector('[data-admin-message="error"]')) show('variants');
        workspace.addEventListener('invalid', event => {
            const panel = event.target.closest('[data-editor-panel]');
            if (panel) show(panel.dataset.editorPanel);
        }, true);
    }

    // Add Color / Size modal on Edit Product -> Colors & Sizes tab
    const addDialog = document.querySelector('[data-variant-add-modal]');
    const addShell = document.querySelector('[data-variant-add-shell]');
    if (addDialog && addShell && typeof addDialog.showModal === 'function') {
        const triggers = [...document.querySelectorAll('[data-open-variant-add]')];
        const addForm = addShell.querySelector('form');
        let returnTo = triggers[0] || null;
        let saving = false;
        addDialog.querySelector('[data-variant-modal-body]').append(addShell);
        addShell.hidden = false;

        const closeAdd = () => { if (!saving && addDialog.open) addDialog.close(); };
        const openAdd = (source, presetColorId = '') => {
            returnTo = source || triggers[0] || null;
            const firstColorSelect = addForm.querySelector('[data-group-color]');
            if (firstColorSelect && firstColorSelect.tagName === 'SELECT') {
                firstColorSelect.value = presetColorId || 'new';
                firstColorSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (!addDialog.open) addDialog.showModal();
            if (presetColorId) {
                addForm.querySelector('[data-size-select]')?.focus();
            } else {
                addForm.querySelector('select, input:not([type=hidden]):not([disabled])')?.focus();
            }
        };
        triggers.forEach(trigger => {
            trigger.addEventListener('click', event => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                openAdd(trigger, trigger.dataset.presetColor || '');
            });
        });
        addDialog.querySelectorAll('[data-close-variant-add]').forEach(button => {
            button.addEventListener('click', event => { event.preventDefault(); closeAdd(); });
        });
        addDialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
        backdropDismiss(addDialog, () => !saving, closeAdd);
        addDialog.addEventListener('close', () => returnTo?.focus());
        addForm.addEventListener('submit', event => {
            if (event.defaultPrevented) return;
            saving = true;
            addDialog.querySelectorAll('[data-close-variant-add]').forEach(btn => { btn.disabled = true; });
        });
        if (addShell.dataset.autoOpen === 'true') openAdd(triggers[0]);
    }

    if (!form) return;
    const file = form.querySelector('[data-product-file]');
    const photo = form.querySelector('[data-product-photo]');
    const empty = form.querySelector('[data-product-photo-empty]');
    const status = form.querySelector('[data-product-file-status]');
    const error = form.querySelector('[data-product-photo-error]');
    const undo = form.querySelector('[data-product-photo-undo]');
    const removeBtn = form.querySelector('[data-product-photo-remove]');
    const removeInput = form.querySelector('[data-remove-cover-input]');
    const btnLabel = form.querySelector('[data-cover-btn-label]');
    if (!file || !photo || !empty || !status || !error) return;

    const original = photo.getAttribute('src') || '';
    const originalStatus = status.textContent;
    const hadOriginalCover = Boolean(original);
    let objectUrl;
    const release = () => { if (objectUrl) URL.revokeObjectURL(objectUrl); objectUrl = undefined; };

    function previewMainColor() {
        if (!form.hasAttribute('data-new-product') || file.files.length) return;
        release();
        const selected = form.querySelector('[data-group-list] > [data-variant-group] [data-group-photo]')?.files[0];
        const valid = selected && ['image/jpeg', 'image/png', 'image/webp'].includes(selected.type) && selected.size > 0 && selected.size <= 2 * 1024 * 1024;
        photo.hidden = !valid;
        empty.hidden = !!valid;
        if (undo) undo.hidden = true;
        if (removeBtn) removeBtn.hidden = true;
        if (valid) {
            objectUrl = URL.createObjectURL(selected);
            photo.src = objectUrl;
            photo.alt = 'First color photo used as cover';
            status.textContent = 'Using the first color photo as the cover.';
        } else {
            photo.removeAttribute('src');
            status.textContent = originalStatus;
        }
    }

    const restore = () => {
        release();
        file.value = '';
        if (removeInput) removeInput.value = '0';
        photo.hidden = !original;
        photo.alt = original ? 'Current product cover' : 'Selected product cover';
        empty.hidden = !!original;
        if (original) photo.src = original;
        else photo.removeAttribute('src');
        status.textContent = originalStatus;
        if (undo) undo.hidden = true;
        if (removeBtn) removeBtn.hidden = form.hasAttribute('data-new-product') || !hadOriginalCover;
        if (btnLabel) btnLabel.textContent = hadOriginalCover ? 'Replace photo' : 'Choose photo';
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
        if (removeInput) removeInput.value = '0';
        objectUrl = URL.createObjectURL(selected);
        photo.src = objectUrl;
        photo.alt = 'Selected product cover';
        photo.hidden = false;
        empty.hidden = true;
        status.textContent = `${selected.name} · ${(selected.size / 1024).toFixed(0)} KB · Ready to save`;
        if (undo) undo.hidden = false;
        if (removeBtn) removeBtn.hidden = true;
        if (btnLabel) btnLabel.textContent = 'Replace photo';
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

    undo?.addEventListener('click', () => {
        restore();
        error.hidden = true;
        file.removeAttribute('aria-invalid');
        file.focus();
    });

    removeBtn?.addEventListener('click', () => {
        release();
        file.value = '';
        if (removeInput) removeInput.value = '1';
        photo.hidden = true;
        photo.removeAttribute('src');
        empty.hidden = false;
        status.textContent = 'Custom cover marked for removal. Click Save Changes to apply.';
        removeBtn.hidden = true;
        if (undo) undo.hidden = false;
        if (btnLabel) btnLabel.textContent = 'Choose photo';
        detailsDirty = true;
    });

    if (form.hasAttribute('data-new-product')) {
        form.addEventListener('change', event => { if (event.target.matches('[data-group-photo]')) previewMainColor(); });
        const groups = form.querySelector('[data-group-list]');
        if (groups) {
            const observer = new MutationObserver(previewMainColor);
            observer.observe(groups, { childList: true });
            window.addEventListener('pagehide', () => observer.disconnect());
        }
    }
    window.addEventListener('pagehide', release);
})();
