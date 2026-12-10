(() => {
    const form = document.getElementById('bast-bulk-form');
    const all = document.getElementById('bast-select-all');
    const rows = form ? Array.from(form.querySelectorAll('input[name="ids[]"]')) : [];
    const count = document.getElementById('bast-selected-count');
    const bulk = document.getElementById('bast-bulk-open');
    const dialogCount = document.getElementById('bast-dialog-count');
    const sync = () => {
        const n = rows.filter((row) => row.checked).length;
        if (all) {
            all.checked = rows.length > 0 && n === rows.length;
            all.indeterminate = n > 0 && n < rows.length;
        }
        if (count) count.textContent = `${n} BAST dipilih`;
        if (dialogCount) dialogCount.textContent = `${n} BAST akan dihapus`;
        if (bulk) bulk.disabled = n === 0;
    };
    const open = (id) => {
        const dialog = document.getElementById(id);
        if (!dialog || typeof dialog.showModal !== 'function') return;
        dialog
            .querySelectorAll('input[name="confirmation"], input[name="password"], textarea[name="reason"]')
            .forEach((el) => {
                el.value = '';
            });
        dialog.showModal();
    };
    all?.addEventListener('change', () => {
        rows.forEach((row) => {
            row.checked = all.checked;
        });
        sync();
    });
    rows.forEach((row) => row.addEventListener('change', sync));
    document.querySelectorAll('[data-bast-single]').forEach((button) =>
        button.addEventListener('click', () => {
            rows.forEach((row) => {
                row.checked = row.value === button.dataset.bastSingle;
            });
            sync();
            open('bast-bulk-dialog');
        })
    );
    document.querySelectorAll('[data-bast-open]').forEach((button) =>
        button.addEventListener('click', () => {
            sync();
            open(button.dataset.bastOpen);
        })
    );
    document
        .querySelectorAll('[data-bast-close]')
        .forEach((button) => button.addEventListener('click', () => button.closest('dialog')?.close()));
    form?.addEventListener('submit', (event) => {
        if (!rows.some((row) => row.checked)) event.preventDefault();
    });
    window.addEventListener('pageshow', sync);
    sync();
})();
