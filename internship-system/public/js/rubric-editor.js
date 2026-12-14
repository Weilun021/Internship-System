/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */
document.querySelectorAll('[data-rubric-editor]').forEach((form) => {
    const list = form.querySelector('[data-criteria]');
    const template = form.querySelector('[data-criterion-template]');
    const add = form.querySelector('[data-add-criterion]');
    const total = form.querySelector('[data-rubric-total]');
    const publish = form.querySelector('[value="publish"]');
    const error = form.querySelector('[data-rubric-error]');
    let state = { count: 0, named: 0, marks: 0 };

    function refresh() {
        const rows = [...list.children];
        let marks = 0;
        let namedCriteria = 0;
        rows.forEach((row, index) => {
            row.querySelector('[data-criterion-title]').textContent = 'Criterion ' + (index + 1);
            row.querySelector('[data-criterion-actions]').hidden = false;
            row.querySelector('[data-move="-1"]').disabled = index === 0;
            row.querySelector('[data-move="1"]').disabled = index === rows.length - 1;
            row.querySelectorAll('[data-key]').forEach((field) => {
                const key = field.dataset.key;
                field.name = 'criteria[' + index + '][' + key + ']';
                field.id = 'rubric-' + index + '-' + key;
                row.querySelector('[data-label="' + key + '"]').htmlFor = field.id;
                if (key === 'maximum_score') marks += Number(field.value) || 0;
                if (key === 'label' && field.value.trim()) namedCriteria++;
            });
        });
        total.textContent = marks + ' / 100 marks';
        total.dataset.complete = String(marks === 100);
        state = { count: rows.length, named: namedCriteria, marks };
        publish.disabled = false;
        error.hidden = true;
        error.textContent = '';
        add.disabled = rows.length >= 50;
    }

    function canPublish() {
        refresh();
        const message = state.count === 0 || state.named === 0
            ? 'Add at least one criterion before publishing the rubric.'
            : (state.named < state.count
                ? 'Enter a name for every criterion before publishing the rubric.'
                : (state.marks !== 100
                    ? `Criterion marks must total 100 before publishing. Current total: ${state.marks}.`
                    : ''));
        if (!message) return true;
        error.textContent = message;
        error.hidden = false;
        error.focus();
        return false;
    }

    publish.addEventListener('click', (event) => {
        if (!canPublish()) event.preventDefault();
    });
    form.addEventListener('submit', (event) => {
        if (event.submitter === publish && !canPublish()) event.preventDefault();
    });

    add.hidden = false;
    add.addEventListener('click', () => {
        if (add.disabled) return;
        list.append(template.content.cloneNode(true));
        refresh();
        list.lastElementChild.querySelector('input').focus();
    });
    list.addEventListener('input', refresh);
    list.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const row = button?.closest('[data-criterion]');
        if (!row) return;
        if (button.hasAttribute('data-remove-criterion')) {
            const sibling = row.nextElementSibling ?? row.previousElementSibling;
            row.remove();
            refresh();
            (sibling?.querySelector('input') ?? add).focus();
            return;
        }
        const previous = row.previousElementSibling;
        const next = row.nextElementSibling;
        if (button.dataset.move === '-1' && previous) previous.before(row);
        if (button.dataset.move === '1' && next) next.after(row);
        refresh();
        (button.disabled ? row.querySelector('input') : button).focus();
    });
    refresh();
});
