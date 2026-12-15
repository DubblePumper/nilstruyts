const chapters = document.querySelector('.chapters');
if (chapters) {
    const links = [...chapters.querySelectorAll('a')];
    const sections = links.map(link => document.querySelector(link.hash));
    const navigation = document.querySelectorAll('#navigation a, .contact-link');
    const playhead = chapters.querySelector('.ruler-track span');
    const header = document.querySelector('.site-header');
    let offsets = [];
    let last = -1;
    let pending = false;
    function update() {
        pending = false;
        const max = Math.max(document.documentElement.scrollHeight - innerHeight, 1);
        const index = scrollY >= max - 3 ? links.length - 1
            : Math.max(0, offsets.findLastIndex(offset => offset <= scrollY + Math.min(innerHeight * .18, 110)));
        if (index !== last) {
            for (const link of [...links, ...navigation]) {
                if ((link.hash || '#top') === links[index].hash) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            }
            last = index;
        }
        const start = offsets[index];
        const end = offsets[index + 1] ?? max;
        const phase = Math.max(0, Math.min(1, (scrollY - start) / Math.max(end - start, 1)));
        playhead.style.top = Math.min(100, (index + phase) * 100 / (links.length - 1)) + '%';
    }
    function measure() {
        const height = header.offsetHeight;
        offsets = sections.map((section, index) => !index ? 0 : section.getBoundingClientRect().top + scrollY - height);
        update();
    }
    chapters.hidden = false;
    measure();
    const observer = new ResizeObserver(measure);
    for (const section of sections) observer.observe(section);
    window.addEventListener('resize', measure, {passive: true});
    window.addEventListener('scroll', () => {
        if (pending) return;
        pending = true;
        requestAnimationFrame(update);
    }, {passive: true});

    chapters.addEventListener('keydown', event => {
        const index = links.indexOf(event.target);
        if (index < 0 || !['ArrowUp','ArrowDown','Home','End'].includes(event.key)) return;
        event.preventDefault();
        const next = {ArrowUp: index - 1, ArrowDown: index + 1, Home: 0, End: links.length - 1};
        links[(next[event.key] + links.length) % links.length].focus({preventScroll: true});
    });
}
