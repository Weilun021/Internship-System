<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['status', 'label' => null], get_defined_vars()), EXTR_SKIP); ?>
<span <?php echo e($attributes->class('status-chip')); ?> data-tone="<?php echo e(\App\Support\StatusTone::for($status)); ?>"><?php echo e($label ?? ucfirst(str_replace('_', ' ', $status))); ?></span>
