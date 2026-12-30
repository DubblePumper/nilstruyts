const banner = document.querySelector('#cookie-choice');
const preferences = document.querySelector('[aria-controls="cookie-choice"]');
const lifetime = 180 * 24 * 60 * 60;
const cookieFlags = location.protocol === 'https:' ? 'SameSite=Lax; Secure' : 'SameSite=Lax';
const optOut = 'ga-disable-' + banner?.dataset.measurement;
let loaded = false;

function choice() {
    return document.cookie.match(/(?:^|;\s*)nt_analytics=(granted|denied)(?:;|$)/)?.[1];
}

function startAnalytics() {
    window[optOut] = false;
    if (loaded) {
        window.gtag('consent', 'update', {analytics_storage: 'granted'});
        return;
    }

    window.dataLayer = window.dataLayer || [];
    window.gtag = function () { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {
        analytics_storage: 'granted',
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
    });
    window.gtag('set', {cookie_domain: 'none', cookie_expires: lifetime, cookie_update: false, cookie_flags: cookieFlags});
    window.gtag('js', new Date());

    const script = document.createElement('script');
    script.async = true;
    script.src = 'https://www.googletagmanager.com/gtm.js?id=' + banner.dataset.container;
    document.head.append(script);
    loaded = true;
}

function stopAnalytics() {
    window[optOut] = true;
    if (loaded) window.gtag('consent', 'update', {analytics_storage: 'denied'});
    for (const cookie of document.cookie.split('; ')) {
        const name = cookie.split('=')[0];
        if (name !== '_ga' && !name.startsWith('_ga_')) continue;
        document.cookie = name + '=; Path=/; Max-Age=0';
    }
}

function syncChoice() {
    const current = choice();
    banner.hidden = Boolean(current);
    if (current === 'granted') {
        if (!loaded || window[optOut]) startAnalytics();
    } else if (loaded && !window[optOut]) {
        stopAnalytics();
    }
}

if (banner && preferences) {
    let reopened = false;
    preferences.hidden = false;
    preferences.addEventListener('click', () => {
        reopened = true;
        const current = choice();
        banner.querySelector('strong').textContent = current ? 'Statistieken staan ' + (current === 'granted' ? 'aan.' : 'uit.') : '';
        banner.hidden = false;
        banner.querySelector('button').focus();
    });
    banner.addEventListener('keydown', event => {
        if (event.key === 'Escape' && reopened) {
            banner.hidden = true;
            preferences.focus();
        }
    });
    for (const button of banner.querySelectorAll('button')) {
        button.addEventListener('click', () => {
            document.cookie = `nt_analytics=${button.value}; Path=/; Max-Age=${lifetime}; ${cookieFlags}`;
            if (button.value === 'granted') startAnalytics();
            else stopAnalytics();
            banner.hidden = true;
            if (reopened) preferences.focus();
        });
    }
    syncChoice();
    window.addEventListener('pageshow', event => {
        if (event.persisted) syncChoice();
    });
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) syncChoice();
    });
}
