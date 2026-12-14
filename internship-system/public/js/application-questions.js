/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
(() => {
    for (const editor of document.querySelectorAll('[data-question-editor]')) {
        const rows = editor.querySelector('[data-question-rows]');
        const add = editor.querySelector('[data-add-question]');
        const refresh = () => {
            [...rows.children].forEach((row, index) => {
                row.querySelector('[data-question-number]').textContent = index + 1;
                const remove = row.querySelector('[data-remove-question]');
                remove.hidden = false;
                remove.setAttribute('aria-label', `Remove question ${index + 1}`);
            });
            add.hidden = false;
            add.disabled = rows.children.length >= 5;
        };
        add.addEventListener('click', () => {
            if (rows.children.length >= 5) return;
            const row = rows.firstElementChild.cloneNode(true);
            row.querySelector('input').value = '';
            rows.append(row);
            refresh();
            row.querySelector('input').focus();
        });
        rows.addEventListener('click', event => {
            const remove = event.target.closest('[data-remove-question]');
            if (!remove) return;
            if (rows.children.length === 1) rows.querySelector('input').value = '';
            else remove.closest('.question-row').remove();
            refresh();
        });
        refresh();
    }
})();
