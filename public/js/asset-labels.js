(() => {
    'use strict';
    const sheet = document.getElementById('label-sheet');
    const printButton = document.getElementById('label-print');
    const feedback = document.getElementById('label-feedback');
    if (!sheet || !printButton || !feedback) return;
    const compact = sheet.dataset.size === 'compact';
    const labels = Array.from(sheet.querySelectorAll('.asset-label'));
    const tolerance = 0.8;
    const within = (inner, outer) => {
        if (!inner || !outer) return false;
        const a = inner.getBoundingClientRect();
        const b = outer.getBoundingClientRect();
        return (
            a.width > 0 &&
            a.height > 0 &&
            a.top >= b.top - tolerance &&
            a.bottom <= b.bottom + tolerance &&
            a.left >= b.left - tolerance &&
            a.right <= b.right + tolerance &&
            (inner.tagName === 'IMG' ||
                (inner.scrollWidth <= inner.clientWidth + 1 && inner.scrollHeight <= inner.clientHeight + 1))
        );
    };
    const imageProblem = (label) => {
        for (const image of label.querySelectorAll('img')) {
            const name = image.classList.contains('label-crest') ? 'logo OPD' : 'gambar QR';
            if (!image.complete) return name + ' sedang dimuat';
            if (!image.naturalWidth || !image.naturalHeight) return name + ' gagal dimuat';
        }
        return '';
    };
    const compactProblem = (label, card) => {
        const caption = label.querySelector('.compact-caption');
        const qr = label.querySelector('.compact-qr');
        const sn = label.querySelector('.compact-sn');
        if (!caption || !qr || !sn || !sn.textContent.trim()) return 'struktur stiker QR tidak lengkap';
        // Prefer the largest QR and one line. Only reduce QR after trying smaller text.
        // The complete serial is never truncated; QR remains square.
        const insidePadding = (element) => {
            if (!within(element, card)) return false;
            const a = element.getBoundingClientRect();
            const b = card.getBoundingClientRect();
            const padding = window.getComputedStyle(card);
            const rounding = 0.25; // fractional CSS pixel allowance
            return a.top >= b.top + parseFloat(padding.paddingTop) - rounding &&
                a.bottom <= b.bottom - parseFloat(padding.paddingBottom) + rounding &&
                a.left >= b.left + parseFloat(padding.paddingLeft) - rounding &&
                a.right <= b.right - parseFloat(padding.paddingRight) + rounding;
        };
        const fits = () => {
            const lineHeight = parseFloat(window.getComputedStyle(sn).lineHeight);
            return within(card, label) && insidePadding(caption) && insidePadding(qr) &&
                insidePadding(sn) &&
                sn.getBoundingClientRect().height <= 2 * lineHeight + tolerance &&
                caption.getBoundingClientRect().bottom <= qr.getBoundingClientRect().top + tolerance &&
                qr.getBoundingClientRect().bottom <= sn.getBoundingClientRect().top + tolerance;
        };
        for (const wrap of [false, true]) {
            sn.dataset.wrap = wrap ? 'yes' : 'no';
            for (let qrSize = 19; qrSize >= 17.5; qrSize -= 0.5) {
                qr.style.width = qr.style.height = qrSize + 'mm';
                for (let size = 6; size >= 5; size -= 0.25) {
                    sn.style.fontSize = size + 'pt';
                    if (fits()) return '';
                }
            }
        }
        return 'SN atau ruang QR tidak muat (gunakan format resmi)';
    };
    const officialProblem = (label, card) => {
        const head = label.querySelector('.label-head');
        const title = label.querySelector('.label-title-block');
        const headCopy = label.querySelector('.label-head-copy');
        const body = label.querySelector('.label-body');
        const meta = label.querySelector('.label-meta');
        const qr = label.querySelector('.label-qr');
        if (
            !within(head, card) ||
            !within(headCopy, head) ||
            !within(label.querySelector('.label-crest'), head) ||
            !within(label.querySelector('.label-government'), headCopy) ||
            !within(label.querySelector('.label-agency'), headCopy)
        )
            return 'kop atau nama OPD terlalu panjang';
        if (!within(title, card)) return 'judul kartu terlalu panjang';
        if (!within(qr, body) || !within(qr?.querySelector('img'), qr))
            return 'ruang QR tidak muat';
        if (!within(meta, body)) return 'rincian aset terlalu panjang';
        for (const row of meta.querySelectorAll('.meta-row')) {
            const key = row.querySelector('dt');
            const value = row.querySelector('dd');
            if (
                !within(row, meta) ||
                !within(key, row) ||
                !within(value, row) ||
                !within(row.querySelector('.meta-value'), value) ||
                key.getBoundingClientRect().right > value.getBoundingClientRect().left + tolerance
            )
                return 'kolom ' + (key?.textContent || 'rincian') + ' terlalu panjang';
        }
        if (!within(body, card) || !within(card, label)) return 'isi kartu melebihi batas';
        return '';
    };
    const validate = () => {
        const failures = [];
        for (const label of labels) {
            const card = label.querySelector('.label-card');
            let problem = imageProblem(label);
            if (!card) problem = 'struktur kartu tidak lengkap';
            else if (!problem && compact) problem = compactProblem(label, card);
            else if (!problem) {
                // Reset on every measurement (screen/print/font/resize), then fit
                // text progressively without changing the card or QR dimensions.
                for (const density of ['normal', 'medium', 'dense']) {
                    label.dataset.density = density;
                    problem = officialProblem(label, card);
                    if (!problem) break;
                }
            }
            label.dataset.checked = problem ? 'no' : 'yes';
            if (problem) {
                label.dataset.fitProblem = problem;
                failures.push((label.dataset.inventory || 'Aset') + ': ' + problem);
            } else delete label.dataset.fitProblem;
        }
        feedback.dataset.error = failures.length ? 'yes' : 'no';
        feedback.textContent = failures.length
            ? `${failures.length} dari ${labels.length} kartu belum siap: ${failures.slice(0, 4).join('; ')}${failures.length > 4 ? '; dan lainnya' : ''}. Pencetakan diblokir.`
            : `${labels.length} kartu inventaris siap dicetak pada ukuran ${compact ? '25 × 25 mm' : '70 × 40 mm'}.`;
        printButton.disabled = failures.length > 0 || labels.length === 0;
        return !printButton.disabled;
    };
    printButton.addEventListener('click', () => {
        if (validate()) window.print();
    });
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
