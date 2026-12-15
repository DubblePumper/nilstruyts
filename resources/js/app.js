import './contact.js';
import './montage.js';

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

function setupGallery(gallery) {
    const scenes = gallery.querySelectorAll('.scene');
    const shots = gallery.querySelectorAll('.shot');
    const frames = gallery.querySelectorAll('.strip button');
    const ruler = gallery.querySelector('.ruler');
    const dial = ruler?.querySelector('input');
    const loop = gallery.querySelector('[data-loop]');
    const toggle = gallery.querySelector('[data-loop-toggle]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let index = 0;
    let motion = !reduced.matches && !navigator.connection?.saveData;
    let visible = true;

    function updateLoop() {
        if (!loop) return;
        if (index === 0 && motion && visible && !document.hidden && !document.querySelector('dialog[open]')) {
            loop.play().catch(() => {
                if (loop.error) toggle.hidden = true;
            });
        } else {
            loop.pause();
        }
    }

    if (loop) {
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
        }).observe(gallery);
    }
    if (!frames.length) return;
    dial.addEventListener('input', () => select(Number(dial.value)));

    function select(next) {
        index = (next + frames.length) % frames.length;
        shots.forEach((shot, i) => {
            const active = i === index;
            shot.hidden = !active;
            frames[i].setAttribute('aria-pressed', String(active));
            scenes[i].classList.toggle('is-current', active);
        });
        dial.value = String(index);
        dial.setAttribute('aria-valuetext', frames[index].getAttribute('aria-label'));
        ruler.style.setProperty('--position', (index * 100 / (frames.length - 1)) + '%');
        gallery.querySelector('[data-counter]').textContent = String(index + 1).padStart(2, '0');
        updateLoop();
    }

    gallery.querySelector('.reel-controls').hidden = false;
    gallery.querySelector('[data-prev]').addEventListener('click', () => select(index - 1));
    gallery.querySelector('[data-next]').addEventListener('click', () => select(index + 1));
    frames.forEach((button, i) => button.addEventListener('click', () => select(i)));
    gallery.addEventListener('keydown', event => {
        if (event.target === dial) return;
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        select(index + (event.key === 'ArrowLeft' ? -1 : 1));
        if (!event.target.closest('.transport')) frames[index].focus({preventScroll: true});
    });

    let start;
    gallery.addEventListener('touchstart', event => {
        start = event.target !== dial && event.touches.length === 1 ? event.touches[0] : null;
    }, {passive: true});
    gallery.addEventListener('touchend', event => {
        if (!start) return;
        const dx = event.changedTouches[0].clientX - start.clientX;
        const dy = event.changedTouches[0].clientY - start.clientY;
        if (Math.abs(dx) > 55 && Math.abs(dx) > 2 * Math.abs(dy)) select(index + (dx > 0 ? -1 : 1));
        start = null;
    }, {passive: true});
}

const gallery = document.querySelector('[data-gallery]');
if (gallery) setupGallery(gallery);

const grade = document.querySelector('.grade');
if (grade) {
    const split = grade.querySelector('input');
    const compare = grade.querySelector('.compare');
    const styles = grade.querySelectorAll('button');
    function updateSplit() {
        compare.style.setProperty('--split', split.value + '%');
        split.setAttribute('aria-valuetext', split.value + '% vóór, ' + (100 - Number(split.value)) + '% na');
        compare.querySelector('.before').hidden = split.value < 25;
        compare.querySelector('.after').hidden = split.value > 75;
    }
    split.addEventListener('input', updateSplit);
    for (const style of styles) {
        style.addEventListener('click', () => {
            grade.dataset.look = style.dataset.grade;
            styles.forEach(button => button.setAttribute('aria-pressed', String(button === style)));
            if (split.value > 90) {
                split.value = '44';
                updateSplit();
            }
        });
    }
    updateSplit();
    grade.hidden = false;
}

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

const sections = document.querySelectorAll('.front main > [id], .hero');
if (sections.length && 'IntersectionObserver' in window) {
    const links = [...navigation.querySelectorAll('a')];
    const active = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            const hash = entry.target.id ? '#' + entry.target.id : '';
            links.forEach(link => {
                if (link.hash === hash) link.setAttribute('aria-current', hash ? 'location' : 'page');
                else link.removeAttribute('aria-current');
            });
        }
    }, {rootMargin: '-20% 0px -55% 0px'});
    sections.forEach(section => active.observe(section));

    const reveal = new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            reveal.unobserve(entry.target);
            if (!reducedMotion.matches && !location.hash && !entry.target.contains(document.activeElement)) {
                entry.target.animate([{transform:'translateY(18px)', opacity:.45}, {transform:'none',opacity:1}],
                    {duration: 480, easing:'cubic-bezier(.2,.8,.2,1)'});
            }
        }
    });
    document.querySelectorAll('.block-section h2, .about-art, .services, .grade').forEach(element => reveal.observe(element));
}

function recoverImage(image) {
    if (!(image instanceof HTMLImageElement) || image.dataset.recovered) return;
    image.dataset.recovered = 'true';
    image.removeAttribute('srcset');
    image.src = image.closest('.logo') ? '/logo.webp' : '/images/hero.webp';
}
document.addEventListener('error', event => recoverImage(event.target), true);
for (const image of document.images) {
    if (image.complete && !image.naturalWidth) recoverImage(image);
}
