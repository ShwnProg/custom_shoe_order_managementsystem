const colorPhoto = document.querySelector('#color-photo');
if (colorPhoto) {
    const preview = colorPhoto.closest('.admin-variant-photo').querySelector('.admin-variant-photo__preview');
    const original = preview.innerHTML;
    const error = document.createElement('p'); error.className = 'admin-field-error'; error.setAttribute('role', 'alert'); error.hidden = true;
    colorPhoto.after(error);
    let previewUrl;
    colorPhoto.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        preview.innerHTML = original; error.hidden = true;
        const file = colorPhoto.files[0]; if (!file) return;
        if (!['image/jpeg','image/png','image/webp'].includes(file.type) || file.size > 2*1024*1024 || !file.size) {
            colorPhoto.value = ''; error.textContent = 'Choose a JPG, PNG or WebP photo up to 2 MB.'; error.hidden = false; return;
        }
        previewUrl = URL.createObjectURL(file);
        const image = document.createElement('img'); image.alt = 'New shared color photo'; image.src = previewUrl;
        preview.replaceChildren(image);
    });
}
