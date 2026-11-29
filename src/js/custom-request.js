const wizard = document.querySelector("[data-request-wizard]");

if (wizard) {
    const panels = [...wizard.querySelectorAll("[data-step]")];
    const sources = [...wizard.querySelectorAll("[data-source]")];
    const progress = [...wizard.querySelectorAll("[data-progress]")];
    const product = wizard.querySelector("[data-product]");
    const color = wizard.querySelector("[data-color]");
    const variant = wizard.querySelector("[data-variant]");
    const variantOptions = [...variant.options].slice(1);
    const preview = wizard.querySelector("[data-product-preview]");
    const picker = wizard.querySelector('[data-shoe-picker]');
    const uploads = [...wizard.querySelectorAll("[data-request-upload]")];
    const review = wizard.querySelector("[data-review]");
    const error = wizard.querySelector("[data-request-error]");
    const next = wizard.querySelector("[data-next]");
    const back = wizard.querySelector("[data-back]");
    const submit = wizard.querySelector("[data-submit]");
    const submitLabel = submit.textContent;
    const acceptedTypes = ["image/jpeg", "image/png", "image/webp"];
    let step = 1;
    let busy = false;

    const currentSource = () => wizard.elements.shoe_source.value;

    function setError(message = "") {
        error.textContent = message;
        error.hidden = !message;
    }

    function showSource() {
        sources.forEach(section => {
            const selected = section.dataset.source === currentSource();
            section.hidden = !selected;
            section.querySelectorAll("input, select").forEach(control => { control.disabled = !selected; });
        });
        updateVariantAvailability();
    }

    function updateVariantAvailability() {
        const hasShoe = Boolean(product.value);
        const hasColor = Boolean(color.value);
        const hasChoices = variant.options.length > 1;
        color.disabled = currentSource() !== "catalog" || !hasShoe || color.options.length < 2;
        variant.disabled = currentSource() !== "catalog" || !hasShoe || !hasColor || !hasChoices;
        variant.options[0].textContent = !hasShoe ? "Choose a shoe first" : !hasColor ? "Choose a color first" : hasChoices ? "Select your size" : "No sizes available";
        const hint = wizard.querySelector("[data-variant-hint]");
        if (hint) hint.textContent = !hasColor ? "Select a color to see available sizes." : hasChoices ? "Only available sizes for this color are shown." : "Choose another color to continue.";
        wizard.querySelector('#request-color-hint').textContent = !hasShoe ? "Select a shoe to see available colors." : "Choose the base color of your shoes.";
        syncPicker();
    }

    function renderPickerChoices(container, items, name, selected, change) {
        const key=JSON.stringify(items);
        if(container.dataset.choices!==key){
            container.dataset.choices=key;container.replaceChildren();
            for(const item of items){
                const label=document.createElement('label'),input=document.createElement('input'),text=document.createElement('span');
                input.type='radio';input.name=name;input.value=item.value;text.textContent=item.label;
                input.addEventListener('change',()=>{if(input.checked)change(input.value);});
                label.append(input);
                if(item.swatch){const swatch=document.createElement('span');swatch.className='reference-color-dot';swatch.setAttribute('aria-hidden','true');swatch.style.backgroundColor=/^#[a-f0-9]{6}$/i.test(item.swatch)?item.swatch:'#d4d0c5';label.append(swatch);}
                label.append(text);container.append(label);
            }
        }
        for(const input of container.querySelectorAll('input')){input.checked=input.value===selected;input.disabled=currentSource()!=='catalog';}
    }

    function syncPicker() {
        if(!picker)return;
        picker.querySelectorAll('[data-shoe-choice]').forEach(input=>{input.checked=input.value===product.value;});
        const colors=[...color.options].filter(option=>option.value).map(option=>({value:option.value,label:option.textContent,swatch:variantOptions.find(v=>v.dataset.product===product.value&&v.dataset.color===option.value)?.dataset.swatch}));
        renderPickerChoices(picker.querySelector('[data-color-choices]'),colors,'color_choice',color.value,value=>{color.value=value;updateVariantChoices();setError();});
        const sizes=[...variant.options].filter(option=>option.value).map(option=>({value:option.value,label:option.textContent}));
        renderPickerChoices(picker.querySelector('[data-size-choices]'),sizes,'size_choice',variant.value,value=>{variant.value=value;updateVariantAvailability();updateProductPreview();setError();});
        picker.querySelector('[data-color-picker-hint]').textContent=product.value?(colors.length?'Choose the base color for your pair.':'No colors are available. Please choose another shoe.'):'Choose a shoe above to see its colors.';
        picker.querySelector('[data-size-picker-hint]').textContent=color.value?(sizes.length?'Only sizes currently in stock are shown.':'No sizes are available in this color. Please choose another color.'):'Choose a color to see available sizes.';
        const summary=picker.querySelector('[data-selection-summary]'),selected=variant.selectedOptions[0];
        summary.hidden=!variant.value;
        if(variant.value)summary.textContent=[selected.dataset.name,selected.dataset.color,selected.textContent.trim()].join(' · ');
    }

    function updateVariantChoices() {
        const previous = variant.value;
        const choices = variantOptions.filter(option => option.dataset.product === product.value && option.dataset.color === color.value)
            .sort((a, b) => Number(a.dataset.size) - Number(b.dataset.size));
        variant.replaceChildren(variant.options[0], ...choices);
        variant.value = choices.some(option => option.value === previous) ? previous : "";
        updateVariantAvailability();
        updateProductPreview();
    }

    function updateColorChoices(selectedColor = "") {
        const colors = [...new Set(variantOptions.filter(option => option.dataset.product === product.value).map(option => option.dataset.color))];
        const placeholder = new Option(!product.value ? "Choose a shoe first" : colors.length ? "Select a color" : "No colors available", "");
        color.replaceChildren(placeholder, ...colors.map(value => new Option(value, value)));
        color.value = colors.includes(selectedColor) ? selectedColor : "";
        updateVariantChoices();
    }

    function updateProductPreview() {
        const selected = variant.selectedOptions[0];
        const shoe = color.value ? (selected?.dataset.name ? selected : variantOptions.find(option => option.dataset.product === product.value && option.dataset.color === color.value)) : null;
        preview.hidden = !shoe;
        if (shoe) {
            const image = preview.querySelector("img");
            const sprite = shoe.dataset.spriteRow !== '' && shoe.dataset.spriteColumn !== '';
            image.style.cssText = sprite
                ? `position:absolute;max-width:none;width:300%;height:300%;left:${-100 * Number(shoe.dataset.spriteColumn)}%;top:${-100 * Number(shoe.dataset.spriteRow)}%;object-fit:fill;border:0`
                : '';
            image.alt = shoe.dataset.name + ' in ' + color.value;
            image.onerror = () => {
                image.onerror = null;
                image.style.cssText = '';
                image.src = new URL('../../images/products/placeholder.svg', document.querySelector('script[src*="custom-request.js"]').src).href;
                preview.querySelector('figcaption').textContent = shoe.dataset.name + ' · ' + shoe.dataset.color + ' — Photo unavailable';
            };
            preview.querySelector("figcaption").textContent = shoe.dataset.name + ' · ' + color.value + (shoe.dataset.photoAvailable === '0' ? ' — Photo unavailable' : '');
            image.src = shoe.dataset.image;
            const card=picker&&[...picker.querySelectorAll('[data-shoe-choice]')].find(input=>input.value===product.value)?.closest('label');
            if(card){const thumbnail=card.querySelector('img');thumbnail.style.cssText=image.style.cssText;thumbnail.src=shoe.dataset.image;}
        }
    }

    function imageChosen(upload) {
        return upload.querySelector("input[type=file]").files.length > 0
            || upload.querySelector("input[type=hidden]").value === "1";
    }

    function focusInvalid(control, message) {
        setError(message);
        if(picker&&[product,color,variant].includes(control))control=picker.querySelector(control===product?'[data-style-picker]':control===color?'[data-color-picker]':'[data-size-picker]').querySelector('input:not(:disabled)')||picker.querySelector(control===product?'[data-style-picker]':control===color?'[data-color-picker]':'[data-size-picker]');
        control.focus();
        return false;
    }

    function validStep(number) {
        if(number===1&&currentSource()==='catalog'&&product.options.length<2)return focusInvalid(wizard.querySelector('[name="shoe_source"][value="own"]'),'No VELTRA pairs are currently in stock. Choose “Use my own shoes” or check back later.');
        if (number === 1 && currentSource() === "catalog" && !variant.value) {
            return focusInvalid(!product.value ? product : !color.value ? color : variant, "Choose an available shoe, color, and size.");
        }
        const required = number === 2
            ? uploads.filter(upload => upload.querySelector("input[type=file]").name === "reference")
            : uploads.filter(upload => upload.closest('[data-source="own"]') && currentSource() === "own");
        for (const upload of required) {
            if (!imageChosen(upload)) {
                return focusInvalid(upload.querySelector("input[type=file]"), "Add your " + upload.dataset.label.toLowerCase() + ".");
            }
        }
        return true;
    }

    function renderReview() {
        review.replaceChildren();
        function group(title, text, editStep, images) {
            const section = document.createElement("div");
            const heading = document.createElement("h3");
            const description = document.createElement("p");
            const edit = document.createElement("button");
            heading.textContent = title;
            description.textContent = text;
            edit.type = "button";
            edit.className = "request-link";
            edit.textContent = "Edit " + title.toLowerCase();
            edit.addEventListener("click", () => showStep(editStep));
            section.append(heading, description);
            if (images.length) {
                const photos = document.createElement("div");
                photos.className = "request-review-images";
                photos.append(...images);
                section.append(photos);
            }
            section.append(edit);
            review.append(section);
        }

        const selected = variant.selectedOptions[0];
        const own = currentSource() === "own";
        const shoeImages = own ? uploads.filter(upload => upload.closest('[data-source="own"]') && imageChosen(upload)).map(upload => upload.querySelector("img").cloneNode()) : [];
        if (!own && !preview.hidden) {
            const shoePhoto = preview.querySelector(".reference-shoe-frame").cloneNode(true);
            shoeImages.push(shoePhoto);
        }
        const shoeText = own ? "Use My Own Shoes" : [selected?.dataset.name, selected?.dataset.color, selected?.value ? selected.textContent.trim() : ""].filter(Boolean).join(" · ") || "Choose a Shoe from VELTRA";
        group("Shoes", shoeText, 1, shoeImages);
        const reference = uploads.find(upload => upload.querySelector("input[type=file]").name === "reference");
        group("Design", wizard.elements.notes.value.trim() || "No design notes added.", 2,
            imageChosen(reference) ? [reference.querySelector("img").cloneNode()] : []);
    }

    function showStep(number, focus = true) {
        step = number;
        setError();
        panels.forEach(panel => { panel.hidden = Number(panel.dataset.step) !== step; });
        progress.forEach(item => {
            if (Number(item.dataset.progress) === step) {
                item.setAttribute("aria-current", "step");
            } else {
                item.removeAttribute("aria-current");
            }
        });
        back.hidden = step === 1;
        next.hidden = step === 3;
        submit.hidden = step !== 3;
        if (step === 3) renderReview();
        if (focus) panels[step - 1].querySelector("h2").focus();
    }

    uploads.forEach(upload => {
        const input = upload.querySelector("input[type=file]");
        const keep = upload.querySelector("input[type=hidden]");
        const figure = upload.querySelector("figure");
        const image = figure.querySelector("img");
        let objectUrl = null;
        const fileMeta=document.createElement('p');fileMeta.className='reference-upload-file-meta';fileMeta.setAttribute('aria-live','polite');fileMeta.hidden=true;input.insertAdjacentElement('afterend',fileMeta);
        upload.querySelector("[data-replace]").addEventListener("click", () => input.click());
        upload.querySelector("[data-remove]").addEventListener("click", () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            input.value = "";
            keep.value = "0";
            image.removeAttribute("src");
            figure.hidden = true;
            fileMeta.hidden=true;fileMeta.textContent='';
            input.focus();
        });
        input.addEventListener("change", () => {
            const file = input.files[0];
            if (!file) return;
            if (!acceptedTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
                input.value = "";
                if (!imageChosen(upload)) {
                    image.removeAttribute("src");
                    figure.hidden = true;
                    fileMeta.hidden=true;fileMeta.textContent='';
                }
                setError(upload.dataset.label + " must be a JPG, PNG or WebP image of 2 MB or less.");
                return;
            }
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            keep.value = "0";
            image.src = objectUrl;
            figure.hidden = false;
            fileMeta.textContent=file.name+' · '+(file.size<1024*1024?Math.ceil(file.size/1024)+' KB':(file.size/(1024*1024)).toFixed(1)+' MB');fileMeta.hidden=false;
            setError();
        });
    });

    wizard.querySelectorAll('[name="shoe_source"]').forEach(radio => radio.addEventListener("change", () => {
        showSource();
        setError();
    }));
    product.addEventListener("change", () => { updateColorChoices(); setError(); });
    color.addEventListener("change", () => { updateVariantChoices(); setError(); });
    variant.addEventListener("change", updateProductPreview);
    picker?.querySelectorAll('[data-shoe-choice]').forEach(input=>input.addEventListener('change',()=>{product.value=input.value;updateColorChoices();setError();}));
    back.addEventListener("click", () => showStep(step - 1));
    next.addEventListener("click", () => { if (validStep(step)) showStep(step + 1); });

    wizard.addEventListener("submit", async event => {
        event.preventDefault();
        if (busy) return;
        if (step < 3) {
            if (validStep(step)) showStep(step + 1);
            return;
        }
        for (const number of [1, 2]) {
            showStep(number, false);
            if (!validStep(number)) return;
        }
        showStep(3, false);
        const contactFields=[...wizard.querySelectorAll('[name="contact_name"], [name="contact_phone"], [name="fulfillment"], [name="delivery_address"]')];
        wizard.elements.delivery_address.required=wizard.elements.fulfillment.value==='delivery';
        for(const field of contactFields) if(!field.checkValidity()) {field.reportValidity();return;}
        const data = new FormData(wizard);
        busy = true;
        submit.disabled = back.disabled = true;
        submit.textContent = "Submitting…";
        try {
            const response = await fetch(wizard.getAttribute("action"), {
                method: "POST", body: data, headers: { Accept: "application/json" }, signal: AbortSignal.timeout(30000)
            });
            if (!response.headers.get("content-type")?.includes("application/json")) {
                setError(response.status === 413
                    ? "The upload is too large. Choose smaller images and try again."
                    : "VELTRA couldn't process the request. Please try again.");
                return;
            }
            const result = await response.json();
            if (!response.ok || !result.success) {
                setError(result.message);
                return;
            }
            window.location.assign(result.redirect);
        } catch {
            setError("We couldn’t reach VELTRA. Please try again.");
        } finally {
            busy = false;
            submit.disabled = back.disabled = false;
            submit.textContent = submitLabel;
        }
    });

    wizard.querySelector("[data-product-field]").hidden = false;
    if(picker){
        picker.hidden=product.options.length<2;wizard.classList.add('has-shoe-picker');
        picker.querySelectorAll('.reference-shoe-card img').forEach(image=>{
            const fallback=()=>{image.style.cssText='';image.src=new URL('../../images/products/placeholder.svg',document.querySelector('script[src*="custom-request.js"]').src).href;};
            image.addEventListener('error',fallback,{once:true});
            if(image.complete&&!image.naturalWidth)fallback();
        });
    }
    updateColorChoices(variant.selectedOptions[0]?.dataset.color || "");
    showSource();
    showStep(Number(wizard.dataset.start), false);
}

