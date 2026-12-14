/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */
document.querySelectorAll('[data-report-remove-button]').forEach((button) => {
    button.addEventListener('click', () => {
        const row = button.closest('[data-report-saved-file]');
        const removal = row.querySelector('[data-report-remove]');
        removal.disabled = false;
        row.hidden = true;
        const savedList = row.closest('[aria-label="Saved report files"]');
        if (savedList) savedList.hidden = !savedList.querySelector('[data-report-saved-file]:not([hidden])');
        removal.dispatchEvent(new Event('change', { bubbles: true }));
        row.closest('[data-report-upload-section]').querySelector('input[type="file"]').focus();
    });
});
