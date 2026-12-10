/* Asetra theme and responsive/collapsible sidebar. No dependencies. */
(() => {
    'use strict';
    const html = document.documentElement;
    const sidebar = document.getElementById('asetra-sidebar');
    const mobileToggle = document.getElementById('asetra-nav-toggle');
    const desktopToggle = document.getElementById('asetra-sidebar-collapse');
    const themeToggle = document.getElementById('asetra-theme-toggle');
    if (!sidebar || !mobileToggle || !desktopToggle || !themeToggle) return;

    const user = html.dataset.asetraUser || 'guest';
    const themeKey = 'asetra.theme.' + user;
    const sidebarKey = 'asetra.sidebar.' + user;
    const small = window.matchMedia('(max-width: 900px)');
    const getSaved = (key) => {
        try {
            return localStorage.getItem(key);
        } catch (_) {
            return null;
        }
    };
    const save = (key, value) => {
        try {
            localStorage.setItem(key, value);
        } catch (_) {
            /* No storage */
        }
    };
    let mini = getSaved(sidebarKey) === 'mini';
    let mobileOpen = false;

    for (const a of sidebar.querySelectorAll('.dark-nav .nav')) {
        const label = a.textContent.trim().replace(/\s+/g, ' ');
        if (label) {
            a.setAttribute('aria-label', label);
            a.title = label;
        }
    }

    for (const group of sidebar.querySelectorAll('[data-nav-group]')) {
        const button = group.querySelector('.asetra-nav-group-toggle');
        if (!button) continue;
        const key = 'asetra.nav-group.' + user + '.' + group.dataset.navGroup;
        const setExpanded = (expanded) => {
            group.dataset.collapsed = String(!expanded);
            button.setAttribute('aria-expanded', String(expanded));
        };
        const saved = getSaved(key);
        const active = !!group.querySelector('a[aria-current="page"]');
        setExpanded(active || (saved === null ? group.dataset.navGroup === 'workspace' : saved === 'open'));
        button.addEventListener('click', () => {
            const expanded = button.getAttribute('aria-expanded') !== 'true';
            setExpanded(expanded);
            save(key, expanded ? 'open' : 'closed');
        });
    }

    function applyTheme(theme, remember = false) {
        const next = theme === 'dark' ? 'dark' : 'light';
        html.dataset.asetraTheme = next;
        document.body.dataset.theme = next;
        const target = next === 'dark' ? 'terang' : 'gelap';
        themeToggle.setAttribute('aria-label', 'Aktifkan mode ' + target);
        themeToggle.setAttribute('aria-pressed', String(next === 'dark'));
        const icon = themeToggle.querySelector('.asetra-theme-symbol');
        const label = themeToggle.querySelector('.asetra-sidebar-tool-label');
        if (icon) icon.textContent = next === 'dark' ? '☀' : '☾';
        if (label) label.textContent = 'Mode ' + target;
        if (remember) save(themeKey, next);
    }

    function applySidebar() {
        const mobile = small.matches;
        sidebar.dataset.collapsed = String(mobile && !mobileOpen);
        sidebar.dataset.mini = String(!mobile && mini);
        html.dataset.asetraSidebar = !mobile && mini ? 'mini' : 'full';
        mobileToggle.hidden = !mobile;
        mobileToggle.setAttribute('aria-expanded', String(mobileOpen));
        desktopToggle.hidden = mobile;
        desktopToggle.setAttribute('aria-expanded', String(!mini));
        desktopToggle.setAttribute('aria-label', mini ? 'Perbesar sidebar' : 'Perkecil sidebar');
        desktopToggle.title = mini ? 'Perbesar sidebar' : 'Perkecil sidebar';
        const symbol = desktopToggle.querySelector('.asetra-collapse-symbol');
        if (symbol) symbol.textContent = mini ? '»' : '«';
    }

    themeToggle.addEventListener('click', () => {
        applyTheme(html.dataset.asetraTheme === 'dark' ? 'light' : 'dark', true);
    });
    desktopToggle.addEventListener('click', () => {
        mini = !mini;
        save(sidebarKey, mini ? 'mini' : 'full');
        applySidebar();
    });
    mobileToggle.addEventListener('click', () => {
        mobileOpen = !mobileOpen;
        applySidebar();
    });
    sidebar.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && small.matches && mobileOpen) {
            mobileOpen = false;
            applySidebar();
            mobileToggle.focus();
        }
    });
    const onMedia = () => {
        mobileOpen = false;
        applySidebar();
    };
    if (small.addEventListener) small.addEventListener('change', onMedia);
    else small.addListener(onMedia);
    window.addEventListener('storage', (event) => {
        if (event.key === themeKey) applyTheme(event.newValue === 'dark' ? 'dark' : 'light');
        if (event.key === sidebarKey) {
            mini = event.newValue === 'mini';
            applySidebar();
        }
    });
    applyTheme(html.dataset.asetraTheme === 'dark' ? 'dark' : 'light');
    applySidebar();
})();
