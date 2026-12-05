document.querySelectorAll('[data-variant-groups]').forEach(workspace => {
    const form = workspace.closest('form');
    const list = workspace.querySelector('[data-group-list]');
    const addColor = workspace.querySelector('[data-add-group]');
    const productMode = workspace.classList.contains('variant-groups--product');
    const canPrice = workspace.dataset.canPrice !== 'false';
    const baseKey = workspace.dataset.baseGroup;
    const urls = new Map();
    let nextColor = Math.max(100, ...[...list.children].map(group => Number(group.querySelector('[data-group-color]').name.match(/groups\[(\d+)\]/)?.[1] || 0) + 1));

    const updateColors = () => {
        if (addColor) addColor.disabled = list.children.length >= 8;
        [...list.children].forEach((group, i) => {
            const main = productMode && group.dataset.groupKey === baseKey;
            const titleEl = group.querySelector('[data-group-title]');
            if (titleEl) titleEl.textContent = main ? 'First color option' : `Color option ${i + 1}`;
            const price = group.querySelector('[data-group-price]');
            if (price) {
                price.hidden = main || !canPrice;
                const priceInput = price.querySelector('input');
                if (priceInput) priceInput.disabled = main || !canPrice;
            }
            const note = group.querySelector('[data-main-price-note]');
            if (note) note.hidden = !main;
        });
        list.querySelectorAll('[data-remove-group]').forEach(button => {
            button.hidden = productMode || list.children.length === 1;
        });
    };

    const bind = group => {
        const color = group.querySelector('[data-group-color]');
        const fresh = group.querySelector('[data-group-new-color]');
        const name = group.querySelector('[data-group-name]');
        const sizes = group.querySelector('[data-size-list]');
        const fields = group.querySelector('[data-size-fields]');
        const addSize = group.querySelector('[data-add-size]');
        let nextRow = Math.max(100, ...[...sizes.querySelectorAll('[data-size-select]')].map(select => Number(select.name.match(/\[rows\]\[(\d+)\]/)?.[1] || 0) + 1));

        const usedSizes = () => new Set((color.selectedOptions?.[0]?.dataset.existingSizes || '').split(',').filter(Boolean));

        const updateRows = () => {
            const used = usedSizes();
            const rows = [...sizes.children];
            const selected = rows.map(row => row.querySelector('[data-size-select]').value);
            fields.hidden = false;
            fields.disabled = false;
            const help = group.querySelector('[data-existing-help]');
            if (help) help.hidden = true;
            color.setCustomValidity('');

            rows.forEach((row, index) => {
                const input = row.querySelector('[data-size-select]');
                const val = input.value;
                const duplicate = selected.some((value, i) => i !== index && value !== '' && Number(value) === Number(val));
                input.setCustomValidity(
                    val && used.has(String(Number(val)))
                        ? 'This size already exists for this color. Use Inventory to adjust its stock.'
                        : duplicate
                            ? 'Enter each size only once for this color.'
                            : ''
                );
                row.querySelector('[data-remove-size]').hidden = rows.length === 1;
            });

            addSize.disabled = rows.length >= 50;
            const filled = rows.filter(row => row.querySelector('[data-size-select]').value && row.querySelector('[data-size-quantity]').value !== '');
            const totalEl = group.querySelector('[data-group-total]');
            if (totalEl) {
                totalEl.textContent = filled.length
                    ? `${filled.length} ${filled.length === 1 ? 'size' : 'sizes'} · ${filled.reduce((sum, row) => sum + (Number(row.querySelector('[data-size-quantity]').value) || 0), 0)} pairs total`
                    : 'Enter at least one size and initial quantity.';
            }
        };

        const bindRow = row => {
            row.querySelector('[data-size-select]').addEventListener('input', updateRows);
            row.querySelector('[data-size-quantity]').addEventListener('input', updateRows);
            row.querySelector('[data-remove-size]').addEventListener('click', () => {
                if (sizes.children.length > 1) {
                    row.remove();
                    updateRows();
                    addSize.focus();
                }
            });
        };

        [...sizes.children].forEach(bindRow);

        const updateColor = () => {
            const isNew = color.value === 'new';
            const upload = group.querySelector('[data-group-photo]');
            if (upload) {
                upload.disabled = !isNew;
                upload.closest('.variant-group__photo').hidden = !isNew;
                if (!isNew) upload.value = '';
            }
            if (fresh) {
                fresh.hidden = !isNew;
                fresh.querySelectorAll('input').forEach(input => { input.disabled = !isNew; });
            }
            if (name) name.required = isNew;
            sizes.querySelectorAll('[data-size-select]').forEach(select => { select.setCustomValidity(''); });
            updateRows();
        };

        color.addEventListener('change', updateColor);
        updateColor();

        addSize.addEventListener('click', () => {
            if (addSize.disabled) return;
            const template = document.createElement('template');
            template.innerHTML = group.querySelector('[data-size-template]').innerHTML.replaceAll('__ROW__', String(nextRow++));
            const row = template.content.firstElementChild;
            sizes.append(row);
            bindRow(row);
            updateRows();
            row.querySelector('[data-size-select]').focus();
        });

        group.querySelector('[data-remove-group]')?.addEventListener('click', () => {
            if (list.children.length <= 1) return;
            if (urls.has(group)) URL.revokeObjectURL(urls.get(group));
            group.remove();
            updateColors();
            addColor?.focus();
        });

        const photo = group.querySelector('[data-group-photo]');
        const image = group.querySelector('[data-group-image]');
        const empty = group.querySelector('[data-group-photo-empty]');
        const error = group.querySelector('[data-group-photo-error]');
        const photoTrigger = group.querySelector('[data-group-photo-trigger]');
        const photoLabel = group.querySelector('[data-group-photo-label]');
        const photoRemove = group.querySelector('[data-group-photo-remove]');

        photoTrigger?.addEventListener('click', () => photo?.click());

        const clearPhoto = () => {
            if (urls.has(group)) { URL.revokeObjectURL(urls.get(group)); urls.delete(group); }
            if (photo) photo.value = '';
            if (image) { image.hidden = true; image.removeAttribute('src'); }
            if (empty) empty.hidden = false;
            if (photoLabel) photoLabel.textContent = 'Choose photo';
            if (photoRemove) photoRemove.hidden = true;
            photo?.dispatchEvent(new Event('change', { bubbles: true }));
        };

        photoRemove?.addEventListener('click', () => {
            if (error) error.hidden = true;
            clearPhoto();
            photoTrigger?.focus();
        });

        photo?.addEventListener('change', () => {
            if (urls.has(group)) { URL.revokeObjectURL(urls.get(group)); urls.delete(group); }
            if (error) error.hidden = true;
            const file = photo.files[0];
            if (image) image.hidden = true;
            if (empty) empty.hidden = false;
            if (photoLabel) photoLabel.textContent = 'Choose photo';
            if (photoRemove) photoRemove.hidden = true;
            if (!file) return;
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || !file.size || file.size > 2 * 1024 * 1024) {
                photo.value = '';
                if (error) {
                    error.textContent = 'Choose a JPG, PNG or WebP photo up to 2 MB.';
                    error.hidden = false;
                }
                return;
            }
            const url = URL.createObjectURL(file);
            urls.set(group, url);
            if (image) { image.src = url; image.hidden = false; }
            if (empty) empty.hidden = true;
            if (photoLabel) photoLabel.textContent = 'Replace photo';
            if (photoRemove) photoRemove.hidden = false;
        });
    };

    [...list.children].forEach(bind);
    updateColors();

    const makeGroup = () => {
        const template = document.createElement('template');
        template.innerHTML = workspace.querySelector('[data-group-template]').innerHTML.replaceAll('__INDEX__', String(nextColor++));
        const group = template.content.firstElementChild;
        bind(group);
        return group;
    };

    if (!productMode) {
        addColor?.addEventListener('click', () => {
            if (addColor.disabled) return;
            const group = makeGroup();
            list.append(group);
            updateColors();
            group.querySelector('select, input:not([type=hidden]):not([disabled])')?.focus();
        });
    } else {
        const dialog = workspace.querySelector('[data-draft-dialog]');
        const body = dialog.querySelector('[data-draft-fields]');
        const summary = workspace.querySelector('[data-draft-list]');
        const empty = workspace.querySelector('[data-draft-empty]');
        const error = dialog.querySelector('[data-draft-error]');
        const confirm = dialog.querySelector('[data-draft-confirm]');
        let active = null, marker = null, snapshot = null, returnTo = addColor;

        const extras = () => [...list.children].filter(group => group.dataset.groupKey !== baseKey);
        const releaseGroup = group => { if (urls.has(group)) { URL.revokeObjectURL(urls.get(group)); urls.delete(group); } };

        const summaries = () => {
            summary.replaceChildren();
            empty.hidden = extras().length > 0;
            extras().forEach(group => {
                group.hidden = true;
                const li = document.createElement('li');
                const identity = document.createElement('div');
                const titleRow = document.createElement('div');
                titleRow.className = 'product-draft-title';
                const swatchInput = group.querySelector('input[type="color"]');
                if (swatchInput?.value) {
                    const dot = document.createElement('span');
                    dot.className = 'product-swatch-dot';
                    dot.style.background = swatchInput.value;
                    dot.setAttribute('aria-hidden', 'true');
                    titleRow.append(dot);
                }
                const title = document.createElement('strong');
                const details = document.createElement('small');
                const actions = document.createElement('div');
                const color = group.querySelector('[data-group-color]');
                const name = color.value === 'new' ? group.querySelector('[data-group-name]').value : color.selectedOptions[0].textContent;
                title.textContent = name || 'Color needs attention';
                titleRow.append(title);

                const rows = [...group.querySelectorAll('[data-size-row]')];
                const sizes = rows.map(row => row.querySelector('[data-size-select]').value).filter(Boolean);
                const quantity = rows.reduce((n, row) => n + (Number(row.querySelector('[data-size-quantity]').value) || 0), 0);
                const price = group.querySelector('[data-group-price] input').value;
                details.textContent = `Sizes ${sizes.join(', ') || 'not set'} · ${quantity} ${quantity === 1 ? 'pair' : 'pairs'} · ${price !== '' ? new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(price)) + ' override' : 'Default price'}`;
                identity.append(titleRow, details);
                actions.className = 'product-draft-actions';

                const image = group.querySelector('[data-group-image]');
                if (!image.hidden && image.src) {
                    const thumb = document.createElement('img');
                    thumb.src = image.src;
                    thumb.alt = '';
                    li.append(thumb);
                }
                const edit = document.createElement('button');
                edit.type = 'button';
                edit.textContent = 'Edit';
                edit.setAttribute('aria-label', 'Edit ' + (name || 'color'));
                edit.addEventListener('click', () => openDraft(group, edit));

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = 'Remove';
                remove.className = 'is-delete';
                remove.setAttribute('aria-label', 'Remove ' + (name || 'color'));
                remove.addEventListener('click', () => {
                    releaseGroup(group);
                    group.remove();
                    updateColors();
                    summaries();
                    addColor.focus();
                });

                actions.append(edit, remove);
                li.append(identity, actions);
                summary.append(li);
            });
        };

        const capture = group => ({
            node: group.cloneNode(true),
            fields: [...group.querySelectorAll('input,select,textarea')].map(input => ({
                name: input.name,
                value: input.value,
                checked: input.checked,
                files: input.type === 'file' ? [...input.files] : null
            }))
        });

        const restore = saved => {
            const node = saved.node;
            [...node.querySelectorAll('input,select,textarea')].forEach((input, i) => {
                const data = saved.fields[i];
                if (input.type === 'file') {
                    const transfer = new DataTransfer();
                    data.files.forEach(file => transfer.items.add(file));
                    input.files = transfer.files;
                } else {
                    input.value = data.value;
                }
                if ('checked' in input) input.checked = data.checked;
            });
            bind(node);
            node.querySelectorAll('[data-group-photo]').forEach(input => input.dispatchEvent(new Event('change', { bubbles: true })));
            return node;
        };

        function openDraft(group, trigger) {
            if (active) return;
            returnTo = trigger || addColor;
            error.hidden = true;
            if (group) {
                snapshot = capture(group);
                marker = document.createComment('draft variant');
                group.replaceWith(marker);
                active = group;
                confirm.textContent = 'Save Color';
                dialog.querySelector('h2').textContent = 'Edit color option';
            } else {
                if (list.children.length >= 8) return;
                snapshot = null;
                marker = null;
                active = makeGroup();
                confirm.textContent = 'Add Color';
                dialog.querySelector('h2').textContent = 'Add another color';
            }
            active.hidden = false;
            active.querySelector('[data-group-title]').textContent = 'Color details';
            active.querySelector('[data-remove-group]').hidden = true;
            body.append(active);
            dialog.showModal();
            active.querySelector('select, input:not([type=hidden]):not([disabled])')?.focus();
        }

        function cancelDraft() {
            if (active) {
                releaseGroup(active);
                active.remove();
                if (snapshot && marker) marker.replaceWith(restore(snapshot));
                active = null;
                snapshot = null;
                marker = null;
                updateColors();
                summaries();
            }
            if (dialog.open) dialog.close();
            (returnTo?.isConnected ? returnTo : addColor).focus();
        }

        function saveDraft() {
            if (!active) return;
            error.hidden = true;
            const name = active.querySelector('[data-group-name]');
            const color = active.querySelector('[data-group-color]');
            name.setCustomValidity('');
            if (color.value === 'new' && [...list.children].some(group => group.querySelector('[data-group-name]').value.trim().toLocaleLowerCase() === name.value.trim().toLocaleLowerCase())) {
                name.setCustomValidity('This color is already listed. Edit its existing entry to add sizes.');
            }
            for (const input of active.querySelectorAll('input,select,textarea')) {
                if (!input.disabled && !input.checkValidity()) {
                    input.reportValidity();
                    return;
                }
            }
            const bytes = [...form.querySelectorAll('input[type=file]')].reduce((n, input) => n + [...input.files].reduce((sum, file) => sum + file.size, 0), 0);
            if (bytes > 6 * 1024 * 1024) {
                error.textContent = 'Keep combined photos under 6 MB. Choose smaller files.';
                error.hidden = false;
                return;
            }
            if (marker) marker.replaceWith(active);
            else list.append(active);
            active.hidden = true;
            active = null;
            marker = null;
            snapshot = null;
            updateColors();
            summaries();
            dialog.close();
            addColor.focus();
        }

        workspace.addEventListener('input', event => { if (event.target.matches('[data-group-name]')) event.target.setCustomValidity(''); });
        addColor.addEventListener('click', () => openDraft(null, addColor));
        confirm.addEventListener('click', saveDraft);
        dialog.querySelectorAll('[data-draft-close]').forEach(button => button.addEventListener('click', cancelDraft));
        dialog.addEventListener('cancel', event => { event.preventDefault(); cancelDraft(); });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
                cancelDraft();
            }
        });
        dialog.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target.matches('input:not([type=file])')) {
                event.preventDefault();
                saveDraft();
            }
        });
        form.addEventListener('submit', event => { if (dialog.open) { event.preventDefault(); saveDraft(); } });
        form.addEventListener('invalid', event => {
            const group = event.target.closest('[data-variant-group]');
            if (group && group.hidden && !dialog.open) openDraft(group, addColor);
        }, true);
        form.querySelector('#catalog-price')?.addEventListener('input', summaries);
        summaries();
    }

    form.addEventListener('change', event => {
        if (event.target.type === 'file') form.querySelectorAll('input[type=file]').forEach(input => input.setCustomValidity(''));
    });
    form.addEventListener('submit', event => {
        const files = [...form.querySelectorAll('input[type=file]')];
        const bytes = files.reduce((sum, input) => sum + [...input.files].reduce((n, file) => n + file.size, 0), 0);
        if (bytes > 6 * 1024 * 1024) {
            event.preventDefault();
            files[0].setCustomValidity('Keep combined photos under 6 MB. Choose smaller images.');
            files[0].reportValidity();
        }
    });
    window.addEventListener('pagehide', () => urls.forEach(url => URL.revokeObjectURL(url)));
});
