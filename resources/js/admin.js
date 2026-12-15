const megabyte = 1024 * 1024;
const supportedTypes = ['image/jpeg', 'image/png', 'image/webp'];

function enhancePassword(button) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const label = button.querySelector('span');

    function showPassword(visible) {
        input.type = visible ? 'text' : 'password';
        label.textContent = visible ? 'Verberg' : 'Toon';
    }

    button.hidden = false;
    button.addEventListener('click', () => showPassword(input.type === 'password'));
    input.form.addEventListener('submit', () => showPassword(false));
    window.addEventListener('pagehide', () => showPassword(false));
}

function enhanceSuggestions(input) {
    const group = input.closest('.input-group');
    const list = group.querySelector('[role=listbox]');
    const button = group.querySelector('[data-suggestions-toggle]');
    if (!input.list?.options.length) return;

    const options = Array.from(input.list.options, (item, index) => {
        const option = document.createElement('li');
        option.id = `${list.id}-${index}`;
        option.setAttribute('role', 'option');
        option.textContent = item.value;
        list.append(option);
        return option;
    });

    input.removeAttribute('list');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    button.setAttribute('aria-controls', list.id);
    button.hidden = false;
    let active;
    let matches;

    function expand(open) {
        list.hidden = !open;
        input.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-expanded', String(open));
        button.setAttribute('aria-label', open ? 'Categorieën sluiten' : 'Alle categorieën tonen');
        active?.setAttribute('aria-selected', 'false');
        active = null;
        input.removeAttribute('aria-activedescendant');
    }

    function suggest(text = '') {
        const query = text.trim().toLocaleLowerCase('nl-BE');
        matches = options.filter(option => {
            option.hidden = !option.textContent.toLocaleLowerCase('nl-BE').includes(query);
            return !option.hidden;
        });
        expand(matches.length > 0);
        list.scrollTop = 0;
    }

    function choose(option) {
        input.value = option.textContent;
        expand(false);
        input.focus();
    }

    expand(false);
    button.addEventListener('mousedown', event => event.preventDefault());
    button.addEventListener('click', () => {
        input.focus();
        if (list.hidden) suggest();
        else expand(false);
    });
    list.addEventListener('mousedown', event => event.preventDefault());
    list.addEventListener('click', event => {
        if (event.target.matches('[role=option]')) choose(event.target);
    });
    group.addEventListener('focusout', event => {
        if (!group.contains(event.relatedTarget)) expand(false);
    });
    input.addEventListener('click', () => suggest());
    input.addEventListener('input', () => suggest(input.value));
    input.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            expand(false);
        } else if (event.key === 'Enter' && active) {
            event.preventDefault();
            choose(active);
        } else if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            if (list.hidden) suggest();
            const down = event.key === 'ArrowDown';
            const index = active ? matches.indexOf(active) : (down ? -1 : 0);
            active?.setAttribute('aria-selected', 'false');
            active = matches[(index + (down ? 1 : -1) + matches.length) % matches.length];
            active.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', active.id);
            active.scrollIntoView({ block: 'nearest' });
        }
    });
}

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
    const zone = container.querySelector('.dropzone');
    const status = container.querySelector('[role=status]');
    const reset = container.querySelector('button');
    const hint = container.querySelector('small');
    hint.textContent = 'JPG, PNG of WebP tot 20 MB. Grote beelden worden op dit apparaat verkleind.';
    zone.classList.add('enhanced');
    zone.querySelector('span').hidden = false;
    input.addEventListener('dragenter', () => zone.classList.add('dragging'));
    input.addEventListener('dragleave', () => zone.classList.remove('dragging'));
    input.addEventListener('drop', () => zone.classList.remove('dragging'));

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
        input.removeAttribute('aria-invalid');
        status.classList.remove('invalid');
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
            const size = Math.ceil(prepared.size / 1024);
            status.textContent = `${file.name} · ${size} kB. ${prepared === file ? 'Klaar' : 'Verkleind en klaar'} om op te slaan.`;
            input.setCustomValidity('');
        } catch (error) {
            if (input.files[0] !== file) return;
            status.textContent = error instanceof RangeError ? error.message : 'Afbeelding niet leesbaar. Kies een ander bestand.';
            status.classList.add('invalid');
            input.setAttribute('aria-invalid', 'true');
            input.setCustomValidity(status.textContent);
        }
    });
}

document.querySelectorAll('[data-password-toggle]').forEach(enhancePassword);
document.querySelectorAll('.input-group input[list]').forEach(enhanceSuggestions);
document.querySelectorAll('.field textarea').forEach(input => {
    const counter = input.closest('.field').querySelector('[data-counter]');
    const update = () => { counter.textContent = `${input.value.length} / ${input.maxLength}`; };
    input.addEventListener('input', update);
    update();
    counter.hidden = false;
});

if ('createImageBitmap' in window && 'DataTransfer' in window) {
    document.querySelectorAll('[data-image-upload]').forEach(enhanceUpload);
}
