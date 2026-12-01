(() => {
    const form = document.getElementById('asset-label-form');
    if (!form) return;
    const all = form.querySelector('#select-all-assets');
    const rows = Array.from(form.querySelectorAll('input[name="ids[]"]:not(:disabled)'));
    const counter = form.querySelector('#selected-asset-count');
    const print = form.querySelector('#print-selected-assets');
    if (!all || !counter || !print) return;
    const sync = () => {
        const count = rows.filter((row) => row.checked).length;
        all.checked = rows.length > 0 && count === rows.length;
        all.indeterminate = count > 0 && count < rows.length;
        counter.textContent = `${count} aset dipilih`;
        print.disabled = count === 0;
        print.setAttribute('aria-disabled', String(count === 0));
    };
    all.addEventListener('change', () => {
        rows.forEach((row) => {
            row.checked = all.checked;
        });
        sync();
    });
    rows.forEach((row) => row.addEventListener('change', sync));
    form.addEventListener('submit', (event) => {
        if (!rows.some((row) => row.checked)) {
            event.preventDefault();
            sync();
        }
    });
    window.addEventListener('pageshow', sync);
    sync();
})();
