const megabyte = 1024 * 1024;
const supportedTypes = ['image/jpeg', 'image/png', 'image/webp'];

async function prepareImage(file, preview) {
    if (!supportedTypes.includes(file.type) || file.size > 20 * megabyte) {
        throw new RangeError('Kies een JPG, PNG of WebP van maximaal 20 MB.');
    }

    const bitmap = await createImageBitmap(file);
    const longest = Math.max(bitmap.width, bitmap.height);
    const scale = Math.min(1, 1920 / longest);
    preview.width = Math.max(1, Math.round(bitmap.width * scale));
    preview.height = Math.max(1, Math.round(bitmap.height * scale));
    preview.getContext('2d').drawImage(bitmap, 0, 0, preview.width, preview.height);
    bitmap.close();

    if (file.size <= 2 * megabyte && longest <= 4096) {
        return file;
    }

    const blob = await new Promise(resolve => preview.toBlob(resolve, 'image/webp', 0.83));
    if (!blob || blob.size > 2 * megabyte) {
        throw new RangeError('De afbeelding blijft te groot. Kies een kleiner bestand.');
    }

    return new File([blob], blob.type === 'image/webp' ? 'beeld.webp' : 'beeld.png', { type: blob.type });
}

function enhanceUpload(container) {
    const input = container.querySelector('input[type=file]');
    const status = container.querySelector('[role=status]');
    const reset = container.querySelector('button');
    const hint = container.querySelector('small');
    hint.textContent = 'JPG, PNG of WebP tot 20 MB. Grote beelden worden op dit apparaat verkleind.';

    reset.addEventListener('click', () => {
        input.value = '';
        input.dispatchEvent(new Event('change'));
        input.focus();
    });

    input.addEventListener('change', async () => {
        const file = input.files[0];
        container.querySelector('canvas')?.remove();
        reset.hidden = !file;
        input.setCustomValidity('');
        status.textContent = '';
        if (!file) return;

        status.textContent = 'Afbeelding voorbereiden…';
        input.setCustomValidity('Wacht tot de afbeelding klaar is.');
        try {
            const preview = document.createElement('canvas');
            const prepared = await prepareImage(file, preview);
            if (input.files[0] !== file) return;
            if (prepared !== file) {
                const transfer = new DataTransfer();
                transfer.items.add(prepared);
                input.files = transfer.files;
            }
            preview.className = 'preview';
            preview.setAttribute('aria-hidden', 'true');
            status.before(preview);
            status.textContent = 'Afbeelding klaar. Sla je wijzigingen op om ze te bewaren.';
            input.setCustomValidity('');
        } catch (error) {
            if (input.files[0] !== file) return;
            status.textContent = error instanceof RangeError ? error.message : 'Afbeelding niet leesbaar. Kies een ander bestand.';
            input.setCustomValidity(status.textContent);
        }
    });
}

if ('createImageBitmap' in window && 'DataTransfer' in window) {
    document.querySelectorAll('[data-image-upload]').forEach(enhanceUpload);
}
