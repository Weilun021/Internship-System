/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
document.querySelectorAll('[data-cohort-period]').forEach((preview) => {
    const select = preview.closest('form')?.querySelector('select[name="training_session_id"]');
    if (!select) return;

    const start = preview.querySelector('[data-cohort-start]');
    const end = preview.querySelector('[data-cohort-end]');
    const update = () => {
        const selected = select.selectedOptions[0];
        start.value = PortalDates.format(selected?.dataset.cohortStart || '');
        end.value = PortalDates.format(selected?.dataset.cohortEnd || '');
    };
    select.addEventListener('change', update);
    update();
});
