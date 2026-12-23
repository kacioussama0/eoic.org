// Magazine reader: PDF.js draws the pages, StPageFlip turns them.
import * as pdfjs from '../pdfjs/pdf.min.js';

const reader = document.getElementById('reader');
const find = name => reader.querySelector(`[data-${name}]`);
const area = find('area'), stage = area.querySelector('.reader__stage'), position = find('position'), previous = find('prev'), next = find('next'), fullscreen = find('fullscreen'), slider = find('slider'), zoom = find('zoom'), share = reader.querySelector('.reader__share');
const rtl = document.documentElement.dir === 'rtl';
const assets = new URL(reader.dataset.assets, location.href).href;
const KEEP = 4; // Pages drawn on each side of the open one.
let opened = null; // { stop, task, flip } of the magazine being read

pdfjs.GlobalWorkerOptions.workerSrc = `${assets}pdf.worker.min.js`;
if (!area.requestFullscreen) fullscreen.hidden = true;

function open(link) {
    end();
    const cover = link.querySelector('img') ?? document.querySelector('.page-banner__photo img');
    find('heading').textContent = link.dataset.title;
    share.dataset.copyLink = link.dataset.share;
    find('cover').hidden = !cover;
    // The largest size of the cover stands where the book will open.
    if (cover) find('cover').src = cover.srcset.split(', ').at(-1).split(' ')[0] || cover.src;
    find('progress').textContent = '';
    find('bar').style.removeProperty('--done');
    enlarge(false);
    find('loading').hidden = false;
    find('error').hidden = find('controls').hidden = true;
    if (!reader.open) reader.showModal();

    const current = opened = { stop: new AbortController() };
    start(link.dataset.magazine, current).catch(error => {
        if (opened !== current) return; // Closed while loading.
        console.error(error);
        find('loading').hidden = true;
        find('error').hidden = false;
    });
}

function enlarge(on) {
    stage.classList.toggle('is-large', on);
    zoom.setAttribute('aria-label', on ? reader.dataset.zoomOut : reader.dataset.zoomIn);
    zoom.firstElementChild.setAttribute('icon', on ? 'ph:magnifying-glass-minus' : 'ph:magnifying-glass-plus');
}

/** Stops the magazine and gives its memory back. */
function end() {
    if (!opened) return;
    const { stop, task, flip } = opened;
    opened = null;
    stop.abort();
    flip?.destroy();
    task?.destroy();
    find('book').replaceWith(Object.assign(document.createElement('div'), { className: 'reader__book' }));
    stage.lastElementChild.dataset.book = '';
}

