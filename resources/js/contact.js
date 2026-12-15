function enhance(input, trigger) {
    input.labels[0].htmlFor = trigger.id;
    for (const attribute of ['aria-invalid', 'aria-describedby']) {
        if (input.hasAttribute(attribute)) trigger.setAttribute(attribute, input.getAttribute(attribute));
    }
    input.hidden = true;
    trigger.hidden = false;
}

function setupService(select) {
    const trigger = document.querySelector('#service-trigger');
    const label = trigger.querySelector('span');
    const menu = document.querySelector('#service-options');
    const icons = document.querySelector('#service-icons').content.children;
    const items = Array.from(select.options, (option, index) => {
        const item = document.createElement('li');
        item.id = 'contact-option-' + index;
        item.setAttribute('role', 'option');
        item.append(icons[index].cloneNode(true), option.label);
        item.addEventListener('click', () => choose(index));
        menu.append(item);
        return item;
    });
    let active = select.selectedIndex;
    let search = '';
    let timer;

    function sync() {
        label.replaceChildren(icons[select.selectedIndex].cloneNode(true), select.selectedOptions[0].label);
        trigger.classList.toggle('contact-empty', !select.value);
        items.forEach((item, index) => item.setAttribute('aria-selected', String(index === select.selectedIndex)));
    }

    function highlight(index) {
        if (menu.hidden) {
            const rect = trigger.getBoundingClientRect();
            const headerBottom = document.querySelector('.site-header')?.getBoundingClientRect().bottom ?? 0;
            menu.classList.toggle('contact-above', rect.top - headerBottom > innerHeight - rect.bottom);
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
        }
        active = Math.max(0, Math.min(index, items.length - 1));
        items.forEach((item, i) => item.classList.toggle('contact-active', i === active));
        trigger.setAttribute('aria-activedescendant', items[active].id);
        items[active].scrollIntoView({block: 'nearest', behavior: 'instant'});
    }

    function close() {
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
        search = '';
    }

    function choose(index) {
        select.selectedIndex = index;
        sync();
        close();
        trigger.focus({preventScroll: true});
    }

    // Keep focus on the combobox until click. Otherwise main receives focus
    // on mousedown and the outside-focus handler hides the option too early.
    menu.addEventListener('mousedown', event => {
        if (event.button === 0 && event.target.closest('[role="option"]')) event.preventDefault();
    });
    trigger.addEventListener('click', () => {
        trigger.focus({preventScroll: true});
        if (menu.hidden) highlight(select.selectedIndex);
        else close();
    });
    trigger.addEventListener('keydown', event => {
        if (event.ctrlKey || event.metaKey) return;
        const index = menu.hidden ? select.selectedIndex : active;
        switch (event.key) {
            case 'ArrowDown': highlight(index + 1); break;
            case 'ArrowUp': highlight(index - 1); break;
            case 'Home': highlight(0); break;
            case 'End': highlight(items.length - 1); break;
            case 'Escape':
                if (menu.hidden) return;
                close();
                break;
            case 'Enter':
            case ' ':
                if (menu.hidden) return;
                choose(active);
                break;
            case 'Tab':
                if (!menu.hidden) choose(active);
                return;
            default: {
                if (event.key.length !== 1 || event.altKey) return;
                clearTimeout(timer);
                search += event.key.toLocaleLowerCase('nl');
                timer = setTimeout(() => { search = ''; }, 600);
                const match = items.findIndex(item => item.textContent.trim().toLocaleLowerCase('nl').startsWith(search));
                if (match >= 0) highlight(match);
            }
        }
        event.preventDefault();
    });
    for (const event of ['pointerdown', 'focusin']) {
        document.addEventListener(event, e => {
            if (!menu.hidden && !trigger.contains(e.target) && !menu.contains(e.target)) close();
        });
    }
    window.addEventListener('pageshow', sync);
    sync();
    enhance(select, trigger);
}

