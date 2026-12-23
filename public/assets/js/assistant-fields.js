// AI assistant of the smaller admin forms: translates their Arabic fields, for staff to review and insert, and suggests corrections.
(() => {
    const { panel, texts, status, results, reviews, field, make, button, ask, line, safe } = window.assistantTools;
    const names = JSON.parse(panel.dataset.fields), languages = { en: 'English', fr: 'Français' };
    const form = field(names[0]).form;
    let running = 0;

    const editor = name => window.editors?.[name];
    const read = name => (editor(name)?.getData() ?? field(name).value).trim();
    function write(name, value) {
        if (editor(name)) return editor(name).setData(value);
        field(name).value = value;
        // Forms that follow what is typed need to hear about it.
        field(name).dispatchEvent(new Event('input', { bubbles: true }));
    }
    const label = name => document.querySelector(`label[for="${name}"]`)?.textContent.trim() ?? '';
    const filled = () => Object.fromEntries(names.map(name => [name, read(name)]).filter(([, text]) => text));

    async function run(work) {
        const fields = filled();
        status.replaceChildren();
        if (!Object.keys(fields).length) return void line('', '')('error', texts['need-fields']);
        const buttons = [...panel.querySelectorAll('[data-do]'), ...form.querySelectorAll('button:not([type=button])')];
        buttons.forEach(item => item.disabled = true);
        running++;
        try { await work(fields); } finally {
            running--;
            buttons.forEach(item => item.disabled = false);
        }
    }

    const translate = () => run(fields => Promise.all(Object.entries(languages).map(async ([locale, language]) => {
        const update = line(language, texts.working);
        try {
            review(fields, locale, language, await ask(panel.dataset.translate, { fields, locale }), update);
            update('done', texts.ready);
        } catch (error) {
            update('error', error.message);
        }
    })));

    function review(source, locale, language, answer, update) {
        const boxes = Object.entries(answer.fields).filter(([name]) => field(`${name}_${locale}`)).map(([name, text]) => {
            const long = Boolean(editor(`${name}_${locale}`));
            const box = long
                ? make('div', { className: 'review__text is-short', contentEditable: 'true', lang: locale, dir: 'ltr', role: 'textbox', ariaMultiLine: 'true', ariaLabel: `${label(name)}: ${language}` }, ...safe(text))
                : make('input', { type: 'text', className: 'form-control', value: text, lang: locale, dir: 'ltr', ariaLabel: `${label(name)}: ${language}` });
            const arabic = make('div', { className: long ? 'review__text is-short' : 'review__line', lang: 'ar', dir: 'rtl' }, ...(long ? safe(source[name]) : [source[name]]));
            const row = make('div', { className: 'review__columns' },
                make('div', {}, make('strong', { textContent: `${label(name)}: ${texts.original}` }), arabic),
                make('div', {}, make('strong', { textContent: texts.translation }), box));
            return { target: `${name}_${locale}`, row, value: () => long ? box.innerHTML : box.value };
        });
        const close = (...message) => { card.remove(); update(...message); };
        const card = make('section', { className: 'review', ariaLabel: `${texts.review}: ${language}` },
            make('h3', { textContent: `${texts.review}: ${language}` }),
            ...(answer.missing ? [make('p', { className: 'review__warning', textContent: texts.missing.replace(':count', answer.missing) })] : []),
            ...boxes.map(({ row }) => row),
            make('div', { className: 'assistant__actions' },
                button(texts.insert, () => {
                    const before = boxes.map(({ target }) => [target, read(target)]);
                    boxes.forEach(({ target, value }) => write(target, value()));
                    close('done', texts.done, button(texts.undo, () => { before.forEach(([target, text]) => write(target, text)); update('done', texts.undone); }, 'btn-link'));
                }, 'btn-primary'),
                button(texts.discard, () => close('done', texts.discarded), 'btn-outline-secondary')));

        reviews.querySelector(`[data-locale=${locale}]`)?.remove();
        card.dataset.locale = locale;
        reviews.append(card);
    }

    const suggest = () => run(async fields => {
        results.hidden = true;
        const update = line('', texts.reviewing);
        try {
            const { corrections } = await ask(panel.dataset.suggest, { fields });
            const rows = corrections.map(({ field: name, before, after, reason }) => make('div', { className: 'assistant__row' },
                make('span', { dir: 'auto' }, make('del', { textContent: before }), ' ', make('ins', { textContent: after }), make('small', { textContent: `${label(name)}: ${reason}`, dir: 'auto' })),
                button(texts.apply, ({ target }) => {
                    const text = read(name), found = text.includes(before);
                    if (found) write(name, text.replace(before, () => after));
                    target.textContent = found ? texts.applied : texts['not-found'];
                    target.disabled = true;
                })));
            results.replaceChildren(make('h3', { textContent: texts.corrections }), ...(rows.length ? rows : [make('p', { textContent: texts['no-corrections'] })]));
            results.hidden = false;
            status.replaceChildren();
        } catch (error) {
            update('error', error.message);
        }
    });

    panel.querySelector('[data-do=translate]')?.addEventListener('click', translate);
    panel.querySelector('[data-do=suggest]').addEventListener('click', suggest);
    // Saving now would lose a translation that is still waiting.
    addEventListener('submit', event => {
        if (event.target !== form || !reviews.children.length) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        line('', '')('error', texts.pending);
        panel.scrollIntoView({ block: 'start' });
    }, true);
    addEventListener('beforeunload', event => { if (running) event.preventDefault(); });
})();