// The address follows the open magazine, so it can be shared and the back button closes it.
document.addEventListener('click', event => {
    const link = event.target.closest('a[data-magazine]');
    if (!link || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (!('open' in link.dataset) && link.href !== location.href) history.pushState({ magazine: true }, '', link.href);
    open(link);
});
find('close').addEventListener('click', () => reader.close());
reader.addEventListener('click', event => event.target === reader && reader.close());
reader.addEventListener('close', () => {
    end();
    if (history.state?.magazine) history.back();
});
addEventListener('popstate', () => {
    if (reader.open && !history.state?.magazine) reader.close();
    else if (!reader.open && history.state?.magazine) location.reload();
});

async function start(address, current) {
    const book = find('book'), { signal } = current.stop;
    const task = current.task = pdfjs.getDocument({
        url: address,
        cMapUrl: `${assets}cmaps/`,
        standardFontDataUrl: `${assets}standard_fonts/`,
        wasmUrl: `${assets}wasm/`,
    });
    task.onProgress = ({ loaded, total }) => {
        if (!total || signal.aborted) return;
        const done = `${Math.min(100, Math.round(loaded / total * 100))}%`;
        find('progress').textContent = done;
        find('bar').style.setProperty('--done', done);
    };

    const pdf = await task.promise;
    const shapes = await Promise.all(Array.from({ length: pdf.numPages }, async (_, i) => {
        const { width, height } = (await pdf.getPage(i + 1)).getViewport({ scale: 1 });
        return width / height;
    }));
    if (signal.aborted) return;
    const ratio = Math.min(...shapes);

    // Some issues store two facing pages as one wide page: show each half as a page of its own.
    const pages = shapes.flatMap((shape, i) => shape > ratio * 1.7
        ? (rtl ? ['right', 'left'] : ['left', 'right']).map(half => ({ page: i + 1, half }))
        : [{ page: i + 1 }]);
    const count = pages.length;

    // The covers stand alone, so the sheet count must be even: a blank goes before the back cover.
    const numbers = Array.from({ length: count }, (_, i) => i + 1);
    if (count > 1 && count % 2) numbers.splice(count - 1, 0, null);
    if (rtl) numbers.reverse(); // Arabic magazines open from the right.

    const sheets = numbers.map(number => {
        const element = document.createElement('div');
        element.className = 'reader__page';
        return { number, element, ...pages[number - 1] };
    });
    const host = document.createElement('div');
    host.append(...sheets.map(sheet => sheet.element));
    const fit = () => {
        const height = stage.clientHeight;
        book.style.maxWidth = `${Math.max(280, Math.round(Math.max(320, height) * ratio * (innerWidth < 760 ? 1 : 2) * (stage.classList.contains('is-large') ? 2 : 1)))}px`;
    };
    // The buttons take their room before the pages are measured.
    find('loading').hidden = true;
    find('controls').hidden = false;
    fit();
    book.append(host);

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const flip = current.flip = new St.PageFlip(host, {
        width: 500, height: Math.round(500 / ratio), size: 'stretch',
        minWidth: 240, maxWidth: 2400, minHeight: Math.round(240 / ratio), maxHeight: Math.round(2400 / ratio),
        showCover: true, usePortrait: true, mobileScrollSupport: true,
        flippingTime: reduced ? 1 : 900, maxShadowOpacity: .45,
        startPage: rtl ? sheets.length - 1 : 0,
    });
    flip.loadFromHTML(sheets.map(sheet => sheet.element));

    const forward = () => rtl ? flip.flipPrev() : flip.flipNext();
    const back = () => rtl ? flip.flipNext() : flip.flipPrev();

    const draw = async sheet => {
        if (!sheet.number || sheet.canvas) return;
        const canvas = sheet.canvas = document.createElement('canvas');
        try {
            const page = await pdf.getPage(sheet.page);
            const natural = page.getViewport({ scale: 1 });
            const width = Math.min(1600, Math.max(700, book.clientWidth / (flip.getOrientation() === 'portrait' ? 1 : 2) * Math.min(devicePixelRatio || 1, 2)));
            const whole = page.getViewport({ scale: width / natural.width * (sheet.half ? 2 : 1) });
            const viewport = sheet.half === 'right' ? whole.clone({ offsetX: -whole.width / 2 }) : whole;
            canvas.width = sheet.half ? viewport.width / 2 : viewport.width;
            canvas.height = viewport.height;
            await page.render({ canvas, viewport }).promise;
            if (sheet.canvas === canvas) sheet.element.replaceChildren(canvas);
        } catch (error) {
            console.error(error);
            if (sheet.canvas === canvas) sheet.canvas = null;
        }
    };

    const update = () => {
        const index = flip.getCurrentPageIndex();
        const alone = flip.getOrientation() === 'portrait' || index === 0 || index === sheets.length - 1;
        const open = (alone ? [index] : [index, index + 1]).map(i => sheets[i]?.number).filter(Boolean).sort((a, b) => a - b);

        // A cover has no page beside it: move it to the middle.
        host.style.translate = flip.getOrientation() === 'portrait' ? '' : index === 0 ? '-25%' : index === sheets.length - 1 ? '25%' : '';
        position.textContent = `${reader.dataset.page} ${open.join('–')} / ${count}`;
        slider.max = count;
        slider.value = open[0] ?? 1;
        slider.setAttribute('aria-valuetext', position.textContent);
        slider.style.setProperty('--done', `${count > 1 ? (slider.value - 1) / (count - 1) * 100 : 100}%`);
        previous.disabled = open[0] === 1;
        next.disabled = open.at(-1) === count;

        // Open pages first, then their neighbours; pages far away give their memory back.
        sheets.map((sheet, i) => [Math.min(Math.abs(i - index), Math.abs(i - index - 1)), sheet]).sort((a, b) => a[0] - b[0]).forEach(([distance, sheet]) => {
            if (distance <= KEEP) draw(sheet);
            else if (sheet.canvas && distance > KEEP * 2) { sheet.element.replaceChildren(); sheet.canvas = null; }
        });
    };

    flip.on('flip', update);
    flip.on('changeOrientation', update);
    previous.addEventListener('click', back, { signal });
    next.addEventListener('click', forward, { signal });
    slider.addEventListener('input', () => {
        position.textContent = `${reader.dataset.page} ${slider.value} / ${count}`;
        slider.style.setProperty('--done', `${(slider.value - 1) / (count - 1) * 100}%`);
    }, { signal });
    slider.addEventListener('change', () => { flip.turnToPage(sheets.findIndex(({ number }) => number === +slider.value)); update(); }, { signal });
    zoom.addEventListener('click', () => {
        enlarge(!stage.classList.contains('is-large'));
        fit();
        flip.update();
        sheets.forEach(sheet => sheet.canvas = null); // Drawn again in the new size; the old picture stays until then.
        update();
        stage.scrollTo({ top: 0, left: (stage.scrollWidth - stage.clientWidth) / 2 * (rtl ? -1 : 1) });
    }, { signal });

    document.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest?.('input, textarea, select, [contenteditable], .modal, .dropdown-menu')) return;
        if (event.key === 'ArrowLeft') rtl ? forward() : back();
        else if (event.key === 'ArrowRight') rtl ? back() : forward();
        else return;
        event.preventDefault();
    }, { signal });

    fullscreen.addEventListener('click', () => document.fullscreenElement ? document.exitFullscreen() : area.requestFullscreen(), { signal });
    document.addEventListener('fullscreenchange', () => {
        const on = document.fullscreenElement === area;
        fullscreen.setAttribute('aria-label', on ? reader.dataset.exit : reader.dataset.full);
        fullscreen.firstElementChild.setAttribute('icon', on ? 'ph:corners-in' : 'ph:corners-out');
    }, { signal });
    addEventListener('resize', () => { fit(); flip.update(); }, { signal });

    update();
}

// A magazine's own page opens it at once.
const first = document.querySelector('a[data-open]');
if (first) open(first);
