<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['href'], get_defined_vars()), EXTR_SKIP); ?>

<div class="page-back">
    <a class="button button-secondary" href="<?php echo e($href); ?>">
        <?php echo $__viewRenderer->component('icon', ['name' => 'arrow-left'], ''); ?> Back
    </a>
</div>
