// Reading aids: text size, contrast and other wishes, reading aloud, and messages for screen readers.
(() => {
    const root = document.documentElement, dialog = document.getElementById('access'), form = dialog.querySelector('form');
    const bar = document.getElementById('listen-bar'), texts = JSON.parse(bar.dataset.text), announcer = document.getElementById('announcer');

    window.announce = text => {
        announcer.textContent = '';
        setTimeout(() => announcer.textContent = text, 100);
    };

    /* Wishes, kept in this browser. The script in the page head applies them before the page is drawn. */
    let wishes = {};
    try { wishes = JSON.parse(localStorage.getItem('access')) ?? {}; } catch {}

    function apply() {
        root.style.setProperty('--text-zoom', wishes.size ?? 1);
        form.querySelectorAll('[type=checkbox]').forEach(({ name }) => root.classList.toggle(`access-${name}`, !!wishes[name]));
        if (wishes.still) dispatchEvent(new Event('access-still'));
        try { localStorage.setItem('access', JSON.stringify(wishes)); } catch {}
    }

    document.querySelectorAll('[data-access-open]').forEach(button => button.addEventListener('click', () => {
        form.querySelectorAll('[type=radio]').forEach(input => input.checked = +input.value === +(wishes.size ?? 1));
        form.querySelectorAll('[type=checkbox]').forEach(input => input.checked = !!wishes[input.name]);
        dialog.showModal();
    }));
    dialog.addEventListener('click', event => event.target === dialog && dialog.close());
    form.addEventListener('change', ({ target }) => {
        if (target.name === 'voice') return;
        wishes[target.name] = target.type === 'radio' ? +target.value : target.checked;
        apply();
    });
    form.addEventListener('reset', () => { wishes = {}; apply(); });

    /* Words in another script carry their language, so that a screen reader changes its voice for them. */
    const foreign = language => language === 'ar'
        ? /[A-Za-zÀ-ÿ][A-Za-zÀ-ÿœŒ\d&.,'’\- ]*[A-Za-zÀ-ÿœŒ]/g
        : /[\p{Script=Arabic}][\p{Script=Arabic}\p{M}،؛ ]*[\p{Script=Arabic}\p{M}]/gu;
    const languageOf = words => /\p{Script=Arabic}/u.test(words) ? 'ar'
        : /[à-ÿœ]|(^|\s)(l[’']|d[’']|les?|la|des?|du|et|pour|une?|aux?)(?=\s|\p{L})/iu.test(words) && !/\b(the|of|and|for)\b/i.test(words) ? 'fr' : 'en';

    function nameLanguages(area) {
        const walker = document.createTreeWalker(area, NodeFilter.SHOW_TEXT), found = [];
        while (walker.nextNode()) {
            const node = walker.currentNode, parent = node.parentElement;
            if (node.data.search(foreign(root.lang)) >= 0 && !parent.closest('script, style, svg, select, textarea, [wire\\:id]') && (parent.closest('[lang]') ?? root) === root) found.push(node);
        }
        found.forEach(node => {
            const text = node.data, parts = [...text.matchAll(foreign(root.lang))];
            if (parts.length === 1 && parts[0][0] === text.trim() && node.parentElement.childNodes.length === 1) return node.parentElement.lang = languageOf(text);
            if (/flex|grid/.test(getComputedStyle(node.parentElement).display)) return;
            const mixed = document.createDocumentFragment();
            let from = 0;
            for (const { 0: words, index } of parts) {
                const span = document.createElement('span');
                span.lang = languageOf(words);
                span.textContent = words;
                mixed.append(text.slice(from, index), span);
                from = index + words.length;
            }
            mixed.append(text.slice(from));
            node.replaceWith(mixed);
        });
    }
    nameLanguages(document.getElementById('content'));

    /* Links that leave the page say so. */
    document.querySelectorAll('a[target=_blank]').forEach(link => {
        const label = link.getAttribute('aria-label');
        if (label) return link.setAttribute('aria-label', `${label} (${texts.new_tab})`);
        const note = document.createElement('span');
        note.className = 'visually-hidden';
        note.textContent = ` (${texts.new_tab})`;
        link.append(note);
    });

    /* Reading aloud with the voices of the device. */
    const speech = window.speechSynthesis;
    if (!speech || !window.SpeechSynthesisUtterance) return;

    const toggle = bar.querySelector('[data-toggle]'), speed = bar.querySelector('[data-speed]');
    let parts = [], at = 0, playing = false, turn = 0, opener;

    const skipped = 'nav, form, dialog, button, script, style, .visually-hidden, .share-bar, .post-card__footer, [aria-hidden=true]';

    // Short pieces: some browsers fall silent in the middle of long ones.
    function pieces(text) {
        const list = [];
        for (const sentence of text.split(/(?<=[.!?؟؛…:]["”»)]*)\s+/)) {
            let part = '';
            for (const word of sentence.split(/(?<=\s)/)) {
                if (part && (part + word).length > 200) { list.push(part); part = ''; }
                part += word;
            }
            list.push(part);
        }
        return list;
    }

    /* What a voice would skip or misread is written out the way a person would say it. */
    const blessing = { ar: 'صلى الله عليه وسلم', en: 'peace be upon him', fr: 'que la paix soit sur lui' };
    const link = { ar: 'رابط', en: 'link', fr: 'lien' };

    function spoken(text, language) {
        text = text
            .replace(/https?:\/\/\S+|www\.\S+/g, ` ${link[language]} `)
            .replace(/ﷺ/g, ` ${blessing[language]} `).replace(/ﷻ/g, language === 'ar' ? ' جل جلاله ' : ' ')
            .replace(/[\u200B-\u200F\u202A-\u202E\u2060-\u2069\uFEFF\u0640\u06DD\u06DE]/g, '')
            .replace(/[\p{Extended_Pictographic}\uFE0F]/gu, ' ')
            .replace(/[*_=|•#{}﴾﴿]+/g, ' ');
        if (language === 'ar') {
            // The marks of the printed Quran, in the common spelling that voices know.
            text = text.replace(/[\u06D6-\u06DC\u06DF\u06E0\u06E2-\u06ED]/g, '').replace(/\u06E1/g, '\u0652').replace(/[ٱﭐ]/g, 'ا')
                .replace(/\u0657/g, '\u064B').replace(/\u065E/g, '\u064C').replace(/\u0656/g, '\u064D')
                .replace(/(?<![\p{L}\p{M}])أ\s?\.\s?د\s?[.\/]\s*(?=\p{L})/gu, 'الأستاذ الدكتور ')
                .replace(/(?<![\p{L}\p{M}])د\s?[.\/]\s*(?=\p{L})/gu, 'الدكتور ')
                .replace(/(?<![\p{L}\p{M}])أ\s?[.\/]\s*(?=\p{L})/gu, 'الأستاذ ')
                .replace(/(\d{3,4})\s?هـ?(?![\p{L}\p{M}])/gu, (all, year) => /ه/.test(all) ? `${year} هجرية` : all)
                .replace(/(\d{4})\s?م(?![\p{L}\p{M}])/gu, '$1 ميلادية')
                .replace(/(\d)\s?[%٪]/g, '$1 في المئة')
                .replace(/(?<=\p{L}\p{M}*)\s?\/\s?(?=\p{L})/gu, ' ');
        }
        return text.replace(/\s+/g, ' ').trim();
    }

    // A name in another script is read by a voice of that language.
    function byLanguage(text, language) {
        const list = [];
        let from = 0;
        for (const { 0: words, index } of text.matchAll(foreign(language))) {
            list.push({ text: text.slice(from, index), language }, { text: words, language: languageOf(words) });
            from = index + words.length;
        }
        return [...list, { text: text.slice(from), language }].filter(({ text }) => /[\p{L}\p{N}]/u.test(text));
    }

    // All visible text in reading order, whatever tags an old article uses. A new block or line starts a new passage.
    function passages(area) {
        const list = [], walker = document.createTreeWalker(area, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
        let block, fresh = true;
        while (walker.nextNode()) {
            const node = walker.currentNode;
            if (node.nodeType === Node.ELEMENT_NODE) { fresh ||= node.matches('br, img, hr'); continue; }
            const parent = node.parentElement;
            if (!node.data.trim() || parent.closest(skipped) || !parent.getClientRects().length) continue;
            let around = parent;
            while (around !== area && getComputedStyle(around).display.startsWith('inline')) around = around.parentElement;
            if (fresh || around !== block) list.push({ text: '', first: node });
            Object.assign(list.at(-1), { text: list.at(-1).text + node.data, last: node });
            block = around;
            fresh = false;
        }
        return list.map(({ text, first, last }) => {
            const range = document.createRange();
            range.setStart(first, 0);
            range.setEnd(last, last.length);
            return { text, range };
        });
    }

    function collect(kind) {
        const main = document.getElementById('content');
        const areas = kind === 'article' ? [main.querySelector('h1'), main.querySelector('.article-body')] : [main];
        return areas.filter(Boolean).flatMap(passages).flatMap(({ text, range }) => byLanguage(spoken(text, root.lang), root.lang)
            .flatMap(({ text, language }) => pieces(text).filter(text => /[\p{L}\p{N}]/u.test(text)).map(text => ({ range, text, language }))));
    }

    const voices = () => new Promise(resolve => {
        const ready = () => speech.getVoices().length && resolve(speech.getVoices());
        ready();
        speech.addEventListener('voiceschanged', ready, { once: true });
        setTimeout(() => resolve(speech.getVoices()), 1500);
    });

    /* The best voice of the device for each language: natural voices first, then the good standard ones of Apple, Microsoft and Google. */
    const joke = /^(albert|bad news|bahh|bells|boing|bubbles|cellos|deranged|fred|good news|hysterical|jester|junior|kathy|organ|princess|ralph|superstar|trinoids|whisper|wobble|zarvox)\b/i;
    const robotic = /^(eddy|flo|grandma|grandpa|reed|rocko|sandy|shelley|jacques)\b|espeak/i;
    const known = {
        ar: /majed|maged|tarik|mariam|laila|hamed|zariyah|salma|shakir|naayf|hoda/i,
        en: /daniel|serena|kate|sonia|ryan|libby|samantha|ava|jenny|aria|google uk english female|hazel|zira/i,
        fr: /thomas|audrey|aurélie|aurelie|marie|denise|henri|ariane|fabrice|google français|hortense|julie/i,
    };
    const regions = { ar: ['ar-SA', 'ar-001', 'ar-EG'], en: ['en-GB', 'en-US'], fr: ['fr-FR', 'fr-CH'] };

    function rank({ name, voiceURI, lang }, language) {
        const region = regions[language].indexOf(lang.replace('_', '-'));
        return (/natural|neural|premium|siri/i.test(name + voiceURI) ? 80 : 0) + (/enhanced|online/i.test(name + voiceURI) ? 50 : 0)
            + (known[language].test(name) ? 30 : 0) + (/^google/i.test(name) ? 10 : 0) + (region < 0 ? 0 : 9 - region * 3) - (robotic.test(name) ? 60 : 0);
    }

    const voicesFor = (list, language) => list.filter(({ name, lang }) => lang.toLowerCase().split(/[-_]/)[0] === language && !joke.test(name))
        .sort((a, b) => rank(b, language) - rank(a, language));
    const voiceFor = (list, language) => {
        const fitting = voicesFor(list, language);
        return fitting.find(({ voiceURI }) => voiceURI === wishes.voices?.[language]) ?? fitting[0];
    };

    const picker = form.elements.voice;
    voices().then(list => {
        const fitting = voicesFor(list, root.lang).slice(0, 8);
        if (fitting.length < 2) return;
        const chosen = voiceFor(list, root.lang);
        picker.replaceChildren(...fitting.map(voice => new Option(voice.name.replace(/^(Microsoft|Google) /, '').replace(/ - .*| Online.*/, ''), voice.voiceURI, false, voice === chosen)));
        picker.closest('label').hidden = false;
    });
    picker.addEventListener('change', async () => {
        wishes.voices = { ...wishes.voices, [root.lang]: picker.value };
        apply();
        stop();
        const words = new SpeechSynthesisUtterance(document.querySelector('.site-logo strong')?.textContent ?? document.title), voice = voiceFor(await voices(), root.lang);
        Object.assign(words, { voice, lang: voice.lang });
        speech.speak(words);
    });
    form.addEventListener('reset', () => voices().then(list => picker.value = voiceFor(list, root.lang)?.voiceURI ?? ''));

    function mark(range) {
        if (!range) return CSS.highlights?.delete('reading');
        if (window.Highlight) CSS.highlights.set('reading', new Highlight(range));
        const { top, bottom } = range.getBoundingClientRect();
        if (top < 100 || bottom > innerHeight - 90) scrollBy({ top: top - Math.max(120, (innerHeight - bottom + top) / 2), behavior: root.classList.contains('access-still') ? 'auto' : 'smooth' });
    }

    function show(state) {
        playing = state;
        toggle.setAttribute('aria-label', state ? texts.pause : texts.play);
        toggle.firstElementChild.setAttribute('icon', state ? 'ph:pause-fill' : 'ph:play-fill');
    }

    let cast = {}, current; // Kept, or the browser may forget a sentence before it has ended.
    function read() {
        const mine = ++turn;
        speech.cancel();
        if (at >= parts.length) return stop(true);
        const next = () => {
            if (mine !== turn) return;
            if (at >= parts.length) return stop(true);
            const { range, text, language } = parts[at], voice = cast[language] ?? cast[root.lang], words = new SpeechSynthesisUtterance(text);
            Object.assign(words, { voice, lang: voice.lang, rate: +speed.value });
            // Chrome on some Macs "finishes" Arabic at once without a sound. Say so instead of racing through the page.
            let began;
            words.onstart = () => began = performance.now();
            words.onend = () => {
                if (mine !== turn) return;
                if (text.length > 15 && performance.now() - (began ?? performance.now()) < text.length * 8) { stop(); return tell(texts.silent); }
                at++;
                next();
            };
            words.onerror = ({ error }) => { if (mine === turn && error !== 'interrupted' && error !== 'canceled') stop(); };
            mark(range);
            current = words;
            speech.speak(current);
        };
        show(true);
        next();
    }

    function stop(finished = false) {
        turn++;
        speech.cancel();
        mark();
        const focused = bar.contains(document.activeElement);
        bar.hidden = true;
        playing = false;
        if (focused) opener?.focus();
        if (finished) announce(texts.end);
    }

    const tell = text => window.Swal ? Swal.fire({ text, icon: 'info' }) : announce(text);

    async function start(button) {
        const list = await voices();
        cast = Object.fromEntries(Object.keys(known).map(language => [language, voiceFor(list, language)]));
        if (!cast[root.lang]) return tell(texts.no_voice);
        opener = button.closest('dialog') ? document.querySelector('[data-access-open]') : button;
        parts = collect(button.dataset.listen);
        at = 0;
        bar.hidden = false;
        toggle.focus();
        read();
    }

    document.querySelectorAll('[data-listen]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => { if (dialog.open) dialog.close(); start(button); });
    });
    // Pausing stops the voice and remembers the place, since not every device can hold a voice.
    toggle.addEventListener('click', () => {
        if (!playing) return read();
        turn++;
        speech.cancel();
        show(false);
    });
    bar.querySelector('[data-stop]').addEventListener('click', () => stop());
    speed.addEventListener('change', () => playing && read());
    bar.addEventListener('keydown', event => event.key === 'Escape' && stop());
    addEventListener('pagehide', () => speech.cancel());
})();
