/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */
const pdfDialog = document.querySelector('[data-pdf-dialog]');

if (typeof pdfDialog?.showModal === 'function') {
    const title = pdfDialog.querySelector('[data-pdf-title]');
    const frame = pdfDialog.querySelector('[data-pdf-frame]');
    const download = pdfDialog.querySelector('[data-pdf-download-link]');
    let opener;

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('[data-pdf-preview]');
        if (!link || pdfDialog.open) {
            return;
        }

        const fileUrl = new URL(link.dataset.pdfDownload, window.location.href);
        if (fileUrl.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();
        opener = link;
        title.textContent = link.dataset.pdfName;
        frame.title = title.textContent;
        download.href = fileUrl.href;
        if (fileUrl.protocol === 'blob:') download.download = link.dataset.pdfName;
        else fileUrl.searchParams.set('preview', '1');
        frame.src = fileUrl.href;
        pdfDialog.showModal();
    });

    pdfDialog.addEventListener('close', () => {
        frame.removeAttribute('src');
        download.removeAttribute('href');
        download.removeAttribute('download');
        opener?.focus({ preventScroll: true });
        opener = null;
    });
}
