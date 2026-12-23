// What the AI assistants of all admin forms share.
window.assistantTools = (() => {
    const panel = document.getElementById('assistant');
    const texts = JSON.parse(panel.dataset.texts);
    const status = panel.querySelector('[data-status]'), results = panel.querySelector('[data-results]'), reviews = panel.querySelector('[data-reviews]');
    const field = name => document.getElementById(name);

    const make = (tag, properties = {}, ...children) => {
        const element = Object.assign(document.createElement(tag), properties);
        element.append(...children);
        return element;
    };
    const button = (text, action, style = 'btn-outline-primary') => make('button', { type: 'button', className: `btn btn-sm ${style}`, textContent: text, onclick: action });

    async function ask(address, data) {
        let response;
        try {
            response = await fetch(address, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: JSON.stringify(data),
            });
            if (response.status === 429) throw new Error(texts.busy);
            const answer = JSON.parse(await response.text());
            if (!response.ok || answer.error) throw new Error(answer.error ?? answer.message ?? texts.failed);
            return answer.data;
        } catch (error) {
            // The browser's own network and parsing errors are not written for staff.
            throw error instanceof TypeError ? new Error(texts.network) : error instanceof SyntaxError ? new Error(texts.failed) : error;
        }
    }

    function line(label, text) {
        const message = make('span', { textContent: text });
        const row = make('p', { className: 'is-working' }, ...(label ? [make('strong', { textContent: label })] : []), message);
        status.append(row);
        return (state, text, ...more) => {
            row.className = `is-${state}`;
            message.textContent = text;
            row.querySelectorAll('button').forEach(item => item.remove());
            row.append(...more);
        };
    }

    // Shown text must not be able to run anything.
    function safe(html) {
        const page = new DOMParser().parseFromString(html, 'text/html');
        page.querySelectorAll('script, style, link, meta, object, embed, form').forEach(element => element.remove());
        page.querySelectorAll('*').forEach(element => [...element.attributes].forEach(({ name, value }) => {
            if (/^on|^srcdoc$/i.test(name) || /^\s*(javascript|data:text)/i.test(value)) element.removeAttribute(name);
        }));
        return [...page.body.childNodes].map(node => document.importNode(node, true));
    }

    return { panel, texts, status, results, reviews, field, make, button, ask, line, safe };
})();
