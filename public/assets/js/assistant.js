// AI assistant of the article form: translates into English and French, for staff to review and insert, and offers suggestions.
(() => {
    const { panel, texts, status, results, reviews, field, make, button, ask, line, safe } = window.assistantTools;
    const form = field('title').form;
    const languages = { en: 'English', fr: 'Français' };
    let running = 0;

    const article = () => ({ title: field('title').value.trim(), content: window.editors.content?.getData() ?? '' });

    // While something runs, neither a second request nor saving half a translation is possible.
    async function run(work) {
        const { title, content } = article();
        const plain = new DOMParser().parseFromString(content, 'text/html').body.textContent.trim();
        if (title.length < 5 || plain.length < 20) {
            status.replaceChildren(make('p', { className: 'is-error', textContent: texts['need-text'] }));
            return;
        }
        const buttons = [...panel.querySelectorAll('[data-do]'), ...form.querySelectorAll('[type=submit]')];
        buttons.forEach(item => item.disabled = true);
        running++;
        try { await work({ title, content }); } finally {
            running--;
            buttons.forEach(item => item.disabled = false);
        }
    }

    function translate() {
        return run(async source => {
            status.replaceChildren();
            await Promise.all(Object.entries(languages).map(async ([locale, name]) => {
                const update = line(name, texts.working);
                try {
                    review(source, locale, name, await ask(panel.dataset.translate, { ...source, locale, tags: window.tagField.untranslated(locale) }), update);
                    update('done', texts.ready);
                } catch (error) {
                    update('error', error.message);
                }
            }));
        });
    }

    // The translation waits here, beside the Arabic, until staff have checked it and insert it.
    function review(source, locale, name, answer, update) {
        const titleField = field(`title_${locale}`), slugField = field(`slug_${locale}`), editor = window.editors[`content_${locale}`];
        // An article that already has a link text keeps it, because links to it have been shared.
        const keepSlug = Boolean(slugField.defaultValue);
        const input = (label, value, properties = {}) => {
            const box = make('input', { type: 'text', className: 'form-control', value, maxLength: 255, lang: locale, dir: 'ltr', ...properties });
            return [make('label', {}, make('span', { textContent: label }), box), box];
        };
        const [titleLabel, title] = input(texts['review-title'], answer.title);
        const [slugLabel, slug] = input(texts.slug, answer.slug, { hidden: keepSlug });
        const text = make('div', { className: 'review__text', contentEditable: 'true', lang: locale, dir: 'ltr', role: 'textbox', ariaMultiLine: 'true', ariaLabel: name }, ...safe(answer.content));
        const original = make('div', { className: 'review__text', lang: 'ar', dir: 'rtl', tabIndex: 0 }, make('h4', { textContent: source.title }), ...safe(source.content));

        const card = make('section', { className: 'review', ariaLabel: `${texts.review}: ${name}` },
            make('h3', { textContent: `${texts.review}: ${name}` }),
            ...(answer.missing ? [make('p', { className: 'review__warning', textContent: texts.missing.replace(':count', answer.missing) })] : []),
            titleLabel, ...(keepSlug ? [] : [slugLabel]),
            make('div', { className: 'review__columns' },
                make('div', {}, make('strong', { textContent: texts.original }), original),
                make('div', {}, make('strong', { textContent: texts.translation }), text)),
            make('div', { className: 'assistant__actions' },
                button(texts.insert, () => {
                    const before = [titleField.value, slugField.value, editor.getData()];
                    titleField.value = title.value;
                    if (!keepSlug) slugField.value = slug.value;
                    editor.setData(text.innerHTML);
                    window.tagField.translate(locale, answer.tags);
                    close('done', texts.done, button(texts.undo, () => {
                        [titleField.value, slugField.value] = before;
                        editor.setData(before[2]);
                        update('done', texts.undone);
                    }, 'btn-link'));
                }, 'btn-primary'),
                button(texts.discard, () => close('done', texts.discarded), 'btn-outline-secondary')));

        const close = (...message) => { card.remove(); update(...message); };
        reviews.querySelector(`[data-locale=${locale}]`)?.remove();
        card.dataset.locale = locale;
        reviews.append(card);
    }

    function suggest() {
        return run(async source => {
            status.replaceChildren();
            results.hidden = true;
            const update = line('', texts.reviewing);
            try {
                show(await ask(panel.dataset.suggest, source));
                status.replaceChildren();
            } catch (error) {
                update('error', error.message);
            }
        });
    }

    function show({ titles, category, tags, new_tags, corrections }) {
        const done = item => { item.textContent = texts.applied; item.disabled = true; };
        const group = (heading, ...rows) => make('div', {}, make('h3', { textContent: heading }), ...rows);
        const row = (content, action) => make('div', { className: 'assistant__row' }, content, action);
        const groups = [];

        if (titles.length) groups.push(group(texts.titles, ...titles.map(title =>
            row(make('span', { textContent: title, dir: 'rtl', lang: 'ar' }), button(texts.use, () => field('title').value = title)))));

        const option = category && form.querySelector(`#category option[value="${category}"]`);
        if (option) groups.push(group(texts.category, row(make('span', { textContent: option.textContent }),
            button(texts.use, event => { field('category').value = category; done(event.target); }))));

        const offered = [...tags.map(window.tagField.known), ...new_tags].filter(tag => tag && !window.tagField.has(tag.name));
        if (offered.length) groups.push(group(texts.tags, make('div', { className: 'assistant__tags' }, ...offered.map(tag =>
            button(`+ ${tag.name}`, event => { window.tagField.add(tag); done(event.target); })))));

        groups.push(group(texts.corrections, ...(corrections.length ? corrections.map(({ before, after, reason }) =>
            row(make('span', { dir: 'auto' }, make('del', { textContent: before }), ' ', make('ins', { textContent: after }), make('small', { textContent: reason, dir: 'auto' })),
                button(texts.apply, event => {
                    const editor = window.editors.content, content = editor.getData(), title = field('title');
                    if (content.includes(before)) editor.setData(content.replace(before, () => after));
                    else if (title.value.includes(before)) title.value = title.value.replace(before, () => after);
                    else { event.target.textContent = texts['not-found']; event.target.disabled = true; return; }
                    done(event.target);
                }))) : [make('p', { textContent: texts['no-corrections'] })])));

        results.replaceChildren(...groups);
        results.hidden = false;
    }

    panel.querySelector('[data-do=translate]').addEventListener('click', translate);
    panel.querySelector('[data-do=suggest]').addEventListener('click', suggest);
    // Saving now would lose a translation that is still waiting.
    form.addEventListener('submit', event => {
        if (!reviews.children.length) return;
        event.preventDefault();
        line('', '')('error', texts.pending);
        panel.scrollIntoView({ block: 'start' });
    });
    addEventListener('beforeunload', event => { if (running) event.preventDefault(); });
})();
