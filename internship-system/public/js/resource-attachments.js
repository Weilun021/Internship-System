/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */
document.querySelectorAll('[data-resource-attachments]').forEach((attachmentField) => {
    if (typeof DataTransfer !== 'function') return;

    const attachmentLimit = Number(attachmentField.dataset.fileLimit || 3);
    const attachmentMaxMegabytes = Number(attachmentField.dataset.fileMaxMb || 10);
    const attachmentMaxBytes = attachmentMaxMegabytes * 1024 * 1024;

    const input = attachmentField.querySelector('input[type="file"]');
    const list = attachmentField.querySelector('[data-resource-file-list]');
    const count = attachmentField.querySelector('[data-resource-file-count]');
    const error = attachmentField.querySelector('[data-resource-file-error]');
    const rowTemplate = attachmentField.querySelector('[data-resource-file-row]');
    let selectedFiles = Array.from(input.files);
    const savedRemovals = Array.from(attachmentField.closest?.('[data-report-upload-section]')?.querySelectorAll('[data-report-remove]') ?? []);
    const savedCount = () => savedRemovals.filter((removal) => removal.type === 'hidden' ? removal.disabled : !removal.checked).length;
    const previewUrls = new Map();
    const canPreview = attachmentField.hasAttribute?.('data-preview-pdf') && typeof URL !== 'undefined' && typeof URL.createObjectURL === 'function';

    function syncFiles() {
        const transfer = new DataTransfer();
        for (const file of selectedFiles) {
            transfer.items.add(file);
        }
        input.files = transfer.files;
    }

    function renderFiles() {
        list.replaceChildren(...selectedFiles.map((file, index) => {
            const row = rowTemplate.content.cloneNode(true);
            row.querySelector('[data-resource-file-name]').textContent = file.name;
            if (canPreview && /\.pdf$/i.test(file.name)) {
                if (!previewUrls.has(file)) previewUrls.set(file, URL.createObjectURL(file));
                const link = document.createElement('a');
                link.href = previewUrls.get(file);
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = file.name;
                link.setAttribute('data-resource-file-name', '');
                link.dataset.pdfPreview = '';
                link.dataset.pdfName = file.name;
                link.dataset.pdfDownload = link.href;
                row.querySelector('[data-resource-file-name]').replaceWith(link);
            }
            const remove = row.querySelector('button');
            remove.setAttribute('aria-label', 'Remove ' + file.name);
            remove.addEventListener('click', () => {
                if (previewUrls.has(file)) {
                    URL.revokeObjectURL(previewUrls.get(file));
                    previewUrls.delete(file);
                }
                selectedFiles.splice(index, 1);
                syncFiles();
                error.textContent = '';
                renderFiles();
                const nextRow = list.children[Math.min(index, selectedFiles.length - 1)];
                (nextRow?.querySelector('button') ?? input).focus();
            });
            return row;
        }));
        list.hidden = selectedFiles.length === 0;
        count.textContent = (selectedFiles.length + savedCount()) + ' of ' + attachmentLimit + ' files selected';
    }

    function appendFiles() {
        const messages = new Set();
        for (const file of input.files) {
            if (selectedFiles.length + savedCount() >= attachmentLimit) {
                messages.add('Remove a file before adding another.');
                break;
            }
            if (!/\.(pdf|docx)$/i.test(file.name)) {
                messages.add('Choose PDF or DOCX files.');
                continue;
            }
            if (file.size > attachmentMaxBytes) {
                messages.add('Each file must be ' + attachmentMaxMegabytes + ' MB or smaller.');
                continue;
            }
            selectedFiles.push(file);
        }
        syncFiles();
        renderFiles();
        error.textContent = [...messages].join(' ');
    }

    // Leave the native multiple-file input available where FileList assignment is unsupported.
    try {
        syncFiles();
    } catch {
        return;
    }

    input.addEventListener('change', appendFiles);
    for (const checkbox of savedRemovals) {
        checkbox.addEventListener('change', () => {
            renderFiles();
            error.textContent = selectedFiles.length + savedCount() > attachmentLimit ? 'Remove a file before adding another.' : '';
        });
    }
    input.form.addEventListener('reset', () => {
        queueMicrotask(() => {
            selectedFiles = Array.from(input.files);
            error.textContent = '';
            renderFiles();
        });
    });
    renderFiles();
    if (canPreview) window.addEventListener('pagehide', (event) => {
        if (!event.persisted) for (const url of previewUrls.values()) URL.revokeObjectURL(url);
    });
});
