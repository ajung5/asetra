(() => {
    'use strict';
    const sheet = document.getElementById('label-sheet');
    const printButton = document.getElementById('label-print');
    const feedback = document.getElementById('label-feedback');
    if (!sheet || !printButton || !feedback) return;
    const compact = sheet.dataset.size === 'compact';
    const labels = Array.from(sheet.querySelectorAll('.asset-label'));
    const within = (inner, outer) => {
        const a = inner.getBoundingClientRect();
        const b = outer.getBoundingClientRect();
        const tolerance = 0.6;
        return a.top >= b.top - tolerance && a.bottom <= b.bottom + tolerance &&
            a.left >= b.left - tolerance && a.right <= b.right + tolerance &&
            inner.scrollWidth <= inner.clientWidth + 1 && inner.scrollHeight <= inner.clientHeight + 1;
    };
    const validate = () => {
        let invalid = 0;
        for (const label of labels) {
            const card = label.querySelector('.label-card');
            if (compact) {
                const caption = label.querySelector('.compact-caption');
                const qr = label.querySelector('.compact-qr');
                const id = label.querySelector('.compact-id');
                if (id) {
                    // Keep the complete unique ID; never truncate it to fit.
                    for (let size = 6; size >= 5; size -= 0.25) {
                        id.style.fontSize = size + 'pt';
                        if (id.scrollWidth <= id.clientWidth + 1) break;
                    }
                }
                const valid = !!(card && caption && qr && id && id.textContent.trim() &&
                    qr.complete && qr.naturalWidth > 0 &&
                    within(card, label) && within(caption, card) && within(qr, card) && within(id, card) &&
                    caption.getBoundingClientRect().bottom <= qr.getBoundingClientRect().top + 0.6 &&
                    qr.getBoundingClientRect().bottom <= id.getBoundingClientRect().top + 0.6);
                label.dataset.checked = valid ? 'yes' : 'no';
                if (!valid) invalid++;
                continue;
            }
            const head = label.querySelector('.label-head');
            const title = label.querySelector('.label-title-block');
            const headCopy = label.querySelector('.label-head-copy');
            const body = label.querySelector('.label-body');
            const meta = label.querySelector('.label-meta');
            const qr = label.querySelector('.label-qr');
            const images = Array.from(label.querySelectorAll('img'));
            const valid = images.every(img => img.complete && img.naturalWidth > 0) &&
                within(head, card) && within(title, card) && within(body, card) &&
                within(meta, body) && within(qr, body) && within(headCopy, head) &&
                Array.from(meta.querySelectorAll('.meta-row')).every(row =>
                    within(row.querySelector('dt'), row) && within(row.querySelector('dd'), row) &&
                    within(row.querySelector('.meta-value'), row.querySelector('dd')) &&
                    row.querySelector('dt').getBoundingClientRect().right <= row.querySelector('dd').getBoundingClientRect().left + 0.6);
            label.dataset.checked = valid ? 'yes' : 'no';
            if (!valid) invalid++;
        }
        feedback.dataset.error = invalid ? 'yes' : 'no';
        feedback.textContent = invalid
            ? `${invalid} dari ${labels.length} kartu tidak muat atau gambar belum tersedia. ${compact ? "Jika ID terlalu panjang, gunakan format resmi 70 × 40 mm. " : ""}Periksa data aset. Pencetakan diblokir.`
            : `${labels.length} kartu inventaris siap dicetak pada ukuran ${compact ? '25 × 25 mm' : '70 × 40 mm'}.`;
        printButton.disabled = invalid > 0 || labels.length === 0;
        return !printButton.disabled;
    };
    printButton.addEventListener('click', () => { if (validate()) window.print(); });
    window.addEventListener('beforeprint', validate);
    window.addEventListener('afterprint', validate);
    window.addEventListener('resize', validate);
    for (const image of sheet.querySelectorAll('img')) {
        image.addEventListener('load', validate);
        image.addEventListener('error', validate);
    }
    window.addEventListener('load', validate);
    if (document.fonts) document.fonts.ready.then(validate);
    validate();
})();
