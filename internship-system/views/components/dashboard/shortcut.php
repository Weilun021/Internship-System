<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['href', 'icon'], get_defined_vars()), EXTR_SKIP); ?>

<a class="shortcut-card" href="<?php echo e($href); ?>">
    <span class="statistic-icon"><?php echo $__viewRenderer->component('icon', ['name' => $icon], ''); ?></span>
    <span><?php echo e($slot); ?></span>
    <?php echo $__viewRenderer->component('icon', ['name' => 'arrow', 'class' => 'shortcut-arrow'], ''); ?>
</a>
