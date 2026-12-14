/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */
(() => {
    const cohortForm = document.querySelector('[data-cohort-picker]');
    const assignmentForm = document.querySelector('[data-report-assignment-form]');
    if (!cohortForm || !assignmentForm) return;

    const cohort = cohortForm.querySelector('select[name="cohort"]');
    const audience = assignmentForm.querySelector('select[name="audience"]');
    const recipients = assignmentForm.querySelector('[data-assignment-recipients]');
    const students = assignmentForm.querySelector('[data-assignment-students]');
    const empty = assignmentForm.querySelector('[data-assignment-empty]');
    const publish = assignmentForm.querySelector('[data-assignment-publish]');
    const error = document.querySelector('[data-cohort-error]');
    let sequence = 0;

    function showRecipients() {
        recipients.hidden = audience.value !== 'selected';
    }

    audience.addEventListener('change', showRecipients);
    showRecipients();
    cohort.addEventListener('change', async () => {
        const current = ++sequence;
        publish.disabled = true;
        error.textContent = '';
        assignmentForm.setAttribute('aria-busy', 'true');
        try {
            const url = new URL(cohortForm.action, window.location.href);
            url.searchParams.set('cohort', cohort.value);
            const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Cohort unavailable');
            const result = await response.json();
            if (current !== sequence) return;
            if (result.cohortId !== Number(cohort.value) || !Array.isArray(result.students)
                || !result.students.every(student => Number.isInteger(student.id) && typeof student.label === 'string')) {
                throw new Error('Invalid cohort');
            }
            const rows = result.students.map(student => {
                const label = document.createElement('label');
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.name = 'placement_ids[]';
                checkbox.value = String(student.id);
                label.append(checkbox, document.createTextNode(student.label));
                return label;
            });
            students.replaceChildren(...rows);
            assignmentForm.querySelector('input[name="training_session_id"]').value = String(result.cohortId);
            empty.hidden = result.students.length > 0;
            publish.disabled = result.students.length === 0;
        } catch {
            if (current === sequence) error.textContent = 'Could not load this cohort. Select it again to retry.';
        } finally {
            if (current === sequence) assignmentForm.removeAttribute('aria-busy');
        }
    });
})();
