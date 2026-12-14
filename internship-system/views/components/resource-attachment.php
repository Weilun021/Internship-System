<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ extract($__component->defaults(['name', 'extension', 'download', 'preview' => null], get_defined_vars()), EXTR_SKIP); ?>

<li class="attachment-item">
    <span class="file-extension"><?php echo e(strtoupper($extension)); ?></span>
    <strong class="file-identity"><?php echo e($name); ?></strong>
    <?php echo $__viewRenderer->component('document-actions', ['name' => $name, 'download' => $download, 'preview' => $preview, 'showDownloadLabel' => true, 'primaryDownload' => true], ''); ?>
</li>
