<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['name', 'download', 'preview' => null, 'showDownloadLabel' => true, 'primaryDownload' => false], get_defined_vars()), EXTR_SKIP); ?>

<span <?php echo e($attributes->class('document-actions')); ?>>
    <?php if ($preview): ?>
        <a class="button button-secondary" href="<?php echo e($preview); ?>" aria-label="View <?php echo e($name); ?>"
            target="_blank" rel="noopener noreferrer"
            data-pdf-preview data-pdf-name="<?php echo e($name); ?>" data-pdf-download="<?php echo e($download); ?>">
            View
        </a>

        <?php echo $__viewRenderer->component('pdf-preview', [], ''); ?>
    <?php endif; ?>
    <a  class="<?php echo e(\App\View\Attributes::classes(['button', 'button-secondary' => ! $primaryDownload])); ?>"
        href="<?php echo e($download); ?>" aria-label="Download <?php echo e($name); ?>" title="Download"
    >
        <?php echo $__viewRenderer->component('icon', ['name' => 'download'], ''); ?>
        <?php if ($showDownloadLabel): ?>
            Download
        <?php endif; ?>
    </a>
</span>
