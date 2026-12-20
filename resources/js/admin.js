import { enableProjectOrder } from './project-order';

const megabyte = 1024 * 1024;
const supportedTypes = ['image/jpeg', 'image/png', 'image/webp'];

function enhancePassword(button) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const label = button.querySelector('span');
    const caps = input.closest('.field').querySelector('[data-caps-lock]');

    function showPassword(visible) {
        input.type = visible ? 'text' : 'password';
        label.textContent = visible ? 'Verberg' : 'Toon';
    }

    button.hidden = false;
    button.addEventListener('click', () => showPassword(input.type === 'password'));
    input.addEventListener('keyup', event => { caps.hidden = !event.getModifierState('CapsLock'); });
    input.addEventListener('blur', () => { caps.hidden = true; });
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
        option.setAttribute('aria-selected', 'false');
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

    function placeList() {
        if (list.hidden) return;
        const bounds = input.getBoundingClientRect();
        const top = window.visualViewport?.offsetTop ?? 0;
        const bottom = top + (window.visualViewport?.height ?? window.innerHeight);
        const below = bottom - bounds.bottom;
        list.classList.toggle('above', below < list.offsetHeight + 10 && bounds.top - top > below);
    }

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
            option.toggleAttribute('data-current', option.textContent === input.value.trim());
            return !option.hidden;
        });
        expand(matches.length > 0);
        placeList();
        list.scrollTop = 0;
    }

    function choose(option) {
        input.value = option.textContent;
        expand(false);
        input.focus();
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }

    expand(false);
    window.visualViewport?.addEventListener('resize', placeList);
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

function enhanceProjectPreview(card) {
    const form = card.closest('form');
    const cover = card.querySelector('.sample-cover');
    const category = card.querySelector('.sample-category');
    const title = card.querySelector('.sample-title');
    const role = card.querySelector('.sample-role');
    const fallback = card.querySelector('[data-fallback]');
    const remote = card.querySelector('[data-link-notice]');
    const saved = form.querySelector('img.preview');
    const remove = form.querySelector('#remove_image');
    const published = form.querySelector('#is_published');
    const hint = form.querySelector('[data-publication-hint]');
    const value = name => form.elements.namedItem(name).value.trim();

    if (saved) cover.prepend(saved);

    function refresh() {
        category.textContent = value('category');
        title.textContent = value('title') || 'Projecttitel';
        role.textContent = [value('role'), value('year')].filter(Boolean).join(' · ');
        cover.classList.toggle('with-video', value('video') !== '');
        remote.hidden = value('image') === '';
        if (saved) saved.hidden = remove?.checked || !remote.hidden;
        fallback.hidden = !remote.hidden || saved?.hidden === false;
    }

    function updatePublicationHint() {
        hint.textContent = published.checked
            ? 'Na het opslaan is dit project openbaar.'
            : 'Je bewaart dit project als concept.';
    }

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    published.addEventListener('change', updatePublicationHint);
    refresh();
    updatePublicationHint();
    card.hidden = false;
}

function preventImageConflict(field) {
    const file = field.querySelector('input[type=file]');
    const link = field.querySelector('input[type=url]');
    const remove = field.querySelector('input[type=checkbox]');
    const notice = field.querySelector('[data-conflict]');

    function validate() {
        const choices = [file.files.length, link.value.trim(), remove?.checked].filter(Boolean);
        const warning = choices.length > 1 ? 'Kies één actie per afbeelding. Upload, vul een link in of verwijder het huidige beeld.' : '';
        if (notice.textContent !== warning) notice.textContent = warning;
        link.setCustomValidity(remove?.checked ? '' : warning);
        if (remove) remove.setCustomValidity(remove.checked ? warning : '');
    }

    field.addEventListener('input', validate);
    field.addEventListener('change', validate);
    validate();
}

