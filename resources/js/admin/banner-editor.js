export function initAdminBannerEditors() {
    document.querySelectorAll('[data-admin-banner-editor]').forEach(form => {
        if (form.dataset.bannerReady) return;
        form.dataset.bannerReady = 'true';
        const preview = form.querySelector('[data-banner-preview]');
        if (!preview) return;
        const defaults = { title: 'Sarlavha', primary_label: 'Katalogni ko‘rish', secondary_label: 'Kashta buyurtmasi' };
        const photo = preview.querySelector('[data-banner-photo]');
        const reference = preview.querySelector('[data-banner-reference]');
        const note = form.querySelector('[data-banner-file-note]');
        const fileInput = form.querySelector('[name="image"]');
        let objectUrl;
        const updateText = () => {
            preview.querySelectorAll('[data-banner-text]').forEach(element => {
                const name = element.dataset.bannerText;
                const value = form.elements.namedItem(name)?.value?.trim() || defaults[name] || '';
                element.textContent = value;
                element.hidden = value === '';
            });
            preview.querySelector('[data-banner-hidden]').hidden = form.elements.namedItem('is_active').checked;
        };
        const updateImage = () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            objectUrl = undefined;
            const file = fileInput.files?.[0];
            let src = form.elements.namedItem('clear_image')?.checked ? preview.dataset.approvedImage : preview.dataset.currentImage;
            if (file && file.type.startsWith('image/')) {
                objectUrl = URL.createObjectURL(file);
                src = objectUrl;
            }
            const approved = src === preview.dataset.approvedImage;
            reference.hidden = !approved;
            photo.hidden = approved;
            if (!approved) photo.src = src;
            note.textContent = file ? 'Tanlangan rasm: ' + file.name : 'Hozirgi rasm yonidagi ko‘rinishda turibdi.';
        };
        form.addEventListener('input', updateText);
        fileInput.addEventListener('change', updateImage);
        form.elements.namedItem('clear_image')?.addEventListener('change', updateImage);
        window.addEventListener('pagehide', () => { if (objectUrl) URL.revokeObjectURL(objectUrl); }, { once: true });
        updateText();
        updateImage();
    });
}
