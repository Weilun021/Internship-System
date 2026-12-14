<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['scheme'], get_defined_vars()), EXTR_SKIP); ?>
<?php if ($scheme->status !== 'removed'): ?>
    <form method="post" action="<?php echo e(route('schemes.rubric.remove', $scheme)); ?>"
        data-confirm-action="Remove rubric" data-confirm-tone="danger" data-confirm-dismiss="Keep rubric"
        data-confirm-message="Remove this rubric from active use? Existing evaluations and marks will be kept.">
        <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?>
        <button class="button danger-action" type="submit">Remove rubric</button>
    </form>
<?php endif; ?>
