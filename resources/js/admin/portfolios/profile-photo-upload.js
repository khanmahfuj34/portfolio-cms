/**
 * Portfolio CMS — Profile Photo Upload Preview & Drag-and-Drop
 *
 * Preserves the original selected File object untouched so server-side
 * Cloudinary processing handles resizing and optimization.
 */

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const ALLOWED_EXTENSIONS = /\.(jpe?g|png|webp)$/i;
const MAX_FILE_BYTES = 5 * 1024 * 1024; // 5 MB

function formatFileSize(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 KB';
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export function initProfilePhotoUpload() {
    const root = document.querySelector('[data-profile-photo-upload]');
    if (!root) return;

    const input = root.querySelector('[data-photo-input]');
    const dropzone = root.querySelector('[data-photo-dropzone]');
    const triggerBtn = root.querySelector('[data-photo-trigger]');
    const clearBtn = root.querySelector('[data-photo-clear]');
    const previewImg = root.querySelector('[data-photo-preview-img]');
    const placeholder = root.querySelector('[data-photo-placeholder]');
    const statusText = root.querySelector('[data-photo-status]');
    const fileMeta = root.querySelector('[data-photo-file-meta]');
    const clientError = root.querySelector('[data-photo-client-error]');
    const removeCheckbox = root.querySelector('[data-photo-remove-checkbox]');

    if (!(input instanceof HTMLInputElement) || !dropzone) return;

    const savedUrl = root.getAttribute('data-saved-url') || '';
    let activeObjectUrl = null;

    const revokeObjectUrl = () => {
        if (activeObjectUrl) {
            URL.revokeObjectURL(activeObjectUrl);
            activeObjectUrl = null;
        }
    };

    const setClientError = (message) => {
        if (!clientError) return;
        const textTarget = clientError.querySelector('[data-photo-client-error-text]');
        if (message) {
            if (textTarget) textTarget.textContent = message;
            clientError.classList.remove('hidden');
            input.setAttribute('aria-invalid', 'true');
        } else {
            if (textTarget) textTarget.textContent = '';
            clientError.classList.add('hidden');
            if (!root.hasAttribute('data-server-error')) {
                input.setAttribute('aria-invalid', 'false');
            }
        }
    };

    const showSavedOrEmptyState = () => {
        revokeObjectUrl();

        const isMarkedForRemoval = removeCheckbox instanceof HTMLInputElement && removeCheckbox.checked;

        if (savedUrl !== '' && !isMarkedForRemoval) {
            if (previewImg instanceof HTMLImageElement) {
                previewImg.src = savedUrl;
                previewImg.classList.remove('hidden');
            }
            if (placeholder) placeholder.classList.add('hidden');
            if (statusText) statusText.textContent = 'Current profile photo';
        } else {
            if (previewImg instanceof HTMLImageElement) {
                previewImg.removeAttribute('src');
                previewImg.classList.add('hidden');
            }
            if (placeholder) placeholder.classList.remove('hidden');
            if (statusText) {
                statusText.textContent = isMarkedForRemoval
                    ? 'Saved photo will be removed on save'
                    : 'No photo selected yet';
            }
        }

        if (fileMeta) {
            fileMeta.textContent = '';
            fileMeta.classList.add('hidden');
        }
        if (clearBtn) clearBtn.classList.add('hidden');
    };

    const applyFile = (file) => {
        if (!file) {
            showSavedOrEmptyState();
            return;
        }

        const isAllowedType = ALLOWED_TYPES.includes(file.type)
            || (file.type === '' && ALLOWED_EXTENSIONS.test(file.name));

        if (!isAllowedType) {
            input.value = '';
            setClientError('Allowed profile photo formats are JPG, JPEG, PNG, and WebP.');
            showSavedOrEmptyState();
            return;
        }

        if (file.size > MAX_FILE_BYTES) {
            input.value = '';
            setClientError('The profile photo may not be larger than 5 MB.');
            showSavedOrEmptyState();
            return;
        }

        setClientError('');
        revokeObjectUrl();

        if (removeCheckbox instanceof HTMLInputElement) {
            removeCheckbox.checked = false;
        }

        activeObjectUrl = URL.createObjectURL(file);

        if (previewImg instanceof HTMLImageElement) {
            previewImg.src = activeObjectUrl;
            previewImg.classList.remove('hidden');
        }
        if (placeholder) placeholder.classList.add('hidden');
        if (statusText) statusText.textContent = 'Selected photo preview';
        if (fileMeta) {
            fileMeta.textContent = `${file.name} (${formatFileSize(file.size)})`;
            fileMeta.classList.remove('hidden');
        }
        if (clearBtn) clearBtn.classList.remove('hidden');
    };

    if (triggerBtn) {
        triggerBtn.addEventListener('click', () => {
            input.click();
        });
    }

    dropzone.addEventListener('click', (event) => {
        if (event.target.closest('button, input, label, a')) return;
        input.click();
    });

    dropzone.addEventListener('keydown', (event) => {
        if (event.target !== dropzone) return;
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            input.click();
        }
    });

    input.addEventListener('change', () => {
        const file = input.files && input.files[0] ? input.files[0] : null;
        applyFile(file);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            input.value = '';
            setClientError('');
            showSavedOrEmptyState();
            if (triggerBtn) triggerBtn.focus();
        });
    }

    if (removeCheckbox instanceof HTMLInputElement) {
        removeCheckbox.addEventListener('change', () => {
            if (removeCheckbox.checked && input.value !== '') {
                input.value = '';
                setClientError('');
            }
            if (!(input.files && input.files[0])) {
                showSavedOrEmptyState();
            }
        });
    }

    const setDragging = (isDragging) => {
        dropzone.classList.toggle('border-brass', isDragging);
        dropzone.classList.toggle('bg-brass-wash/40', isDragging);
    };

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            setDragging(true);
        });
    });

    ['dragleave', 'dragend'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (!dropzone.contains(event.relatedTarget)) {
                setDragging(false);
            }
        });
    });

    dropzone.addEventListener('drop', (event) => {
        event.preventDefault();
        event.stopPropagation();
        setDragging(false);

        const droppedFile = event.dataTransfer?.files?.[0] ?? null;
        if (!droppedFile) return;

        try {
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(droppedFile);
            input.files = dataTransfer.files;
        } catch {
            // Fallback for older environments without mutable FileList assignment
        }

        applyFile(droppedFile);
    });

    window.addEventListener('beforeunload', revokeObjectUrl, { once: true });
}
