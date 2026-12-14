<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['name', 'download', 'preview' => null], get_defined_vars()), EXTR_SKIP); ?>
<?php $fileType = $preview ? 'PDF' : (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'docx' ? 'DOCX' : 'File'); ?>
<div class="document-entry document-card">
    <span class="file-extension"><?php echo e($fileType); ?></span>
    <div class="file-identity">
        <strong><?php echo e($name); ?></strong>
        <span class="document-file-type"><?php echo e($fileType === 'File' ? 'Attachment' : $fileType.' document'); ?></span>
    </div>
    <?php echo $__viewRenderer->component('document-actions', ['name' => $name, 'download' => $download, 'preview' => $preview], ''); ?>
</div>