async function prepareImage(file, preview) {
    const supported = file.type ? supportedTypes.includes(file.type) : /\.(jpe?g|png|webp)$/i.test(file.name);
    if (!supported || file.size > 20 * megabyte) {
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
    const field = container.closest('[data-image-field]');
    const cover = field.querySelector('.sample-cover');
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
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.focus();
    });

    input.addEventListener('change', async () => {
        const file = input.files[0];
        field.querySelector('canvas')?.remove();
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
            if (cover) cover.prepend(preview);
            else status.before(preview);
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

function enhanceGallery(editor) {
    const input = editor.querySelector('#gallery_upload');
    const status = editor.querySelector('[role=status]');
    const previews = editor.querySelector('[data-gallery-previews]');
    const template = editor.querySelector('template');
    const reset = editor.querySelector('button');
    editor.querySelector('#gallery-size').textContent = 'JPG, PNG of WebP tot 20 MB per foto. Grote beelden worden op dit apparaat verkleind.';

    reset.addEventListener('click', () => {
        input.value = '';
        input.dispatchEvent(new Event('change'));
        input.focus();
    });

    input.addEventListener('change', async () => {
        const files = input.files;
        reset.hidden = !files.length;
        previews.hidden = true;
        previews.replaceChildren();
        status.classList.remove('invalid');
        status.textContent = '';
        input.removeAttribute('aria-invalid');
        input.setCustomValidity('');
        if (!files.length) return;

        input.setCustomValidity('Wacht tot de foto’s klaar zijn.');
        try {
            if (files.length > 10) throw new RangeError('Kies maximaal 10 foto’s per keer.');
            const transfer = new DataTransfer();
            const preview = document.createElement('canvas');
            for (const [index, file] of Array.from(files).entries()) {
                status.textContent = `Foto ${index + 1} van ${files.length} voorbereiden…`;
                const prepared = await prepareImage(file, preview);
                if (input.files[index] !== file) return;
                transfer.items.add(prepared);

                const item = template.content.cloneNode(true);
                item.querySelector('span').textContent = `Beschrijving nieuwe foto ${index + 1} (optioneel)`;
                const thumbnail = item.querySelector('canvas');
                const scale = Math.min(1, 540 / Math.max(preview.width, preview.height));
                thumbnail.width = Math.max(1, Math.round(preview.width * scale));
                thumbnail.height = Math.max(1, Math.round(preview.height * scale));
                thumbnail.getContext('2d').drawImage(preview, 0, 0, thumbnail.width, thumbnail.height);
                previews.append(item);
            }
            input.files = transfer.files;
            previews.hidden = false;
            status.textContent = 'Klaar om op te slaan. Je kunt nu per foto een beschrijving invullen.';
            input.setCustomValidity('');
        } catch (error) {
            if (input.files !== files || !files.length) return;
            status.textContent = error instanceof RangeError ? error.message : 'Een foto is niet leesbaar. Controleer je selectie.';
            status.classList.add('invalid');
            input.setAttribute('aria-invalid', 'true');
            input.setCustomValidity(status.textContent);
        }
    });
}

document.querySelectorAll('[data-password-toggle]').forEach(enhancePassword);
document.querySelectorAll('[data-project-list]').forEach(enableProjectOrder);
document.querySelectorAll('.input-group input[list]').forEach(enhanceSuggestions);
document.querySelectorAll('[data-project-preview]').forEach(enhanceProjectPreview);
document.querySelectorAll('[data-image-field]').forEach(preventImageConflict);
document.querySelectorAll('.field textarea').forEach(input => {
    const counter = input.closest('.field').querySelector('[data-counter]');
    const update = () => { counter.textContent = `${input.value.length} / ${input.maxLength}`; };
    input.addEventListener('input', update);
    update();
    counter.hidden = false;
});

if ('createImageBitmap' in window && 'DataTransfer' in window) {
    document.querySelectorAll('[data-image-upload]').forEach(enhanceUpload);
    document.querySelectorAll('[data-gallery-editor]').forEach(enhanceGallery);
}
