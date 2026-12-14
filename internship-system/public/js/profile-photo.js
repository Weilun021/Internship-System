/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

import { clamp, cropGeometry } from './photo-crop.mjs';

(() => {
    const form = document.querySelector('[data-photo-upload]');
    const dialog = document.querySelector('[data-photo-editor]');
    const canvas = dialog?.querySelector('[data-crop-canvas]');
    const context = canvas?.getContext('2d');

    if (!form || !context || typeof dialog.showModal !== 'function') {
        return;
    }

    const fileInput = form.querySelector('input[type="file"]');
    const chooseButton = form.querySelector('[data-photo-choose]');
    const pageError = document.querySelector('[data-photo-error]');
    const stage = dialog.querySelector('[data-crop-stage]');
    const zoomControl = dialog.querySelector('[data-crop-zoom]');
    const saveButton = dialog.querySelector('[data-crop-save]');
    const cancelButton = dialog.querySelector('[data-crop-cancel]');
    const cropError = dialog.querySelector('[data-crop-error]');
    const previewSize = canvas.width;
    let image = null;
    let imageUrl = null;
    let zoom = 1;
    let offsetX = 0;
    let offsetY = 0;
    let drag = null;
    let busy = false;

    form.querySelectorAll('[data-photo-fallback]').forEach((element) => {
        element.hidden = true;
    });
    chooseButton.hidden = false;
    fileInput.required = false;

    const showError = (element, message) => {
        element.textContent = message;
        element.hidden = !message;
    };

    const geometry = () => cropGeometry(
        image.naturalWidth, image.naturalHeight, previewSize, zoom, offsetX, offsetY,
    );

    const draw = () => {
        if (!image) {
            return;
        }

        const crop = geometry();
        offsetX = crop.offsetX;
        offsetY = crop.offsetY;
        context.fillStyle = '#fff';
        context.fillRect(0, 0, previewSize, previewSize);
        context.drawImage(image, crop.drawX, crop.drawY, crop.width, crop.height);
    };

    const setZoom = (value) => {
        zoom = clamp(value, 1, 3);
        zoomControl.value = zoom.toFixed(2);
        draw();
    };

    const setBusy = (value) => {
        busy = value;
        saveButton.disabled = value;
        cancelButton.disabled = value;
        zoomControl.disabled = value;
        saveButton.textContent = value ? 'Saving…' : 'Save photo';
        dialog.setAttribute('aria-busy', String(value));
    };

    const reset = () => {
        if (imageUrl) {
            URL.revokeObjectURL(imageUrl);
        }
        imageUrl = null;
        image = null;
        drag = null;
        fileInput.value = '';
        chooseButton.disabled = false;
        stage.classList.remove('is-dragging');
    };

    chooseButton.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        const file = fileInput.files[0];
        if (!file) {
            return;
        }

        showError(pageError, '');
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
            showError(pageError, 'Choose a JPG, PNG or WebP image up to 2 MB.');
            reset();
            return;
        }

        chooseButton.disabled = true;
        imageUrl = URL.createObjectURL(file);
        const selectedImage = new Image();
        selectedImage.onload = () => {
            if (selectedImage.naturalWidth > 4096 || selectedImage.naturalHeight > 4096) {
                showError(pageError, 'Choose a photo no larger than 4096 by 4096 pixels.');
                reset();
                return;
            }

            image = selectedImage;
            offsetX = 0;
            offsetY = 0;
            setZoom(1);
            showError(cropError, '');
            dialog.showModal();
            stage.focus();
        };
        selectedImage.onerror = () => {
            showError(pageError, 'This image could not be opened. Choose another photo.');
            reset();
        };
        selectedImage.src = imageUrl;
    });

    zoomControl.addEventListener('input', () => setZoom(Number(zoomControl.value)));
    stage.addEventListener('wheel', (event) => {
        if (busy || event.ctrlKey || event.metaKey) {
            return;
        }
        event.preventDefault();
        const delta = event.deltaY * (event.deltaMode === 1 ? 16 : 1);
        setZoom(zoom * Math.exp(-delta * 0.002));
    }, { passive: false });

    stage.addEventListener('pointerdown', (event) => {
        if (busy || event.button !== 0 || !event.isPrimary) {
            return;
        }
        event.preventDefault();
        stage.focus();
        stage.setPointerCapture(event.pointerId);
        drag = { x: event.clientX, y: event.clientY, offsetX, offsetY };
        stage.classList.add('is-dragging');
    });

    stage.addEventListener('pointermove', (event) => {
        if (!drag || busy) {
            return;
        }
        const ratio = previewSize / stage.getBoundingClientRect().width;
        offsetX = drag.offsetX + (event.clientX - drag.x) * ratio;
        offsetY = drag.offsetY + (event.clientY - drag.y) * ratio;
        draw();
    });

    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((type) => {
        stage.addEventListener(type, () => {
            drag = null;
            stage.classList.remove('is-dragging');
        });
    });

    stage.addEventListener('keydown', (event) => {
        if (busy || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) {
            return;
        }
        event.preventDefault();
        const step = event.shiftKey ? 20 : 5;
        offsetX += event.key === 'ArrowLeft' ? -step : (event.key === 'ArrowRight' ? step : 0);
        offsetY += event.key === 'ArrowUp' ? -step : (event.key === 'ArrowDown' ? step : 0);
        draw();
    });

    cancelButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', (event) => {
        if (busy) {
            event.preventDefault();
        }
    });
    dialog.addEventListener('close', () => {
        reset();
        chooseButton.focus();
    });

    const croppedPhoto = () => new Promise((resolve, reject) => {
        const output = document.createElement('canvas');
        output.width = 512;
        output.height = 512;
        const outputContext = output.getContext('2d');
        const crop = geometry();
        outputContext.fillStyle = '#fff';
        outputContext.fillRect(0, 0, 512, 512);
        outputContext.drawImage(image, crop.sourceX, crop.sourceY, crop.sourceSize, crop.sourceSize, 0, 0, 512, 512);
        output.toBlob((blob) => {
            if (blob) {
                resolve(blob);
            } else {
                reject(new Error('The photo could not be prepared. Try another image.'));
            }
        }, 'image/jpeg', 0.9);
    });

    saveButton.addEventListener('click', async () => {
        if (busy || !image) {
            return;
        }
        setBusy(true);
        showError(cropError, '');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);

        try {
            const data = new FormData(form);
            data.set('photo', await croppedPhoto(), 'profile-photo.jpg');
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: data,
                signal: controller.signal,
            });
            const result = await response.json().catch(() => ({}));
            if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) {
                throw new Error('Your session may have expired. Refresh the page and sign in again.');
            }
            if (!response.ok) {
                const message = response.status === 419 || response.status === 401
                    ? 'Your session expired. Refresh the page and sign in again.'
                    : (result.errors?.photo?.[0] || 'Your photo could not be saved. Please try again.');
                throw new Error(message);
            }

            window.location.assign(form.dataset.profileUrl);
        } catch (error) {
            showError(cropError, error.name === 'AbortError' ? 'The request timed out. Please try again.' : error.message);
            setBusy(false);
        } finally {
            clearTimeout(timeout);
        }
    });
})();
