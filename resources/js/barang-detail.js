const ALLOWED_PHOTO_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const DEFAULT_MAX_PHOTO_KB = 2048;

export function initBarangDetailModule() {
    document.querySelectorAll('[data-trigger-photo-upload]').forEach((triggerBtn) => {
        triggerBtn.addEventListener('click', () => {
            const inputId = triggerBtn.getAttribute('data-trigger-photo-upload') || 'drugPhotoUpload';
            const fileInput = document.getElementById(inputId);
            if (fileInput) {
                fileInput.click();
            }
        });
    });

    const photoBox = document.querySelector('[data-drug-photo-box]');
    if (photoBox) {
        const form = photoBox.querySelector('[data-drug-photo-form]');
        const input = photoBox.querySelector('[data-drug-photo-input]');
        const previewImg = photoBox.querySelector('[data-photo-preview-img]');
        const placeholder = photoBox.querySelector('[data-photo-placeholder]');
        const errorBox = photoBox.querySelector('[data-photo-client-error]');

        const reportPhotoError = (message) => {
            if (errorBox) {
                errorBox.textContent = message;
                errorBox.classList.remove('hidden');
            }
            if (typeof window.showToast === 'function') {
                window.showToast(message, 'error');
            }
        };

        if (form && input) {
            const maxKb = Number(form.getAttribute('data-max-kb') || DEFAULT_MAX_PHOTO_KB);

            input.addEventListener('change', () => {
                if (!input.files || input.files.length === 0) {
                    return;
                }

                const file = input.files[0];

                if (errorBox) {
                    errorBox.textContent = '';
                    errorBox.classList.add('hidden');
                }

                if (!ALLOWED_PHOTO_TYPES.has(file.type)) {
                    input.value = '';
                    reportPhotoError('Format foto harus JPG, PNG, atau WebP.');
                    return;
                }

                if (file.size > maxKb * 1024) {
                    input.value = '';
                    reportPhotoError('Ukuran foto melebihi batas maksimal 2 MB.');
                    return;
                }

                if (previewImg && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function') {
                    previewImg.src = URL.createObjectURL(file);
                    previewImg.classList.remove('hidden');
                }
                if (placeholder) {
                    placeholder.classList.add('hidden');
                    placeholder.classList.remove('flex');
                }

                form.submit();
            });
        }
    }

    const detailEditForm = document.querySelector('[data-detail-edit-form]');
    if (detailEditForm) {
        const jenisSelect = detailEditForm.querySelector('[data-detail-jenis-select]');
        const kategoriSelect = detailEditForm.querySelector('[data-detail-kategori-select]');

        if (jenisSelect && kategoriSelect) {
            jenisSelect.addEventListener('change', () => {
                const konsinyasiCatId = jenisSelect.getAttribute('data-konsinyasi-cat-id');
                if (jenisSelect.value === 'Konsinyasi' && konsinyasiCatId) {
                    kategoriSelect.value = konsinyasiCatId;
                }
            });
        }
    }
}
