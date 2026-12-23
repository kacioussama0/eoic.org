// Photos of an article open full size, with previous and next.
(() => {
    const root = document.querySelector('[data-photos]'), texts = JSON.parse(root.dataset.text);
    const photos = [...root.querySelectorAll('.page-banner__photo img, .article-body img')].filter(photo => !photo.closest('a'));
    if (!photos.length) return;

    const make = (tag, properties, ...children) => { const element = Object.assign(document.createElement(tag), properties); element.append(...children); return element; };
    const button = (icon, label, action) => {
        const element = make('button', { type: 'button', ariaLabel: label });
        element.innerHTML = `<iconify-icon icon="ph:${icon}"></iconify-icon>`;
        element.addEventListener('click', action);
        return element;
    };
    let current = 0;
    const count = make('span', {}), image = make('img', { alt: '' }), caption = make('figcaption', {});
    const steps = make('footer', {}, button('caret-left', texts.previous, () => show(current - 1)), button('caret-right', texts.next, () => show(current + 1)));
    const viewer = make('dialog', { className: 'photo-viewer', ariaLabel: texts.photos },
        make('header', {}, count, button('x', texts.close, () => viewer.close())), make('figure', {}, image, caption), steps);
    steps.hidden = photos.length < 2;
    document.body.append(viewer);

    function show(index) {
        current = (index + photos.length) % photos.length;
        const photo = photos[current];
        // The largest copy offered, else the photo itself.
        image.src = photo.srcset ? photo.srcset.split(', ').at(-1).split(' ')[0] : photo.src;
        image.alt = photo.alt;
        caption.textContent = photo.closest('figure')?.querySelector('figcaption')?.textContent ?? '';
        caption.hidden = !caption.textContent;
        count.textContent = photos.length > 1 ? `${current + 1} / ${photos.length}` : '';
    }

    photos.forEach((photo, index) => {
        const opener = make('button', { type: 'button', className: 'photo-button', ariaLabel: `${texts.enlarge}: ${photo.alt}` });
        photo.replaceWith(opener);
        opener.append(photo);
        opener.addEventListener('click', () => { show(index); viewer.showModal(); });
    });

    viewer.addEventListener('click', event => event.target.matches('dialog, figure') && viewer.close());
    viewer.addEventListener('keydown', event => {
        const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
        if (step) show(current + (document.dir === 'rtl' ? -step : step));
    });
})();
