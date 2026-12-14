/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
(() => {
    if (typeof HTMLDialogElement === 'undefined') return;
    const dialog = document.createElement('dialog');
    dialog.className = 'confirmation-dialog';
    dialog.setAttribute('aria-labelledby', 'action-confirm-title');
    dialog.innerHTML = `
        <h2 id="action-confirm-title"></h2>
        <p data-confirm-description></p>
        <div class="row-actions">
            <button type="button" class="button button-secondary" data-confirm-dismiss>Keep interview</button>
            <button type="button" class="button" data-confirm-submit></button>
        </div>
    `;
    document.body.append(dialog);
    let pending;
    let approved;
    let opener;
    document.querySelectorAll('form[data-confirm-action]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (approved === form) {
                approved = null;
                return;
            }
            event.preventDefault();
            pending = form;
            opener = event.submitter;
            dialog.querySelector('h2').textContent = form.dataset.confirmAction + '?';
            dialog.querySelector('[data-confirm-description]').textContent = form.dataset.confirmMessage;
            dialog.querySelector('[data-confirm-submit]').textContent = form.dataset.confirmAction;
            dialog.querySelector('[data-confirm-submit]').classList.toggle('danger-action', form.dataset.confirmTone === 'danger');
            dialog.querySelector('[data-confirm-dismiss]').textContent = form.dataset.confirmDismiss
                || (form.dataset.confirmAction === 'Cancel interview' ? 'Keep interview' : 'Go back');
            dialog.showModal();
            dialog.querySelector('[data-confirm-dismiss]').focus();
        });
    });
    dialog.querySelector('[data-confirm-dismiss]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-confirm-submit]').addEventListener('click', () => {
        const form = pending;
        const submitter = opener;
        dialog.close();
        approved = form;
        if (submitter?.form === form) form.requestSubmit(submitter);
        else form.requestSubmit();
    });
    dialog.addEventListener('close', () => {
        if (!dialog.open) {
            pending = null;
            opener?.focus();
        }
    });
})();
