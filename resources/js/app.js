// "Get the app" leads to the store badges at the foot of the page. On a phone it goes straight to that phone's own
// store instead: the App Store on an iPhone or an iPad (which may call itself a Mac, but has a touch screen), Google
// Play on Android.
const agent = navigator.userAgent;
const store = /iPhone|iPad|iPod/.test(agent) || (/Macintosh/.test(agent) && navigator.maxTouchPoints > 1) ? 'ios'
    : /Android/.test(agent) ? 'android' : null;
if (store) {
    document.querySelectorAll('[data-get-app]').forEach((link) => {
        link.href = link.dataset[store];
    });
}

// A visitor whose browser prefers another of the site's languages is offered this page in it, once: closing the
// offer keeps it closed for the rest of the visit. The page never moves anyone by itself.
const page = document.documentElement.lang;
const preferred = navigator.languages
    .map((language) => language.slice(0, 2).toLowerCase())
    .find((language) => language === page || document.querySelector(`[data-lang-suggest="${language}"]`));
const suggestion = preferred && preferred !== page && document.querySelector(`[data-lang-suggest="${preferred}"]`);
if (suggestion && !remembered('lang-suggest-closed')) {
    suggestion.hidden = false;
    suggestion.querySelector('[data-lang-suggest-close]').addEventListener('click', () => {
        suggestion.hidden = true;
        remember('lang-suggest-closed');
    });
}

function remembered(key) {
    try {
        return sessionStorage.getItem(key) !== null;
    } catch {
        return false;
    }
}

function remember(key) {
    try {
        sessionStorage.setItem(key, '1');
    } catch {
        // Private browsing without storage: the offer comes back on the next page, which is fine.
    }
}

// The language menu is a <details>: it closes on a click outside it, or on Escape.
document.querySelectorAll('[data-lang-menu]').forEach((menu) => {
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !menu.open) return;
        menu.open = false;
        menu.querySelector('summary').focus();
    });
});

// The search box of the hubs: it looks through the index the page carries (every page a reader can open, by every name
// it goes by), accents and capitals aside, and lists up to eight pages as links under it. Nothing leaves the browser.
// From the box, ↓ goes to the results, and ↑ ↓ move through them; Escape comes back to the box, then empties it.
document.querySelectorAll('[data-topic-search]').forEach((input) => {
    const box = input.closest('[data-topic-search-box]');
    const results = box.querySelector('[data-topic-results]');
    const status = box.querySelector('[data-topic-status]');
    const kinds = JSON.parse(results.dataset.kinds);
    const topics = JSON.parse(box.querySelector('[data-topic-index]').textContent)
        .map((topic) => ({ ...topic, name: normalise(topic.short), heading: normalise(topic.title) }));

    const show = () => {
        const query = normalise(input.value).trim();
        results.replaceChildren();
        results.hidden = query === '';
        if (query === '') {
            status.textContent = '';
            return;
        }

        // Every word of the query, anywhere in a page's names; those whose name starts with it come first.
        const words = query.split(/\s+/);
        const rank = (topic) => (topic.name.startsWith(query) ? 0 : topic.name.includes(query) || topic.heading.includes(query) ? 1 : 2);
        const found = topics
            .filter((topic) => words.every((word) => topic.terms.includes(word)))
            .sort((a, b) => rank(a) - rank(b))
            .slice(0, 8);

        for (const topic of found) {
            const link = document.createElement('a');
            link.href = topic.url;
            link.className = 'flex items-baseline justify-between gap-4 rounded-xl px-4 py-2.5 hover:bg-mist';
            const name = document.createElement('span');
            name.className = 'font-semibold';
            name.textContent = topic.short;
            const kind = document.createElement('span');
            kind.className = 'shrink-0 text-[14px] text-ink-2';
            kind.textContent = kinds[topic.kind];
            link.append(name, kind);
            const item = document.createElement('li');
            item.append(link);
            results.append(item);
        }
        if (found.length === 0) {
            const item = document.createElement('li');
            item.className = 'px-4 py-2.5 text-ink-2';
            item.textContent = status.dataset.none;
            results.append(item);
        }
        status.textContent = found.length === 0 ? status.dataset.none
            : found.length === 1 ? status.dataset.one : status.dataset.many.replace(':count', found.length);
    };

    input.hidden = false;
    input.addEventListener('input', show);
    // A page come back to keeps what was typed in it.
    if (input.value) show();

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            results.querySelector('a')?.focus();
        } else if (event.key === 'Enter') {
            results.querySelector('a')?.click();
        } else if (event.key === 'Escape' && input.value) {
            event.preventDefault();
            input.value = '';
            show();
        }
    });

    results.addEventListener('keydown', (event) => {
        const links = [...results.querySelectorAll('a')];
        const at = links.indexOf(document.activeElement);
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const next = at + (event.key === 'ArrowDown' ? 1 : -1);
            (next < 0 ? input : links[Math.min(next, links.length - 1)]).focus();
        } else if (event.key === 'Escape') {
            input.focus();
        }
    });
});

// Lower case and without accents, as the index's terms are: "Phénoxyéthanol" finds phenoxyethanol, and œ is oe.
function normalise(text) {
    return text.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '')
        .replace(/œ/g, 'oe').replace(/æ/g, 'ae').replace(/[‘’]/g, "'");
}
