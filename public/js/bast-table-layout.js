(() => {
    'use strict';

    const columns = [
        ['.bast-status-cell', '--bast-status-width'],
        ['.bast-archive-cell', '--bast-archive-width'],
    ];

    const naturalWidths = new WeakMap();

    function measureTable(table) {
        const widths = {};
        for (const [selector, property] of columns) {
            const probes = [];
            const seen = new Set();
            for (const cell of table.querySelectorAll(selector)) {
                const badge = cell.querySelector('.bast-cell-badge');
                if (!badge || seen.has(badge.textContent.trim())) continue;
                seen.add(badge.textContent.trim());

                // Measure a copy in the actual table context, without changing row layout.
                const probe = badge.cloneNode(true);
                probe.setAttribute('aria-hidden', 'true');
                Object.assign(probe.style, {
                    position: 'absolute',
                    visibility: 'hidden',
                    pointerEvents: 'none',
                    width: 'max-content',
                    maxWidth: 'none',
                });
                probe.style.setProperty('white-space', 'nowrap', 'important');
                const label = probe.querySelector('.bast-badge-label');
                if (label) {
                    label.style.whiteSpace = 'nowrap';
                    label.style.maxWidth = 'none';
                }
                cell.appendChild(probe);
                probes.push({ cell, probe });
            }

            let required = 0;
            for (const { cell, probe } of probes) {
                const style = getComputedStyle(cell);
                const insets = ['paddingLeft', 'paddingRight', 'borderLeftWidth', 'borderRightWidth']
                    .reduce((sum, key) => sum + (parseFloat(style[key]) || 0), 0);
                required = Math.max(required, probe.getBoundingClientRect().width + insets);
            }
            for (const { probe } of probes) probe.remove();
            if (required > 0) widths[property] = Math.ceil(required) + 1;
        }
        naturalWidths.set(table, widths);
        resizeTable(table);
    }

    function resizeTable(table) {
        const width = table.getBoundingClientRect().width;
        if (!width || !desktop.matches) return;

        const date = Math.min(180, Math.floor(width * 0.17));
        const asset = Math.min(220, Math.floor(width * 0.18));
        const action = Math.min(116, Math.floor(width * 0.12));
        const selection = table.querySelector('thead .asetra-choice-col') ? 38 : 0;
        const widths = naturalWidths.get(table) || {};
        const status = widths['--bast-status-width'] || 100;
        const archive = widths['--bast-archive-width'] || 126;
        // Keep a usable share for ID/IMEI on narrow desktop panels.
        const available = Math.max(0, width - date - asset - action - selection - Math.min(180, width * 0.18));
        const scale = Math.min(1, available / (status + archive));

        const setWidth = (key, value) => table.style.setProperty(key, `${Math.floor(value)}px`);
        setWidth('--bast-date-width', date);
        setWidth('--bast-asset-width', asset);
        setWidth('--bast-action-width', action);
        setWidth('--bast-status-width', status * scale);
        setWidth('--bast-archive-width', archive * scale);
    }

    const desktop = window.matchMedia('(min-width: 761px)');
    const measure = () => document.querySelectorAll('.asetra-bast-table').forEach(measureTable);
    measure();
    // The initial fallback is corrected when web fonts finish loading.
    if (document.fonts) document.fonts.ready.then(measure);
    // A mobile card has different cell insets; remeasure when switching layouts.
    desktop.addEventListener('change', measure);
    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(entries => {
            for (const entry of entries) resizeTable(entry.target);
        });
        document.querySelectorAll('.asetra-bast-table').forEach(table => observer.observe(table));
    } else {
        window.addEventListener('resize', () => document.querySelectorAll('.asetra-bast-table').forEach(resizeTable));
    }
})();
