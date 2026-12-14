/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */
document.querySelectorAll('[data-evaluation-student-picker]').forEach((form) => {
    form.addEventListener('change', (event) => {
        if (event.target.name === 'placement') form.requestSubmit();
    });
});
