import './contact.js';
import './montage.js';
import './chapters.js';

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

function setupBackgroundVideo(hero) {
    const loop = hero.querySelector('[data-loop]');
    if (!loop) return;
    const toggle = hero.querySelector('[data-loop-toggle]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let motion = !reduced.matches && !navigator.connection?.saveData;
    let visible = true;

    function updateLoop() {
        if (motion && visible && !document.hidden && !document.querySelector('dialog[open]')) {
            loop.play().catch(() => {
                if (loop.error) toggle.hidden = true;
            });
        } else {
            loop.pause();
        }
    }

    toggle.hidden = false;
    const showState = playing => {
        loop.classList.toggle('is-playing', playing);
        toggle.classList.toggle('playing', playing);
        toggle.setAttribute('aria-label', playing ? 'Achtergrondvideo pauzeren' : 'Achtergrondvideo afspelen');
    };
    loop.addEventListener('playing', () => showState(true));
    loop.addEventListener('pause', () => showState(false));
    loop.addEventListener('error', () => {
        showState(false);
        toggle.hidden = true;
    });
    toggle.addEventListener('click', () => {
        motion = loop.paused;
        updateLoop();
    });
    reduced.addEventListener('change', () => {
        if (reduced.matches) motion = false;
        updateLoop();
    });
    document.addEventListener('visibilitychange', updateLoop);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        updateLoop();
    }).observe(hero);
}

const hero = document.querySelector('.hero');
if (hero) setupBackgroundVideo(hero);

document.querySelectorAll('[data-embed]').forEach(link => {
    link.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const iframe = document.createElement('iframe');
        iframe.title = link.dataset.title;
        iframe.allow = 'autoplay; fullscreen; picture-in-picture';
        iframe.src = link.dataset.embed;
        link.closest('.player').replaceChildren(iframe);
        iframe.focus();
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
