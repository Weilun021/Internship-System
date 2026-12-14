/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
document.querySelectorAll('[data-faculty-assignment]').forEach((form) => {
    const students = form.querySelector('[data-assignment-student]');
    const supervisors = form.querySelector('[data-assignment-supervisor]');
    const filter = () => {
        const faculty = students.selectedOptions[0]?.dataset.faculty;
        Array.from(supervisors.options).forEach((option) => {
            if (!option.value) return;
            const matches = Boolean(faculty) && option.dataset.faculty === faculty;
            option.disabled = !matches;
            option.hidden = !matches;
        });
        if (supervisors.selectedOptions[0]?.disabled) supervisors.value = '';
    };
    students.addEventListener('change', filter);
    filter();
});
