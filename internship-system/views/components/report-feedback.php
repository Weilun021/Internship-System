<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ extract($__component->defaults(['review'], get_defined_vars()), EXTR_SKIP); ?>
<section class="report-feedback" aria-label="Supervisor feedback">
    <header class="page-actions">
        <h3>Supervisor feedback</h3>
        <?php echo $__viewRenderer->component('status-chip', ['status' => $review->decision], ''); ?>
    </header>
    <p class="helper"><?php echo e($review->reviewer->name); ?><?php if ($review->created_at): ?> · <?php echo e($review->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?><?php endif; ?></p>
    <p class="preserve-lines"><?php echo e($review->feedback); ?></p>
</section>
