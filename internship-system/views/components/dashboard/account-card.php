<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['user'], get_defined_vars()), EXTR_SKIP); ?>

<section class="dashboard-panel account-panel">
    <div class="panel-title">
        <h2>Your account</h2>
        <?php echo $__viewRenderer->component('icon', ['name' => 'user'], ''); ?>
    </div>
    <dl class="account-details">
        <div>
            <dt>Name</dt>
            <dd><?php echo e($user->name); ?></dd>
        </div>
        <div>
            <dt>Email</dt>
            <dd><?php echo e($user->email); ?></dd>
        </div>
        <div>
            <dt>Phone</dt>
            <dd><?php echo e($user->phone_number ?: 'Not provided'); ?></dd>
        </div>
        <div>
            <dt>Account status</dt>
            <dd>
                <span class="status-badge status-active"><?php echo e(ucfirst($user->status->value)); ?></span>
            </dd>
        </div>
    </dl>
    <a class="dashboard-text-link" href="<?php echo e(route('profile.edit')); ?>">
        Edit account <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?>
    </a>
</section>
