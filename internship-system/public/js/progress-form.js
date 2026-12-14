/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

document.querySelectorAll('[data-progress-form]').forEach((form) => {
    const kind = form.querySelector('[name="kind"]');

    const updateFields = () => {
        form.querySelectorAll('[data-progress-kind]').forEach((fieldset) => {
            const isSelected = fieldset.dataset.progressKind === kind.value;
            fieldset.hidden = !isSelected;
            fieldset.disabled = !isSelected;

            if (fieldset.dataset.progressKind === 'logbook') {
                fieldset.querySelectorAll('input, textarea').forEach((field) => {
                    field.required = isSelected;
                });
            }
        });
    };

    kind.addEventListener('change', updateFields);
    updateFields();
});
