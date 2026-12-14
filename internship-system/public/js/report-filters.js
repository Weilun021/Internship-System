/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */
document.querySelectorAll('[data-report-filters]').forEach((form) => {
    const type = form.querySelector('[name="type"]');
    const status = form.querySelector('[name="status"]');
    const cohort = form.querySelector('[name="session"]');
    function updateCohort() {
        cohort.disabled = type.value === 'opportunities';
        cohort.closest('.workflow-field').hidden = cohort.disabled;
    }
    updateCohort();
    const options = JSON.parse(form.dataset.statusOptions);

    type.addEventListener('change', () => {
        updateCohort();
        status.replaceChildren(new Option('All statuses', ''));
        Object.entries(options[type.value] ?? {}).forEach(([value, label]) => {
            status.add(new Option(label, value));
        });
    });
});
