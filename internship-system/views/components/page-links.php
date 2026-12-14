<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['records'], get_defined_vars()), EXTR_SKIP); ?>
<?php if ($records->hasPages()): ?>
    <nav class="pagination" aria-label="Pages">
        <?php if ($records->previousPageUrl()): ?><a href="<?php echo e($records->previousPageUrl()); ?>">Previous</a><?php endif; ?>
        <span>Page <?php echo e($records->currentPage()); ?> of <?php echo e($records->lastPage()); ?></span>
        <?php if ($records->nextPageUrl()): ?><a href="<?php echo e($records->nextPageUrl()); ?>">Next</a><?php endif; ?>
    </nav>
<?php endif; ?>
