/* Fit numbers into their own lane without changing card or grid dimensions. */
(() => {
    'use strict';
    const lanes = Array.from(document.querySelectorAll('.asset-dashboard-stats [data-kpi-fit]'));
    if (!lanes.length) return;

    function fit(lane) {
        const text = lane.querySelector('[data-kpi-fit-text]');
        if (!text) return;
        const available = lane.clientWidth;
        if (available <= 0) return;
        const max = parseFloat(getComputedStyle(lane).getPropertyValue('--fit-max')) || 30;
        // Binary search using the actual rendered width, not digit-count estimates.
        let low = 0;
        let high = max;
        for (let i = 0; i < 16; i++) {
            const size = (low + high) / 2;
            text.style.fontSize = size + 'px';
            if (text.getBoundingClientRect().width <= available) low = size;
            else high = size;
        }
        text.style.fontSize = low + 'px';
    }

    let scheduled = false;
    function schedule() {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            lanes.forEach(fit);
        });
    }

    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(schedule);
        lanes.forEach((lane) => observer.observe(lane));
    }
    window.addEventListener('resize', schedule);
    window.addEventListener('pageshow', schedule);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(schedule);
    schedule();
})();
