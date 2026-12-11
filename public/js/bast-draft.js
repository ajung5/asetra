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

    const updateSource = () => {
        const isUpload = document.querySelector('[name="draft_source"]:checked')?.value === 'upload';
        const presetSelection = document.getElementById('bast-preset-selection');
        const preset = document.getElementById('bast-preset-id');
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
    };

    for (const option of document.querySelectorAll('[name="draft_source"]')) {
        option.addEventListener('change', updateSource);
    }
    input.addEventListener('change', async () => {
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
