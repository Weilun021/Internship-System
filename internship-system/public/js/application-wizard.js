/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
(() => {
    const panel = document.querySelector('[data-application-wizard]');
    if (!panel || typeof HTMLDialogElement === 'undefined') return;

    const form = panel.querySelector('[data-application-form]');
    const next = panel.querySelector('[data-apply-next]');
    const back = panel.querySelector('[data-apply-back]');
    const submit = panel.querySelector('[data-apply-submit]');
    const dialog = document.createElement('dialog');
    dialog.className = 'application-dialog';
    dialog.setAttribute('aria-labelledby', 'apply-title');
    document.body.append(dialog);
    dialog.append(panel);
    panel.classList.add('is-enhanced');
    panel.querySelector('[data-apply-feedback]').hidden = false;
    panel.querySelector('[data-apply-close]').hidden = false;
    next.hidden = false;
    let step = 1;
    let launcher = null;

    const selected = () => form.querySelector('[name="student_resume_id"]:checked');
    const showStep = (value) => {
        step = value;
        panel.querySelectorAll('[data-apply-step]').forEach((section) => {
            section.hidden = Number(section.dataset.applyStep) !== step;
        });
        panel.querySelector('[data-resume-upload]').hidden = step !== 1;
        panel.querySelectorAll('[data-step-label]').forEach((label) => {
            if (Number(label.dataset.stepLabel) === step) label.setAttribute('aria-current', 'step');
            else label.removeAttribute('aria-current');
        });
        back.hidden = step === 1;
        next.hidden = step !== 1;
        submit.hidden = step !== 2;
        if (step === 2) {
            const choice = selected();
            panel.querySelector('[data-selected-resume]').hidden = false;
            panel.querySelector('[data-selected-resume-name]').textContent = choice
                ? choice.closest('.resume-file').querySelector('label').textContent.trim() : '';
            const answer = form.querySelector('[name="application_answer"], [name="application_answers[]"]');
            (answer || submit).focus();
        }
    };
    const advance = () => {
        const radio = selected() || form.querySelector('[name="student_resume_id"]');
        if (!radio) {
            panel.querySelector('input[type="file"]').focus();
            return;
        }
        if (!radio.reportValidity()) return;
        showStep(2);
    };
    next.addEventListener('click', advance);
    back.addEventListener('click', () => { showStep(1); next.focus(); });
    panel.querySelector('[data-apply-close]').addEventListener('click', () => {
        dialog.close();
        launcher?.focus();
    });
    dialog.addEventListener('close', () => launcher?.focus());
    document.querySelectorAll('[data-apply-open]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (new URL(link.href).pathname !== location.pathname) return;
            event.preventDefault();
            launcher = link;
            if (!dialog.open) dialog.showModal();
        });
    });
    // Moving between steps must not submit the application.
    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        if (step === 1) {
            event.preventDefault();
            advance();
        } else if (!selected()) {
            event.preventDefault();
            showStep(1);
            advance();
        } else if (!form.reportValidity()) {
            event.preventDefault();
        } else {
            submit.disabled = true;
            submit.textContent = 'Submitting…';
        }
    });
    showStep(1);
    if (location.hash === '#apply' || panel.dataset.reopen === 'true') dialog.showModal();
})();
