(() => {
    const lightbox = document.createElement('dialog');
    lightbox.className = 'media-lightbox';
    lightbox.setAttribute('aria-label', 'Pratinjau foto');
    lightbox.innerHTML = '<button type="button" class="media-lightbox-close" aria-label="Tutup">×</button><figure><img alt=""><figcaption></figcaption></figure>';
    document.body.append(lightbox);

    const lightboxImage = lightbox.querySelector('img');
    const caption = lightbox.querySelector('figcaption');
    const closeLightbox = () => lightbox.close();
    lightbox.querySelector('.media-lightbox-close').addEventListener('click', closeLightbox);
    lightbox.addEventListener('click', event => {
        if (event.target === lightbox || event.target === lightboxImage) closeLightbox();
    });

    document.querySelectorAll('#section-galeri img, #section-informasi img').forEach(image => {
        image.tabIndex = 0;
        image.setAttribute('role', 'button');
        image.setAttribute('aria-label', `Perbesar foto: ${image.alt || 'foto'}`);
        const open = () => {
            lightboxImage.src = image.currentSrc || image.src;
            lightboxImage.alt = image.alt || 'Foto galeri';
            caption.textContent = image.alt || 'Foto galeri';
            lightbox.showModal();
        };
        image.addEventListener('click', open);
        image.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });
    });

    document.querySelectorAll('#section-cctv .preview img').forEach(image => {
        const badge = image.parentElement.querySelector('.live');
        if (!badge) return;
        const setStatus = online => {
            badge.classList.toggle('off', !online);
            badge.lastChild.textContent = online ? 'LIVE' : 'OFFLINE';
        };
        image.addEventListener('load', () => setStatus(true));
        image.addEventListener('error', () => setStatus(false));
        if (image.complete) setStatus(image.naturalWidth > 0);
    });

    const imageInput = document.querySelector('#post-form input[type="file"][name="image"]');
    if (!imageInput) return;
    const imageField = imageInput.closest('.field, .form-field');
    const preview = document.createElement('img');
    preview.className = 'form-image-preview';
    preview.alt = 'Pratinjau foto';
    preview.hidden = true;
    imageField.append(preview);

    let objectUrl = null;
    let keepPreviewAfterReset = false;
    const showPreview = source => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        if (!source) {
            preview.removeAttribute('src');
            preview.hidden = true;
            return;
        }
        preview.src = source;
        preview.hidden = false;
    };

    imageInput.addEventListener('change', () => {
        const file = imageInput.files?.[0];
        if (!file) return;
        keepPreviewAfterReset = false;
        const url = URL.createObjectURL(file);
        showPreview(url);
        objectUrl = url;
    });
    imageInput.form?.addEventListener('reset', () => setTimeout(() => {
        if (!keepPreviewAfterReset) showPreview('');
        keepPreviewAfterReset = false;
    }));
    window.setPostImagePreview = path => {
        keepPreviewAfterReset = !!path;
        if (!path) return showPreview('');
        const url = /^(https?:|\/)/i.test(path) ? path : `/storage/${path.replace(/^\/+/, '')}`;
        showPreview(url);
    };
})();
