document.addEventListener('DOMContentLoaded', () => {
    const input = document.querySelector('[data-asset-photos]');
    if (!input) return;
    const form = input.form;
    const grid = form.querySelector('[data-photo-preview]');
    const error = form.querySelector('[data-photo-feedback]');
    const removals = [...form.querySelectorAll('[name="remove_photos[]"]')];
    let urls = [];
    const render = () => {
        urls.forEach(URL.revokeObjectURL);
        urls = [];
        grid.replaceChildren();
        const files = [...input.files];
        const remaining = removals.filter(box => !box.checked).length;
        let message = '';
        if (files.length + remaining > 3) message = 'Maksimal 3 foto per aset. Tandai foto lama yang akan dihapus atau pilih ulang.';
        if (files.some(file => !['image/jpeg','image/png'].includes(file.type) || !/\.(jpg|jpeg|png)$/i.test(file.name) || file.size > 2 * 1024 * 1024)) {
            message = 'Setiap foto harus JPG/JPEG/PNG dan maksimal 2 MB.';
        }
        input.setCustomValidity(message);
        error.textContent = message;
        if (message) return;
        files.forEach(file => {
            const box = document.createElement('div');
            const img = document.createElement('img');
            const url = URL.createObjectURL(file);
            urls.push(url);
            img.src = url;
            img.alt = 'Preview foto baru';
            const caption = document.createElement('span');
            caption.className = 'text-sm';
            caption.textContent = file.name;
            box.append(img, caption);
            grid.append(box);
        });
    };
    input.addEventListener('change', render);
    removals.forEach(box => box.addEventListener('change', render));
    form.querySelector('[data-clear-photos]').addEventListener('click', () => { input.value = ''; render(); });
    render();
});
