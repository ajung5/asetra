/* Apply the saved per-user theme before CSS is painted; light is the default. */
(() => {
    const html = document.documentElement;
    const key = 'asetra.theme.' + (html.dataset.asetraUser || 'guest');
    let selected = 'light';
    try {
        if (localStorage.getItem(key) === 'dark') selected = 'dark';
    } catch (_) {
        /* Private browsing */
    }
    html.dataset.asetraTheme = selected;
})();
