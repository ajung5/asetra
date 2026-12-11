(() => {
    const search = document.getElementById('bast-asset-search');
    const list = document.getElementById('bast-additional-list');
    const empty = document.getElementById('bast-asset-no-results');
    if (!search || !list) return;

    const rows = Array.from(list.querySelectorAll('[data-bast-asset-row]'));
    const updateHeight = () => {
        const visible = rows.filter(row => !row.hidden);
        const last = visible[4];
        // The list is the positioned offset parent, including wrapped and responsive rows.
        list.style.maxHeight = last ? (last.offsetTop + last.offsetHeight) + 'px' : 'none';
    };
    search.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        for (const row of rows) row.hidden = !row.textContent.toLocaleLowerCase().includes(query);
        if (empty) empty.hidden = !rows.length || rows.some(row => !row.hidden);
        list.scrollTop = 0;
        updateHeight();
    });
    window.addEventListener('resize', updateHeight);
    if (typeof ResizeObserver !== 'undefined') {
        let lastWidth = -1;
        const observer = new ResizeObserver(() => {
            if (list.clientWidth !== lastWidth) {
                lastWidth = list.clientWidth;
                updateHeight();
            }
        });
        observer.observe(list);
    }
    updateHeight();
})();
