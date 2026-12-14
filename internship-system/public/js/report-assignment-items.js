/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */
document.querySelectorAll('[data-report-items]').forEach((editor) => {
    const list = editor.querySelector('[data-progress-items]');
    const add = editor.querySelector('[data-add-progress]');
    const template = editor.querySelector('[data-progress-item-template]');
    let nextIndex = Math.max(-1, ...Array.from(editor.querySelectorAll('[data-report-item]'), (row) => Number(row.dataset.itemIndex))) + 1;

    const update = () => {
        const rows = [...list.querySelectorAll('[data-report-item]')];
        rows.forEach((row, index) => {
            row.querySelector('legend').textContent = 'Progress report ' + (index + 1);
            const remove = row.querySelector('[data-remove-progress]');
            if (remove) {
                remove.hidden = rows.length === 1;
                remove.onclick = () => { row.remove(); update(); };
            }
        });
        add.disabled = rows.length >= 20;
    };
    add.hidden = false;
    add.addEventListener('click', () => {
        if (add.disabled) return;
        const wrapper = document.createElement('div');
        wrapper.innerHTML = template.innerHTML.replaceAll('__index__', String(nextIndex++));
        const row = wrapper.firstElementChild;
        list.append(row);
        update();
        row.querySelector('input:not([type="hidden"])').focus();
    });
    update();
});
