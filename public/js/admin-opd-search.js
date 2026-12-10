/* Progressive enhancement: the original select still submits the OPD ID. */
(() => {
    'use strict';
    const normalize = value => String(value).trim().toLocaleLowerCase('id-ID');
    const enhanced = new WeakMap();
    let opened = null;

    function enhance(wrapper) {
        if (enhanced.has(wrapper)) return;
        const select = wrapper.querySelector('[data-opd-select]');
        const label = wrapper.querySelector('[data-opd-label]');
        if (!select || !label) return;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = select.id + '-trigger';
        trigger.className = 'opd-dropdown-trigger';
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', select.id + '-popup');

        const popup = document.createElement('div');
        popup.id = select.id + '-popup';
        popup.className = 'opd-dropdown-popup';
        popup.hidden = true;
        popup.setAttribute('role', 'group');
        popup.setAttribute('aria-label', 'Pilihan ' + label.textContent.trim());

        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'opd-dropdown-search';
        search.placeholder = 'Cari nama atau ID Unit Kerja...';
        search.autocomplete = 'off';
        search.setAttribute('aria-label', 'Cari ' + label.textContent.trim());
        search.setAttribute('data-opd-search', '');

        const status = document.createElement('div');
        status.className = 'opd-dropdown-status';
        status.setAttribute('role', 'status');
        const list = document.createElement('div');
        list.className = 'opd-dropdown-list';
        popup.append(search, status, list);

        function sync() {
            const selected = select.selectedOptions[0];
            const title = selected?.textContent.trim() || 'Pilih Unit Kerja';
            trigger.textContent = title;
            trigger.setAttribute('aria-label', label.textContent.trim() + ': ' + title);
            if (select.validity.valid) trigger.removeAttribute('aria-invalid');
        }

        function render() {
            const query = normalize(search.value);
            const options = Array.from(select.options).filter(option => !option.disabled && !option.hidden &&
                !(option.parentElement?.tagName === 'OPTGROUP' && option.parentElement.disabled) &&
                (option.value !== '' || !select.required) &&
                (normalize(option.textContent).includes(query) || normalize(option.value) === query));
            list.replaceChildren();
            for (const option of options) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'opd-dropdown-option';
                button.dataset.value = option.value;
                button.setAttribute('aria-pressed', String(option.value === select.value));
                button.textContent = option.textContent.trim();
                button.addEventListener('click', () => {
                    select.value = option.value;
                    select.dispatchEvent(new Event('input', { bubbles: true }));
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    close(true);
                });
                list.append(button);
            }
            const count = options.filter(option => option.value !== '').length;
            status.textContent = count ? count + ' Unit Kerja' : 'Unit Kerja tidak ditemukan.';
            list.scrollTop = 0;
        }

        function close(focus = false) {
            popup.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
            if (opened?.wrapper === wrapper) opened = null;
            if (focus) trigger.focus();
        }

        function open() {
            if (opened?.wrapper !== wrapper) opened?.close();
            opened = { wrapper, close };
            search.value = '';
            render();
            popup.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            search.focus();
        }

        trigger.addEventListener('click', () => popup.hidden ? open() : close(true));
        trigger.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                open();
            }
        });
        search.addEventListener('input', render);
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                const options = list.querySelectorAll('button');
                if (event.key === 'ArrowUp') options[options.length - 1]?.focus();
                else if (event.key === 'Enter' && options.length === 1) options[0].click();
                else options[0]?.focus();
            }
        });
        list.addEventListener('keydown', event => {
            if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
            const buttons = Array.from(list.querySelectorAll('button'));
            const index = buttons.indexOf(document.activeElement);
            if (index < 0) return;
            event.preventDefault();
            if (event.key === 'ArrowUp' && index === 0) search.focus();
            else buttons[event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 :
                Math.max(0, Math.min(buttons.length - 1, index + (event.key === 'ArrowDown' ? 1 : -1)))]?.focus();
        });
        wrapper.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !popup.hidden) {
                event.preventDefault();
                event.stopPropagation();
                close(true);
            }
        });
        wrapper.addEventListener('focusout', event => {
            if (event.relatedTarget && !wrapper.contains(event.relatedTarget)) close();
        });
        select.addEventListener('change', sync);
        select.addEventListener('invalid', event => {
            event.preventDefault();
            trigger.setAttribute('aria-invalid', 'true');
            open();
        });

        wrapper.append(trigger, popup);
        select.hidden = true;
        label.htmlFor = trigger.id;
        enhanced.set(wrapper, { sync, close });
        sync();
    }

    function scan(root) {
        if (!(root instanceof Element)) return;
        if (root.matches('[data-opd-picker]')) enhance(root);
        root.querySelectorAll('[data-opd-picker]').forEach(enhance);
    }
    const initial = document.querySelectorAll('[data-opd-picker]');
    if (!initial.length) return;
    initial.forEach(enhance);
    new MutationObserver(records => {
        for (const record of records) for (const node of record.addedNodes) scan(node);
        if (opened && !opened.wrapper.isConnected) opened = null;
    }).observe(document.body, { childList: true, subtree: true });

    document.addEventListener('pointerdown', event => {
        if (opened && !opened.wrapper.contains(event.target)) opened.close();
    });
    document.addEventListener('reset', event => {
        setTimeout(() => event.target.querySelectorAll('[data-opd-picker]').forEach(wrapper => {
            enhanced.get(wrapper)?.close();
            enhanced.get(wrapper)?.sync();
        }), 0);
    });
})();
