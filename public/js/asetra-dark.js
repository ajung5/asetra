// Responsive navigation only; without JavaScript all links remain visible.
(() => {
    const sidebar = document.getElementById('asetra-sidebar');
    const toggle = document.getElementById('asetra-nav-toggle');
    if (!sidebar || !toggle) return;
    const compact = window.matchMedia('(max-width: 900px)');
    const setOpen = open => {
        sidebar.dataset.collapsed = String(!open);
        toggle.setAttribute('aria-expanded', String(open));
    };
    const sync = () => { toggle.hidden = !compact.matches; setOpen(!compact.matches); };
    toggle.addEventListener('click', () => setOpen(toggle.getAttribute('aria-expanded') !== 'true'));
    sidebar.addEventListener('keydown', event => {
        if (event.key === 'Escape' && compact.matches && toggle.getAttribute('aria-expanded') === 'true') {
            setOpen(false); toggle.focus();
        }
    });
    if (compact.addEventListener) compact.addEventListener('change', sync);
    else compact.addListener(sync);
    sync();
})();