function setupCalendar(input, calendar) {
    const trigger = document.querySelector('#date-trigger');
    const label = document.querySelector('#date-value');
    const heading = calendar.querySelector('#calendar-month');
    const grid = calendar.querySelector('tbody');
    const previous = calendar.querySelector('[data-month="-1"]');
    const next = calendar.querySelector('[data-month="1"]');
    const dateFormat = options => new Intl.DateTimeFormat('nl-BE', {timeZone: 'UTC', ...options});
    const dayLabel = dateFormat({dateStyle: 'full'});
    const monthLabel = dateFormat({month: 'long', year: 'numeric'});
    const valueLabel = dateFormat({dateStyle: 'long'});
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    // Compare date-only values in UTC so a visitor's time zone never shifts the Brussels date.
    const today = new Date(input.min);
    const last = new Date('9999-12-31');
    let cursor = today;

    function sync() {
        label.textContent = input.value ? valueLabel.format(new Date(input.value)) : 'Kies een datum';
        trigger.classList.toggle('contact-empty', !input.value);
    }

    function choose(value) {
        input.value = value;
        sync();
        calendar.close();
    }

    function render(date, focusDay = true) {
        const direction = date < cursor ? -1 : 1;
        cursor = date < today ? today : date > last ? last : date;
        const title = monthLabel.format(cursor);
        if (calendar.open && heading.textContent === title) {
            const day = grid.querySelector(`[data-date="${cursor.toISOString().slice(0, 10)}"]`);
            grid.querySelector('[tabindex="0"]').tabIndex = -1;
            day.tabIndex = 0;
            day.focus();
            return;
        }
        const year = cursor.getUTCFullYear();
        const month = cursor.getUTCMonth();
        const first = new Date(Date.UTC(year, month, 1));
        const count = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
        const offset = (first.getUTCDay() + 6) % 7;
        const weeks = Math.ceil((offset + count) / 7);
        const focusWasPrevious = document.activeElement === previous;
        const focusWasNext = document.activeElement === next;

        heading.textContent = title;
        previous.disabled = first <= today;
        next.disabled = year === 9999 && month === 11;
        grid.replaceChildren();
        for (let week = 0; week < weeks; week++) {
            const row = grid.insertRow();
            for (let column = 0; column < 7; column++) {
                const cell = row.insertCell();
                const day = week * 7 + column - offset + 1;
                if (day < 1 || day > count) continue;

                const date = new Date(Date.UTC(year, month, day));
                const value = date.toISOString().slice(0, 10);
                const button = document.createElement('button');
                button.type = 'button';
                button.dataset.date = value;
                button.textContent = day;
                button.tabIndex = day === cursor.getUTCDate() ? 0 : -1;
                button.disabled = date < today;
                button.setAttribute('aria-label', dayLabel.format(date));
                if (input.min === value) button.setAttribute('aria-current', 'date');
                cell.setAttribute('aria-selected', String(input.value === value));
                cell.append(button);
            }
        }
        if (focusDay || (focusWasPrevious && previous.disabled) || (focusWasNext && next.disabled)) {
            grid.querySelector('[tabindex="0"]').focus();
        }
        if (calendar.open && !reducedMotion.matches) {
            grid.animate?.([
                {opacity: .6, transform: `translateX(${direction * 8}px)`},
                {opacity: 1, transform: 'none'},
            ], {duration: 155, easing: 'ease-out'});
        }
    }

    function changeMonth(amount, focusDay) {
        const year = cursor.getUTCFullYear();
        const month = cursor.getUTCMonth() + amount;
        const days = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
        render(new Date(Date.UTC(year, month, Math.min(cursor.getUTCDate(), days))), focusDay);
    }

    trigger.addEventListener('click', () => {
        render(input.value ? new Date(input.value) : today, false);
        calendar.showModal();
        grid.querySelector('[tabindex="0"]').focus();
    });
    calendar.addEventListener('close', () => {
        if (document.activeElement === document.body) trigger.focus({preventScroll: true});
    });
    calendar.addEventListener('click', event => {
        if (event.target !== calendar) return;
        const rect = calendar.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
            calendar.close();
        }
    });
    calendar.querySelector('[data-close-date]').addEventListener('click', () => calendar.close());
    calendar.querySelector('[data-clear-date]').addEventListener('click', () => choose(''));
    calendar.querySelector('[data-today]').addEventListener('click', () => choose(input.min));
    previous.addEventListener('click', () => changeMonth(-1, false));
    next.addEventListener('click', () => changeMonth(1, false));
    grid.addEventListener('click', event => {
        if (event.target.dataset.date) choose(event.target.dataset.date);
    });
    grid.addEventListener('keydown', event => {
        const weekday = (cursor.getUTCDay() + 6) % 7;
        const steps = {ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7, Home: -weekday, End: 6 - weekday};
        if (event.key === 'PageUp' || event.key === 'PageDown') {
            changeMonth((event.key === 'PageUp' ? -1 : 1) * (event.shiftKey ? 12 : 1), true);
        } else if (Object.hasOwn(steps, event.key)) {
            const date = new Date(cursor);
            date.setUTCDate(date.getUTCDate() + steps[event.key]);
            render(date);
        } else {
            return;
        }
        event.preventDefault();
    });
    window.addEventListener('pageshow', sync);
    sync();
    calendar.hidden = false;
    enhance(input, trigger);
}

function setupCounter(message) {
    const counter = document.querySelector('#message-count');
    const count = counter.querySelector('[data-count]');
    const progress = counter.querySelector('progress');
    const description = counter.querySelector('[data-count-description]');
    const status = document.querySelector('[data-count-status]');
    const limit = message.maxLength;
    progress.max = limit;
    let previousRemaining = limit;

    function update() {
        const used = message.value.length;
        const remaining = limit - used;
        count.textContent = `${used} / ${limit}`;
        progress.value = used;
        description.textContent = `${used} van ${limit} tekens gebruikt.`;
        counter.classList.toggle('contact-limit', remaining <= 100);
        if ([100, 25, 0].some(threshold => previousRemaining > threshold && remaining <= threshold)) {
            status.textContent = remaining > 0
                ? `Nog ${remaining} ${remaining === 1 ? 'teken' : 'tekens'} beschikbaar.`
                : 'Het maximum is bereikt.';
        } else if (remaining > previousRemaining) {
            status.textContent = '';
        }
        previousRemaining = remaining;
    }

    message.setAttribute('aria-describedby', [message.getAttribute('aria-describedby'), counter.id].filter(Boolean).join(' '));
    message.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
    counter.hidden = false;
}

const service = document.querySelector('#service_id');
if (service) setupService(service);
const calendar = document.querySelector('#contact-calendar');
if (calendar?.showModal) setupCalendar(document.querySelector('#preferred_date'), calendar);
const message = document.querySelector('.contact-form #message');
if (message) setupCounter(message);
