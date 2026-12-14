<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['name' => 'attachments', 'id' => 'support-attachments', 'maxMb' => 10, 'required' => false, 'limit' => 3, 'label' => 'Attachments', 'compact' => false, 'previewPdf' => false, 'savedFiles' => [], 'savedSubmission' => null], get_defined_vars()), EXTR_SKIP); ?>
<div class="workflow-field resource-upload-field" data-resource-attachments data-file-limit="<?php echo e($limit); ?>" data-file-max-mb="<?php echo e($maxMb); ?>" <?php echo $previewPdf ? 'data-preview-pdf' : ''; ?>>
    <label for="<?php echo e($id); ?>" <?php echo $compact ? 'class="visually-hidden"' : ''; ?>><?php echo e($label); ?> <?php if ($required): ?><?php echo $__viewRenderer->component('required-mark', [], ''); ?><?php endif; ?></label>
    <input id="<?php echo e($id); ?>" type="file" name="<?php echo e($name); ?>[]" accept=".pdf,.docx" multiple
        <?php echo $required ? 'required' : ''; ?> aria-describedby="<?php echo e($id); ?>-help">
    <p class="helper" id="<?php echo e($id); ?>-help"><?php if (! $compact): ?>Up to <?php echo e($limit); ?> files · <?php endif; ?>PDF or DOCX · <?php echo e($maxMb); ?> MB per file</p>
    <?php if ($savedSubmission && count($savedFiles)): ?>
        <ul class="resource-upload-list report-saved-file-list" aria-label="Saved report files">
            <?php foreach ($savedFiles as $file): ?>
                <?php $removed = in_array($file->id, (array) old('remove_attachment_ids', [])); ?>
                <li data-report-saved-file <?php echo $removed ? 'hidden' : ''; ?>>
                    <?php if (str_ends_with(strtolower($file->document_path), '.pdf')): ?>
                        <a href="<?php echo e(route('submissions.attachment', [$savedSubmission, $file, 'view' => 1, 'from' => 'edit'])); ?>"
                            target="_blank" rel="noopener noreferrer" data-resource-file-name
                            data-pdf-preview data-pdf-name="<?php echo e($file->original_name); ?>"
                            data-pdf-download="<?php echo e(route('submissions.attachment', [$savedSubmission, $file])); ?>"><?php echo e($file->original_name); ?></a>
                    <?php else: ?><span data-resource-file-name><?php echo e($file->original_name); ?></span><?php endif; ?>
                    <input type="hidden" name="remove_attachment_ids[]" data-report-remove value="<?php echo e($file->id); ?>" <?php echo $removed ? '' : 'disabled'; ?>>
                    <button class="button button-secondary resource-remove-file" type="button" data-report-remove-button aria-label="Remove <?php echo e($file->original_name); ?>"><span aria-hidden="true">×</span></button>
                    <noscript><label><input type="checkbox" name="remove_attachment_ids[]" value="<?php echo e($file->id); ?>"> Remove file</label></noscript>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <ul class="resource-upload-list" aria-label="Selected attachments" data-resource-file-list hidden></ul>
    <p class="helper" role="status" data-resource-file-count></p>
    <p class="helper resource-upload-error" role="alert" data-resource-file-error></p>
    <template data-resource-file-row>
        <li>
            <span data-resource-file-name></span>
            <button class="button button-secondary resource-remove-file" type="button">
                <span aria-hidden="true">×</span>
            </button>
        </li>
    </template>
</div>
<?php $__view->push('scripts', true, 'attachment-picker'); ?>
    <script src="<?php echo e(asset('js/resource-attachments.js').'?v='.filemtime(public_path('js/resource-attachments.js'))); ?>" defer></script>
<?php $__view->stop(); ?>
<?php if ($previewPdf): ?>
    <?php echo $__viewRenderer->component('pdf-preview', [], ''); ?>
<?php endif; ?>

