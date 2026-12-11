(() => {
    const container = document.getElementById('bast-draft-upload');
    const input = document.getElementById('bast-draft-pdf');
    const preview = document.getElementById('bast-draft-local-preview');
    if (!container || !input || !preview) return;

    let objectUrl;
    let selection = 0;
    const clearPreview = () => {
        selection++;
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = undefined;
        preview.hidden = true;
        preview.removeAttribute('href');
    };

    const preset = document.getElementById('bast-preset-id');
    const scopeLabel = document.getElementById('bast-preset-scope');
    const sampleLink = document.getElementById('bast-preset-preview');
    const assetChecks = document.querySelectorAll('[name="asset_ids[]"]');
    const notes = document.getElementById('bast-appendix-notes');
    const notesHelp = document.getElementById('bast-appendix-notes-help');
    const updateNotes = () => {
        if (!notes || !notesHelp) return;
        const multi = Array.from(assetChecks).some(item => item.checked);
        const isUpload = document.querySelector('[name="draft_source"]:checked')?.value === 'upload';
        const pdfUpload = isUpload && /\.pdf$/i.test(input.files[0]?.name || '');
        notes.disabled = !multi || pdfUpload;
        notesHelp.textContent = !multi
            ? 'Pilih minimal satu aset tambahan untuk mengisi catatan lampiran.'
            : pdfUpload
                ? 'PDF unggahan tidak diubah oleh Asetra. Isi catatan langsung pada file PDF.'
                : 'Catatan dicetak pada lampiran. Maksimal 1.000 karakter dan 12 baris.';
    };
    const updatePresets = () => {
        updateNotes();
        if (!preset) return;
        const count = 1 + Array.from(assetChecks).filter(item => item.checked).length;
        const scope = count > 1 ? 'multiple' : 'single';
        for (const option of preset.options) {
            const matches = !option.dataset.assetScope || option.dataset.assetScope === scope;
            if (!matches && option.selected) preset.value = '';
            option.disabled = !matches;
            option.hidden = !matches;
        }
        if (scopeLabel) scopeLabel.textContent = count + ' item aset — ' +
            (scope === 'multiple' ? 'preset multi-aset (lampiran)' : 'preset satu aset');
        if (sampleLink) {
            const url = new URL(sampleLink.dataset.url, window.location.href);
            url.searchParams.set('asset_scope', scope);
            if (preset.value) url.searchParams.set('preset_id', preset.value);
            sampleLink.href = url.href;
        }
    };
    for (const check of assetChecks) check.addEventListener('change', updatePresets);
    preset?.addEventListener('change', updatePresets);
    updatePresets();

    const updateSource = () => {
        const isUpload = document.querySelector('[name="draft_source"]:checked')?.value === 'upload';
        const presetSelection = document.getElementById('bast-preset-selection');
        if (presetSelection && preset) {
            presetSelection.hidden = isUpload;
            preset.disabled = isUpload;
        }
        container.hidden = !isUpload;
        input.disabled = !isUpload;
        input.required = isUpload;
        if (!isUpload) {
            input.value = '';
            clearPreview();
        }
        updateNotes();
    };

    for (const option of document.querySelectorAll('[name="draft_source"]')) {
        option.addEventListener('change', updateSource);
    }
    input.addEventListener('change', async () => {
        updateNotes();
        clearPreview();
        const current = selection;
        const file = input.files[0];
        if (!file || !/\.pdf$/i.test(file.name) || file.size > 2 * 1024 * 1024) return;
        try {
            const header = await file.slice(0, 5).text();
            if (current !== selection || header !== '%PDF-') return;
            objectUrl = URL.createObjectURL(new Blob([file], { type: 'application/pdf' }));
            preview.href = objectUrl;
            preview.hidden = false;
        } catch {
            if (current === selection) clearPreview();
        }
    });
    updateSource();
})();
