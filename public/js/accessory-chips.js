(() => {
    'use strict';
    const MAX = 1500;
    // Match the PDF's existing PHP parser, including CRLF and decimal commas.
    const splitItems = (text) =>
        String(text ?? '')
            .split(/(?:\r\n|[\n\v\f\r\u0085\u2028\u2029])+|;|(?<![0-9]),|,(?![0-9])/u)
            .map((item) => item.trim())
            .filter((item) => item !== '' && item !== '-' && item !== '—');
    const length = (text) => Array.from(text).length;

    function enhance(root) {
        const source = root.querySelector('textarea[name="accessories"]');
        const editor = root.querySelector('[data-accessory-editor]');
        const list = root.querySelector('[data-accessory-chips]');
        const draft = root.querySelector('[data-accessory-draft]');
        const feedback = root.querySelector('[data-accessory-feedback]');
        const label = root.querySelector('[data-accessory-label]');
        const form = root.closest('form');
        if (!source || !editor || !list || !draft || !feedback || !label || !form) return;
        let items = splitItems(source.value);
        // Do not rewrite existing legacy values merely by opening/saving an unrelated field.
        let changed = false;
        const serialize = (values) => values.join('\n');
        const current = () => (changed ? serialize(items) : source.value);
        const announce = (message = '', error = false) => {
            feedback.textContent = message || `${items.length} item · ${length(current())}/${MAX} karakter`;
            feedback.classList.toggle('is-error', error);
        };
        function sync() {
            if (changed) source.value = serialize(items);
        }
        function draw() {
            list.replaceChildren();
            items.forEach((item, index) => {
                const chip = document.createElement('span');
                chip.className = 'accessory-chip';
                chip.setAttribute('role', 'listitem');
                const text = document.createElement('span');
                text.className = 'accessory-chip-text';
                text.textContent = item;
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'accessory-remove';
                remove.textContent = '×';
                remove.setAttribute('aria-label', `Hapus ${item}`);
                remove.addEventListener('click', () => {
                    items.splice(index, 1);
                    changed = true;
                    sync();
                    draw();
                    draft.setCustomValidity('');
                    announce(`${item} dihapus. ${items.length} item tersisa.`);
                    const buttons = list.querySelectorAll('button');
                    (buttons[Math.min(index, buttons.length - 1)] || draft).focus();
                });
                chip.append(text, remove);
                list.append(chip);
            });
        }
        function commit() {
            const incoming = splitItems(draft.value);
            if (!incoming.length) {
                // Empty/delimiter-only draft is not an item; never clear saved chips.
                draft.value = '';
                draft.setCustomValidity('');
                if (length(current()) > MAX) {
                    draft.setCustomValidity(`Kelengkapan maksimal ${MAX} karakter.`);
                    announce(draft.validationMessage, true);
                    return false;
                }
                return true;
            }
            const candidate = [...items, ...incoming];
            if (length(serialize(candidate)) > MAX) {
                draft.setCustomValidity(`Kelengkapan maksimal ${MAX} karakter. Hapus atau pendekkan item.`);
                announce(draft.validationMessage, true);
                return false;
            }
            items = candidate;
            changed = true;
            sync();
            draft.value = '';
            draft.setCustomValidity('');
            draw();
            announce(
                `${incoming.length} item ditambahkan. ${items.length} item · ${length(current())}/${MAX} karakter`
            );
            return true;
        }
        draft.addEventListener('keydown', (event) => {
            if (event.isComposing || event.keyCode === 229) return;
            if (event.key === 'Enter') {
                event.preventDefault();
                if (!commit()) draft.reportValidity();
            }
        });
        draft.addEventListener('input', () => {
            draft.setCustomValidity('');
            announce();
        });
        draft.addEventListener('paste', (event) => {
            const pasted = event.clipboardData?.getData('text/plain');
            if (!pasted || (!/[\r\n\v\f\u0085\u2028\u2029]/u.test(pasted) && splitItems(pasted).length < 2)) return;
            event.preventDefault();
            const start = draft.selectionStart ?? draft.value.length;
            const end = draft.selectionEnd ?? start;
            // Input is single-line: use equivalent semicolon separators, retaining rejected text.
            draft.value = (draft.value.slice(0, start) + pasted + draft.value.slice(end)).replace(
                /(?:\r\n|[\n\v\f\r\u0085\u2028\u2029])+/gu,
                '; '
            );
            draft.setCustomValidity('');
            announce('Tekan Enter untuk menambahkan daftar kelengkapan.');
        });
        form.addEventListener('submit', (event) => {
            if (!commit()) {
                event.preventDefault();
                draft.focus();
                draft.reportValidity();
            }
        });
        form.addEventListener('reset', () => {
            // Native reset runs after the event; defer until fields have reset.
            setTimeout(() => {
                items = splitItems(source.value);
                changed = false;
                draft.setCustomValidity('');
                draw();
                announce();
            }, 0);
        });
        draw();
        announce();
        label.htmlFor = draft.id;
        source.hidden = true; // still submitted as the original string field
        editor.hidden = false;
    }
    document.querySelectorAll('[data-accessory-field]').forEach(enhance);
})();
