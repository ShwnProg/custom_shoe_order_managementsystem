const wizard = document.querySelector("[data-request-wizard]");

if (wizard) {
    const panels = [...wizard.querySelectorAll("[data-step]")];
    const sources = [...wizard.querySelectorAll("[data-source]")];
    const progress = [...wizard.querySelectorAll("[data-progress]")];
    const product = wizard.querySelector("[data-product]");
    const variant = wizard.querySelector("[data-variant]");
    const variantOptions = [...variant.options].slice(1);
    const preview = wizard.querySelector("[data-product-preview]");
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
    }

    function updateVariantChoices() {
        const previous = variant.value;
        const choices = variantOptions.filter(option => option.dataset.product === product.value);
        variant.replaceChildren(variant.options[0], ...choices);
        variant.value = choices.some(option => option.value === previous) ? previous : "";
        updateProductPreview();
    }

    function updateProductPreview() {
        const selected = variant.selectedOptions[0];
        const shoe = selected?.dataset.name ? selected : variantOptions.find(option => option.dataset.product === product.value);
        preview.hidden = !shoe;
        if (shoe) {
            preview.querySelector("img").src = shoe.dataset.image;
            preview.querySelector("figcaption").textContent = shoe.dataset.name;
        }
    }

    function imageChosen(upload) {
        return upload.querySelector("input[type=file]").files.length > 0
            || upload.querySelector("input[type=hidden]").value === "1";
    }

    function focusInvalid(control, message) {
        setError(message);
        control.focus();
        return false;
    }

    function validStep(number) {
        if (number === 1 && currentSource() === "catalog" && !variant.value) {
            return focusInvalid(product.value ? variant : product, "Choose an available shoe, color, and size.");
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
            const shoePhoto = preview.querySelector("img").cloneNode();
            shoePhoto.alt = selected.dataset.name;
            shoeImages.push(shoePhoto);
        }
        const shoeText = own ? "Use My Own Shoes" : [selected?.dataset.name, selected?.value ? selected.textContent.trim() : ""].filter(Boolean).join(" · ") || "Choose a Shoe from VELTRA";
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
        upload.querySelector("[data-replace]").addEventListener("click", () => input.click());
        upload.querySelector("[data-remove]").addEventListener("click", () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = null;
            input.value = "";
            keep.value = "0";
            image.removeAttribute("src");
            figure.hidden = true;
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
                }
                setError(upload.dataset.label + " must be a JPG, PNG or WebP image of 2 MB or less.");
                return;
            }
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = URL.createObjectURL(file);
            keep.value = "0";
            image.src = objectUrl;
            figure.hidden = false;
            setError();
        });
    });

    wizard.querySelectorAll('[name="shoe_source"]').forEach(radio => radio.addEventListener("change", () => {
        showSource();
        setError();
    }));
    product.addEventListener("change", updateVariantChoices);
    variant.addEventListener("change", updateProductPreview);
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
    updateVariantChoices();
    showSource();
    showStep(Number(wizard.dataset.start), false);
}

