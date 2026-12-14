/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
document.querySelectorAll('.review-application').forEach((panel) => {
    const button = panel.querySelector('[data-offer-toggle]');
    const details = panel.querySelector('.offer-editor');
    if (!button || !details) return;
    button.hidden = false;
    details.querySelector('summary').hidden = true;
    button.setAttribute('aria-expanded', String(details.open));
    button.addEventListener('click', () => {
        details.open = !details.open;
        button.setAttribute('aria-expanded', String(details.open));
        if (details.open) details.querySelector('input:not([type="hidden"]), select')?.focus();
    });
});

document.querySelectorAll('.interview-management').forEach((controls, index) => {
    const editor = controls.querySelector('.interview-editor');
    if (!editor) return;
    const summary = editor.querySelector('summary');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = summary.className;
    button.textContent = summary.textContent;
    editor.id = `interview-editor-${index}`;
    editor.classList.add('is-enhanced');
    summary.hidden = true;
    button.setAttribute('aria-controls', editor.id);
    button.setAttribute('aria-expanded', String(editor.open));
    editor.before(button);
    controls.after(editor);
    button.addEventListener('click', () => {
        editor.open = !editor.open;
        button.setAttribute('aria-expanded', String(editor.open));
        if (editor.open) editor.querySelector('input:not([type="hidden"])')?.focus();
    });
});

document.querySelectorAll('select[name="method"]').forEach((method) => {
    const form = method.form;
    const location = form?.querySelector('[name="location"]');
    const label = location && form.querySelector(`label[for="${location.id}"]`);
    if (!label) return;
    const update = () => {
        label.textContent = method.value === 'Online' ? 'Meeting link' : method.value === 'Phone' ? 'Phone contact' : 'Interview location';
        location.required = method.value !== 'Online';
        location.type = method.value === 'Online' ? 'url' : method.value === 'Phone' ? 'tel' : 'text';
        location.setCustomValidity('');
        if (method.value === 'Phone') {
            location.pattern = '0[0-9]{9,10}';
            location.minLength = 10;
            location.maxLength = 11;
            location.inputMode = 'numeric';
            location.title = 'Enter a phone number starting with 0 and containing 10 or 11 digits only.';
            location.placeholder = '0123456789';
        } else {
            ['pattern', 'minlength', 'inputmode', 'title', 'placeholder'].forEach((attribute) => location.removeAttribute(attribute));
            location.maxLength = 500;
        }
    };
    location.addEventListener('invalid', () => {
        if (method.value === 'Phone' && location.validity.patternMismatch) location.setCustomValidity(location.title);
    });
    location.addEventListener('input', () => location.setCustomValidity(''));
    method.addEventListener('change', update);
    update();
});
