/* Search the native select without changing submitted IDs or existing selections. */
(() => {
    'use strict';
    const originals = new WeakMap();
    const normalize = value => String(value).trim().toLocaleLowerCase('id-ID');
    document.addEventListener('input', event => {
        const input = event.target.closest('[data-opd-search]');
        if (!input) return;
        const wrapper = input.closest('[data-opd-picker]');
        const select = wrapper.querySelector('[data-opd-select]');
        const status = wrapper.querySelector('[data-opd-status]');
        if (!originals.has(select)) {
            originals.set(select, Array.from(select.options, option => option.cloneNode(true)));
        }
        const selected = select.value;
        const query = normalize(input.value);
        const options = originals.get(select);
        const matching = options.filter(option => option.value && (
            normalize(option.textContent).includes(query) || normalize(option.value) === query
        ));
        const shown = options.filter(option => !option.value || option.value === selected || matching.includes(option));
        select.replaceChildren(...shown.map(option => option.cloneNode(true)));
        select.value = selected;
        status.textContent = query
            ? matching.length + ' Unit Kerja ditemukan.' + (selected && !matching.some(option => option.value === selected) ? ' Pilihan saat ini tetap dipertahankan.' : '')
            : '';
    });
    // Keep enter in the search field from accidentally submitting the user form.
    document.addEventListener('keydown', event => {
        if (event.key === 'Enter' && event.target.matches('[data-opd-search]')) {
            event.preventDefault();
            event.target.closest('[data-opd-picker]').querySelector('[data-opd-select]').focus();
        }
    });
})();
