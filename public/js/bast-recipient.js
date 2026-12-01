(() => {
    const opd = document.getElementById('holder-opd');
    const user = document.getElementById('holder-user');
    if (!opd || !user) return;
    const sync = () => {
        const selected = user.selectedOptions[0];
        if (selected && selected.dataset.opd && selected.dataset.opd !== opd.value) user.value = '';
        user.querySelectorAll('optgroup[data-opd]').forEach((group) => {
            const show = group.dataset.opd === opd.value;
            group.hidden = !show;
            group.disabled = !show;
            Array.from(group.children).forEach((option) => {
                option.disabled = !show;
                option.hidden = !show;
            });
        });
        if (user.selectedOptions[0]?.disabled) user.value = '';
        const candidates = Array.from(user.options).filter((option) => option.value && !option.disabled);
        if (!user.value && candidates.length === 1) candidates[0].selected = true;
    };
    opd.addEventListener('change', sync);
    sync();
})();
