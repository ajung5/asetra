document.getElementById('bast-asset-search')?.addEventListener('input', function () {
    const query = this.value.trim().toLocaleLowerCase();
    document.querySelectorAll('#bast-additional-list label').forEach(label => {
        label.hidden = !label.textContent.toLocaleLowerCase().includes(query);
        label.style.display = label.hidden ? 'none' : '';
    });
});
