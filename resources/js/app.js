import './contact.js';
import './montage.js';
import './chapters.js';
import './analytics.js';

document.documentElement.classList.add('js');

const menu = document.querySelector('.menu-button');
const navigation = document.querySelector('#navigation');

function setMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
}

if (menu) {
    menu.hidden = false;
    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) setMenu(false);
    });
    document.addEventListener('focusin', event => {
        if (!navigation.contains(event.target) && !menu.contains(event.target)) setMenu(false);
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            menu.focus();
        }
    });
}

function setupPreview(trigger, dialog) {
    const preview = document.querySelector('[data-preview]');
    if (!preview || !('IntersectionObserver' in window)) return;

    const limit = Number(preview.dataset.previewSeconds);
    const toggle = document.querySelector('[data-toggle-preview]');
    const label = toggle.querySelector('span');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let enabled = !reduced.matches && !navigator.connection?.saveData;
    let visible = false;

    function update() {
        toggle.classList.toggle('paused', !enabled);
        label.textContent = enabled ? 'Voorbeeld pauzeren' : 'Voorbeeld afspelen';
        if (!enabled || !visible || document.hidden || dialog.open) {
            preview.pause();
            return;
        }

        if (!preview.src) preview.src = trigger.href;
        preview.play().catch(error => {
            if (error.name === 'AbortError') return;
            enabled = false;
            update();
        });
    }

    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        enabled = !enabled;
        update();
    });
    reduced.addEventListener('change', () => {
        if (reduced.matches) {
            enabled = false;
            update();
        }
    });
    document.addEventListener('visibilitychange', update);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        update();
    }).observe(preview);
    preview.addEventListener('timeupdate', () => {
        if (preview.currentTime >= limit) preview.currentTime = 0;
    });
    preview.addEventListener('seeked', () => {
        // WebKit can pause when looping a clip shorter than the preview.
        if (preview.paused) update();
    });
    preview.addEventListener('error', () => {
        if (document.activeElement === toggle) trigger.focus({preventScroll: true});
        toggle.hidden = true;
        enabled = false;
    });

    return update;
}

function embedVideo(container, src, title) {
    const iframe = document.createElement('iframe');
    iframe.title = title;
    iframe.allow = 'autoplay; fullscreen; picture-in-picture';
    iframe.src = src;
    container.replaceChildren(iframe);
    return iframe;
}

const showreel = document.querySelector('#showreel');
if (showreel?.showModal) {
    const trigger = document.querySelector('[data-open-showreel]');
    const screen = showreel.querySelector('.showreel-screen');
    const close = showreel.querySelector('[data-close-showreel]');
    const video = showreel.querySelector('video');
    const embed = showreel.querySelector('[data-showreel-embed]');
    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', showreel.id);
    const updatePreview = setupPreview(trigger, showreel);

    trigger.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        showreel.showModal();
        updatePreview?.();
        if (video) {
            video.play().catch(() => video.focus());
        } else {
            embedVideo(embed, embed.dataset.showreelEmbed, 'Showreel');
        }
        if (document.fullscreenEnabled) {
            screen.requestFullscreen().catch(() => close.focus());
        }
    });
    close.addEventListener('click', () => showreel.close());
    showreel.addEventListener('close', async () => {
        updatePreview?.();
        video?.load();
        embed?.replaceChildren();
        if (document.fullscreenElement === screen) await document.exitFullscreen();
        trigger.focus({preventScroll: true});
    });
}

document.querySelectorAll('[data-embed]').forEach(link => {
    link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        embedVideo(link.closest('.player'), link.dataset.embed, link.dataset.title).focus();
    });
});

const filters = document.querySelector('.filters');
const results = document.querySelector('[data-results]');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const modes = document.querySelector('.view-mode');

function updatePortfolioHead(page) {
    const metadata = 'title, link[rel="canonical"], meta[name="description"], meta[name="robots"], meta[property^="og:"], meta[name^="twitter:"], script[type="application/ld+json"]';
    const incoming = page.head.querySelectorAll(metadata);
    document.head.querySelectorAll(metadata).forEach(node => node.remove());
    document.head.append(...incoming);
}

function openLinkedService() {
    const service = document.querySelector('#diensten details:target');
    if (service) service.open = true;
}

openLinkedService();
window.addEventListener('hashchange', openLinkedService);

function revealWorks() {
    if (reducedMotion.matches) return;
    results.querySelectorAll('.work').forEach((item, index) => {
        item.animate([{opacity: 0, transform: 'translateY(12px)'}, {opacity: 1, transform: 'none'}],
            {duration: 360, delay: Math.min(5, index) * 55, easing: 'ease-out', fill: 'backwards'});
    });
}

if (modes) {
    const switches = modes.querySelectorAll('button');
    for (const option of switches) {
        option.addEventListener('click', () => {
            if (option.getAttribute('aria-pressed') === 'true') return;
            switches.forEach(button => button.setAttribute('aria-pressed', String(button === option)));
            results.classList.toggle('is-list', option.dataset.mode === 'list');
            revealWorks();
        });
    }
    modes.hidden = false;
}

if (filters) {
    let pending;
    filters.addEventListener('click', async event => {
        const link = event.target.closest('a');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        pending?.abort();
        const request = new AbortController();
        pending = request;
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(link.href, {signal: request.signal});
            if (!response.ok) throw new Error(String(response.status));
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = page.querySelector('[data-results]');
            if (!updated) throw new Error('Geen projectlijst gevonden');
            if (request.signal.aborted) return;
            results.replaceChildren(...updated.childNodes);
            updatePortfolioHead(page);
            filters.querySelector('[aria-current]')?.removeAttribute('aria-current');
            link.setAttribute('aria-current', 'true');
            history.replaceState(null, '', link.href);
            revealWorks();
        } catch (error) {
            if (!request.signal.aborted) location.assign(link.href);
        } finally {
            if (!request.signal.aborted) results.removeAttribute('aria-busy');
        }
    });
}

document.querySelector('[data-feedback]')?.focus();

const sections = document.querySelectorAll('.front main > section');
if (sections.length && 'IntersectionObserver' in window) {
    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            reveal.unobserve(entry.target);
            if (!reducedMotion.matches && !entry.target.contains(document.activeElement)) {
                entry.target.animate([{transform:'translateY(18px)', opacity:.45}, {transform:'none',opacity:1}],
                    {duration: 480, easing:'cubic-bezier(.2,.8,.2,1)'});
            }
        }
    });
    document.querySelectorAll('.block-section h2, .about-art, .services').forEach(element => reveal.observe(element));
}

const still = document.querySelector('#still');
if (still?.showModal) {
    const trigger = document.querySelector('[data-enlarge]');
    trigger.hidden = false;
    trigger.addEventListener('click', () => still.showModal());
    still.addEventListener('click', event => {
        if (event.target === still || event.target.closest('button')) still.close();
    });
    still.addEventListener('close', () => {
        if (document.activeElement === document.body) trigger.focus({preventScroll: true});
    });
}

function recoverImage(image) {
    if (!(image instanceof HTMLImageElement) || image.dataset.recovered) return;
    image.dataset.recovered = 'true';
    image.removeAttribute('srcset');
    image.src = '/logo.webp';
}
document.addEventListener('error', event => recoverImage(event.target), true);
for (const image of document.images) {
    if (image.complete && !image.naturalWidth) recoverImage(image);
}
