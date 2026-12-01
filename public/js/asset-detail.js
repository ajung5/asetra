(() => {
    const dialog = document.getElementById('asset-detail-dialog');
    const frame = document.getElementById('asset-detail-frame');
    if (!dialog || !frame || typeof dialog.showModal !== 'function') return;
    let trigger = null;
    document.querySelectorAll('a[data-asset-detail]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            trigger = link;
            const url = new URL(link.href, window.location.href);
            url.searchParams.set('modal', '1');
            frame.src = url.href;
            dialog.showModal();
        });
    });
    dialog.querySelector('[data-close-detail]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        trigger?.focus();
        trigger = null;
    });
})();
