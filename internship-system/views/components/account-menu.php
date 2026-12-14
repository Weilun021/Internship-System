<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['user'], get_defined_vars()), EXTR_SKIP); ?>
<details class="account-dropdown" data-account-dropdown>
    <summary class="account-menu-toggle">
        <?php echo $__viewRenderer->component('user-avatar', ['user' => $user, 'class' => 'account-avatar'], ''); ?>
        <span>
            My account
        </span>
        <svg class="account-menu-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.5" />
        </svg>
    </summary>
    <div class="account-dropdown-panel">
        <a
            class="account-dropdown-profile"
            href="<?php echo e(route('profile.edit')); ?>"
            aria-label="My account for <?php echo e($user->name); ?>"
            >
            <?php echo $__viewRenderer->component('user-avatar', ['user' => $user, 'class' => 'account-avatar'], ''); ?>
            <span class="account-dropdown-name">
                <?php echo e($user->name); ?>
            </span>
            <svg class="account-menu-chevron" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="m7.5 5 5 5-5 5" stroke="currentColor" stroke-width="1.5" />
            </svg>
        </a>
        <?php if ($user->role === \App\Enums\UserRole::Student): ?>
            <a class="account-dropdown-action" href="<?php echo e(route('saved-searches.index')); ?>">
                <?php echo $__viewRenderer->component('icon', ['name' => 'search'], ''); ?>
                Saved searches
            </a>
            <a class="account-dropdown-action" href="<?php echo e(route('saved-jobs.index')); ?>">
                <?php echo $__viewRenderer->component('icon', ['name' => 'bookmark'], ''); ?>
                Saved jobs
            </a>
            <a class="account-dropdown-action" href="<?php echo e(route('applications.index')); ?>">
                <?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?>
                Job applications
            </a>

        <?php endif; ?>
        <?php if ($user->role !== \App\Enums\UserRole::Admin): ?>
            <a class="account-dropdown-action" href="<?php echo e(route('profile.support')); ?>">
                <?php echo $__viewRenderer->component('icon', ['name' => 'mail'], ''); ?>
                Contact support
            </a>
        <?php endif; ?>
        <a class="account-dropdown-action" href="<?php echo e(route('password.edit')); ?>">
            <?php echo $__viewRenderer->component('icon', ['name' => 'shield'], ''); ?>
            Change password
        </a>
        <form method="post" action="<?php echo e(route('logout')); ?>" class="account-dropdown-logout">
            <?php echo csrf_field(); ?>
            <button type="submit">Sign out</button>
        </form>
    </div>
</details>
