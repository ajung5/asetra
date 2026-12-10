(() => {
    const dialog = document.getElementById('asset-detail-dialog');
    const content = document.getElementById('asset-detail-content');
    if (!dialog || !content || typeof dialog.showModal !== 'function' ||
        typeof fetch !== 'function' || typeof AbortController !== 'function') return;

    let trigger = null;
    let pending = null;

    const detailUrl = (href) => {
        const url = new URL(href, window.location.href);
        url.searchParams.delete('modal');
        url.searchParams.delete('fragment');
        return url;
    };

    const showMessage = (message, href, failed = false) => {
        const status = document.createElement('p');
        status.setAttribute('role', failed ? 'alert' : 'status');
        status.textContent = message;
        const link = document.createElement('a');
        link.className = 'btn mt-3';
        link.href = href;
        link.textContent = 'Buka halaman detail';
        content.replaceChildren(status, link);
    };

    const load = async (href) => {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        const page = detailUrl(href);
        const url = new URL(page);
        url.searchParams.set('modal', '1');
        url.searchParams.set('fragment', '1');
        content.setAttribute('aria-busy', 'true');
        showMessage('Memuat detail aset…', page.href);
        content.scrollTop = 0;
        const timeout = setTimeout(() => request.abort(), 15000);
        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                redirect: 'error',
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Detail tidak tersedia');
            const markup = await response.text();
            if (pending !== request || !dialog.open) return;
            const parsed = new DOMParser().parseFromString(markup, 'text/html');
            const fragment = parsed.querySelector('body > [data-asset-detail-fragment]');
            if (!fragment) throw new Error('Respons detail tidak valid');
            content.replaceChildren(document.importNode(fragment, true));
        } catch (error) {
            if (pending !== request || !dialog.open) return;
            showMessage(request.signal.aborted
                ? 'Pemuatan terlalu lama. Silakan buka halaman detail.'
                : 'Detail aset gagal dimuat. Silakan buka halaman detail.', page.href, true);
        } finally {
            clearTimeout(timeout);
            if (pending === request) {
                pending = null;
                content.setAttribute('aria-busy', 'false');
            }
        }
    };

    const plainClick = (event) => event.button === 0 &&
        !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;

    document.querySelectorAll('a[data-asset-detail]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (!plainClick(event) || new URL(link.href).origin !== window.location.origin) return;
            event.preventDefault();
            trigger = link;
            dialog.showModal();
            load(link.href);
        });
    });

    content.addEventListener('click', (event) => {
        const link = event.target.closest('[data-asset-history-pagination] a[href]');
        if (!link || !trigger || !plainClick(event)) return;
        // Pagination generated behind a TLS proxy may have the wrong scheme.
        // Only reuse its query; always request the original asset on this origin.
        const url = detailUrl(trigger.href);
        url.search = new URL(link.href).search;
        event.preventDefault();
        load(url.href);
    });

    dialog.querySelector('[data-close-detail]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        const request = pending;
        pending = null;
        request?.abort();
        content.replaceChildren();
        content.setAttribute('aria-busy', 'false');
        trigger?.focus();
        trigger = null;
    });
})();
