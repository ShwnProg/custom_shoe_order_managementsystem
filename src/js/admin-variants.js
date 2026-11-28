const editor = document.querySelector('[data-variant-editor]');
if (editor) {
    const color = editor.querySelector('[data-variant-color]');
    const newColor = editor.querySelector('[data-new-color]');
    const file = editor.querySelector('[data-variant-photo]');
    const image = editor.querySelector('[data-variant-photo-preview]');
    const empty = editor.querySelector('[data-variant-photo-empty]');
    const error = editor.querySelector('[data-variant-photo-error]');
    let objectUrl;
    function showPhoto(src, style = '') {
        image.style.cssText = style;
        image.hidden = !src; empty.hidden = Boolean(src);
        if (src) image.src = src; else image.removeAttribute('src');
    }
    image.addEventListener('error', () => showPhoto(''));
    function updateColor() {
        newColor.hidden = color.value !== 'new';
        newColor.disabled = color.value !== 'new';
        newColor.querySelector('input[name="new_color_name"]').required = color.value === 'new';
        if (!file.files.length) showPhoto(color.selectedOptions[0]?.dataset.photo || '', color.selectedOptions[0]?.dataset.photoStyle || '');
    }
    color.addEventListener('change', updateColor);
    file.addEventListener('change', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        error.hidden = true;
        const photo = file.files[0];
        if (!photo) { updateColor(); return; }
        if (!['image/jpeg','image/png','image/webp'].includes(photo.type) || photo.size > 2 * 1024 * 1024) {
            file.value = '';
            error.textContent = 'Choose a JPG, PNG or WebP image up to 2 MB.';
            error.hidden = false; updateColor(); return;
        }
        objectUrl = URL.createObjectURL(photo); showPhoto(objectUrl);
    });
    editor.addEventListener('submit', () => {
        const submit = editor.querySelector('[type="submit"]');
        submit.disabled = true; submit.textContent = 'Saving…';
    });
    updateColor();
}
