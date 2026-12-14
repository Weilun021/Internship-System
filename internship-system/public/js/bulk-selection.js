/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    document.querySelectorAll('[data-bulk-selection]').forEach((form) => {
        const all = form.querySelector('[data-bulk-all]');
        const items = [...form.querySelectorAll('[data-bulk-item]')];
        const count = form.querySelector('[data-bulk-count]');
        const submit = form.querySelector('[data-bulk-submit]');
        const update = () => {
            const selected = items.filter((item) => item.checked).length;
            all.checked = items.length > 0 && selected === items.length;
            all.indeterminate = selected > 0 && selected < items.length;
            all.disabled = items.length === 0;
            submit.disabled = selected === 0;
            count.textContent = items.length === 0 ? 'No results awaiting release on this page.'
                : (selected > 0 ? `${selected} selected` : 'Choose results to release');
        };
        all.addEventListener('change', () => {
            items.forEach((item) => { item.checked = all.checked; });
            update();
        });
        items.forEach((item) => item.addEventListener('change', update));
        update();
    });
})();
