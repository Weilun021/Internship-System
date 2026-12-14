/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
document.querySelectorAll('[data-batch-assignment]').forEach((form) => {
    const supervisor = form.querySelector('[data-batch-supervisor]');
    const rows = [...form.querySelectorAll('[data-batch-student]')];
    const empty = form.querySelector('[data-no-matching-students]');
    function update() {
        const selected = supervisor.selectedOptions[0];
        for (const row of rows) {
            const matches = !selected?.value || (row.dataset.faculty === selected.dataset.faculty
                && row.dataset.branch === selected.dataset.branch);
            row.hidden = !matches;
            const checkbox = row.querySelector('input');
            checkbox.disabled = !matches;
            if (!matches) checkbox.checked = false;
        }
        empty.hidden = !selected?.value || rows.length === 0 || rows.some((row) => !row.hidden);
    }
    supervisor.addEventListener('change', update);
    update();
});
