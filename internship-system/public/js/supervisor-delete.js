/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */
const deleteDialog = document.querySelector('[data-supervisor-dialog]');

if (typeof deleteDialog?.showModal === 'function') {
    const form = deleteDialog.querySelector('[data-delete-form]');
    const name = deleteDialog.querySelector('[data-supervisor-name]');
    let trigger;

    document.querySelectorAll('[data-supervisor-delete]').forEach((link) => {
        link.addEventListener('click', (event) => {
            event.preventDefault();
            trigger = link;
            form.action = link.dataset.supervisorDelete;
            name.textContent = link.dataset.supervisorName;
            deleteDialog.showModal();
        });
    });

    deleteDialog.querySelector('[data-cancel-delete]').addEventListener('click', () => deleteDialog.close());
    deleteDialog.addEventListener('close', () => trigger?.focus());
}
