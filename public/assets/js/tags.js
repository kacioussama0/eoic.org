// Tag field of the article form. window.tagField lets the AI assistant add and translate tags.
(() => {
    const root = document.getElementById('tag-field'), chips = root.querySelector('[data-chips]'), input = root.querySelector('input');
    const known = JSON.parse(root.dataset.tags), list = root.querySelector('datalist');
    let chosen = [];

    // Spelling variants of the same Arabic word count as one tag.
    const key = text => text.replace(/[\u064B-\u0652\u0640#]/g, '').replace(/[أإآ]/g, 'ا').replace(/\s+/g, ' ').trim().toLowerCase();
    const clean = text => text.replace(/^[#\s]+|\s+$/g, '').replace(/\s+/g, ' ').slice(0, 50);
    const make = (tag, properties, ...children) => { const element = Object.assign(document.createElement(tag), properties); element.append(...children); return element; };

    function draw() {
        let index = 0;
        chips.replaceChildren(...chosen.map(tag => {
            const hidden = tag.id
                ? [make('input', { type: 'hidden', name: 'tags[]', value: tag.id })]
                : ['name', 'name_en', 'name_fr'].map(field => make('input', { type: 'hidden', name: `new_tags[${index}][${field}]`, value: tag[field] ?? '' }));
            if (!tag.id) index++;
            const remove = make('button', { type: 'button', ariaLabel: `${root.dataset.remove}: ${tag.name}`, textContent: '×' });
            remove.addEventListener('click', () => { chosen = chosen.filter(item => item !== tag); draw(); input.focus(); });
            const translated = [tag.name_en, tag.name_fr].filter(Boolean).join(' / ');
            return make('li', { title: translated }, make('span', { textContent: tag.name, dir: 'auto' }), ...hidden, remove);
        }));
        list.replaceChildren(...known.filter(tag => !chosen.includes(tag)).map(tag => make('option', { value: tag.name })));
    }

    function add(tag) {
        const name = clean(tag.name ?? '');
        if (name.length < 2) return;
        const match = known.find(item => tag.id ? item.id === tag.id : [item.name, item.name_en, item.name_fr].some(text => text && key(text) === key(name)));
        if (!chosen.some(item => item === match || key(item.name) === key(name))) chosen.push(match ?? { ...tag, id: null, name });
        draw();
    }

    const take = () => { input.value.split(/[,،\n]/).forEach(name => add({ name })); input.value = ''; };
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) { event.preventDefault(); take(); }
        else if (event.key === 'Backspace' && !input.value && chosen.length) { chosen.pop(); draw(); }
    });
    input.addEventListener('input', event => {
        // A comma, or a choice from the list, adds the tag at once.
        if (/[,،]/.test(input.value) || (event.inputType === 'insertReplacementText' || !event.inputType) && known.some(tag => tag.name === input.value)) take();
    });
    input.addEventListener('change', take);
    root.querySelector('.tag-field__box').addEventListener('click', event => event.target.closest('button') || input.focus());

    known.filter(tag => JSON.parse(root.dataset.selected).includes(tag.id)).forEach(tag => chosen.push(tag));
    JSON.parse(root.dataset.new).forEach(add);
    draw();

    window.tagField = {
        add,
        known: id => known.find(tag => tag.id === id),
        has: name => chosen.some(tag => key(tag.name) === key(name)),
        untranslated: locale => chosen.filter(tag => !tag.id && !tag[`name_${locale}`]).map(tag => tag.name),
        translate: (locale, names) => { chosen.forEach(tag => { if (!tag.id && names[tag.name]) tag[`name_${locale}`] = names[tag.name]; }); draw(); },
    };
})();
