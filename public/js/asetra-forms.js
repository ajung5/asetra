/* Progressive enhancement: no password value is read, copied, stored or sent. */
(() => {
    'use strict';
    const icons = {
        show: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.8"/></svg>',
        hide: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18M10.5 6.2C17.8 5 22 12 22 12a17 17 0 0 1-3.2 3.6M6.2 6.2C3.5 8.1 2 12 2 12s3.6 6 10 6c1.5 0 2.8-.3 4-.8M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>',
    };
    const resetters = [];
    let nextId = 0;
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.closest('.asetra-password-field')) return;
        if (!input.id) {
            do {
                input.id = 'asetra-password-' + ++nextId;
            } while (document.getElementById(input.id) !== input);
        }
        const wrap = document.createElement('span');
        wrap.className = 'asetra-password-field';
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'asetra-password-toggle';
        button.setAttribute('aria-controls', input.id);
        // Avoid implicit label activation when clicking the nested toggle.
        button.addEventListener('click', (event) => {
            event.preventDefault();
            setVisible(input.type === 'password');
        });
        function setVisible(visible) {
            input.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            button.title = visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            button.innerHTML = visible ? icons.hide : icons.show;
        }
        input.before(wrap);
        wrap.append(input, button);
        setVisible(false);
        const hide = () => setVisible(false);
        resetters.push(hide);
        input.form?.addEventListener('submit', hide);
        input.form?.addEventListener('reset', hide);
        const dialog = input.closest('dialog');
        dialog?.addEventListener('close', hide);
    });
    window.addEventListener('pagehide', () => resetters.forEach((hide) => hide()));
    window.addEventListener('pageshow', () => resetters.forEach((hide) => hide()));
})();
