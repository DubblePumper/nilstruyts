export function enableProjectOrder(list) {
    const rows = [...list.querySelectorAll('[data-position]')];
    if (rows.length < 2 || !window.PointerEvent || !HTMLFormElement.prototype.requestSubmit) return;

    document.querySelector('[data-drag-hint]').hidden = false;
    document.querySelector('[data-button-hint]').hidden = true;
    let active = false;

    rows.forEach((row, from) => {
        const handle = row.querySelector('[data-drag-handle]');
        handle.hidden = false;
        handle.addEventListener('pointerdown', event => {
            if (active || !event.isPrimary || event.button !== 0) return;
            event.preventDefault();
            handle.setPointerCapture(event.pointerId);
            active = true;

            const listeners = new AbortController();
            const options = { signal: listeners.signal };
            const start = event.clientY + window.scrollY;
            const top = rows[0].getBoundingClientRect().top + window.scrollY;
            const height = row.getBoundingClientRect().height;
            const bottoms = rows.map(item => item.getBoundingClientRect().bottom + window.scrollY);
            const minOffset = top - (bottoms[from] - height);
            const maxOffset = bottoms.at(-1) - bottoms[from];
            let y = event.clientY;
            let to = from;
            let frame;

            // Keep the original bounds while the rows shift around the dragged project.
            function positionRows() {
                const pointer = y + window.scrollY;
                const index = bottoms.findIndex(bottom => pointer < bottom);
                to = index === -1 ? rows.length - 1 : index;
                rows.forEach((item, i) => {
                    let offset = 0;
                    if (i === from) offset = Math.min(maxOffset, Math.max(minOffset, pointer - start));
                    if (from < i && i <= to) offset = -height;
                    if (to <= i && i < from) offset = height;
                    item.style.transform = offset ? 'translateY(' + offset + 'px)' : '';
                });
            }

            function scrollAtEdge() {
                const distance = y < 60 ? y - 60 : Math.max(0, y - window.innerHeight + 60);
                if (!distance) return;
                const before = window.scrollY;
                window.scrollBy(0, Math.max(-16, Math.min(16, distance / 3)));
                if (before === window.scrollY) return;
                positionRows();
                frame = requestAnimationFrame(scrollAtEdge);
            }

            function finish(save) {
                listeners.abort();
                cancelAnimationFrame(frame);
                if (handle.hasPointerCapture(event.pointerId)) handle.releasePointerCapture(event.pointerId);
                active = false;
                row.classList.remove('dragging');
                rows.forEach(item => item.style.transform = '');
                if (save && to !== from) {
                    const button = row.querySelector('[data-drop]');
                    button.value = rows[to].dataset.position;
                    button.form.requestSubmit(button);
                }
            }

            handle.addEventListener('pointermove', move => {
                if (move.pointerId !== event.pointerId) return;
                y = move.clientY;
                if (!row.classList.contains('dragging') && Math.abs(y - event.clientY) < 5) return;
                row.classList.add('dragging');
                positionRows();
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(scrollAtEdge);
            }, options);
            for (const type of ['pointerup', 'pointercancel', 'lostpointercapture']) {
                handle.addEventListener(type, end => {
                    if (end.pointerId === event.pointerId) finish(type === 'pointerup');
                }, options);
            }
            window.addEventListener('blur', () => finish(false), options);
            window.addEventListener('keydown', key => {
                if (key.key === 'Escape') finish(false);
            }, options);
        });
    });
}
