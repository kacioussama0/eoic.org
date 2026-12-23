// Shows results in the search box while a visitor types.
(() => {
    const box = document.getElementById('search'), texts = JSON.parse(box.dataset.text);
    const form = box.querySelector('form'), input = form.querySelector('input'), status = box.querySelector('.search-modal__status');
    const results = box.querySelector('.search-modal__results'), topics = box.querySelector('.search-modal__topics');
    const known = new Map();
    let timer, request;

    const make = (tag, properties, ...children) => { const element = Object.assign(document.createElement(tag), properties); element.append(...children); return element; };

    function marked(title, words) {
        const at = title.toLowerCase().indexOf(words.toLowerCase());
        return at < 0 ? [title] : [title.slice(0, at), make('mark', { textContent: title.slice(at, at + words.length) }), title.slice(at + words.length)];
    }

    function show({ posts, magazines }, words) {
        const row = (item, className = '') => make('a', { href: item.url },
            ...(item.image ? [make('img', { src: item.image, alt: '', className })] : []),
            make('span', {}, ...marked(item.title, words), make('small', {}, ...item.about.map(text => make('span', { textContent: text })))));
        const rows = [...posts.map(post => row(post)), ...magazines.map(magazine => row(magazine, 'is-book'))];
        status.classList.toggle('visually-hidden', rows.length > 0);
        status.textContent = rows.length ? texts.found.replace(':count', rows.length) : texts.none;
        if (posts.length) rows.push(make('a', { className: 'search-modal__all', textContent: texts.all, href: `${form.action}?${new URLSearchParams({ result: words })}` }));
        results.replaceChildren(...rows);
    }

    async function search(words) {
        request?.abort();
        topics.hidden = words.length > 1;
        if (words.length < 2) { results.replaceChildren(); status.textContent = ''; return; }
        if (known.has(words)) return show(known.get(words), words);

        const { signal } = request = new AbortController();
        if (!results.children.length) { status.classList.remove('visually-hidden'); status.textContent = texts.searching; }
        try {
            const response = await fetch(`${box.dataset.api}?${new URLSearchParams({ q: words })}`, { signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(response.status);
            known.set(words, await response.json());
            show(known.get(words), words);
        } catch (error) {
            if (signal.aborted) return;
            results.replaceChildren();
            status.classList.remove('visually-hidden');
            status.textContent = texts.error;
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => search(input.value.trim().replace(/\s+/g, ' ')), 250);
    });
    // Arrow keys move between the box and the results.
    box.addEventListener('keydown', event => {
        const step = { ArrowDown: 1, ArrowUp: -1 }[event.key], stops = [input, ...results.querySelectorAll('a')], at = stops.indexOf(document.activeElement);
        if (!step || at < 0 || !stops[at + step]) return;
        event.preventDefault();
        stops[at + step].focus();
    });
    box.addEventListener('shown.bs.modal', () => input.focus());
})();
