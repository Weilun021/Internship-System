<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Create supervisor'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page compact-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('admin.supervisors.index')], ''); ?>
    <section class="auth-card" aria-labelledby="form-title">
        <h1 id="form-title">
            Create supervisor
        </h1>
        <form method="post" action="<?php echo e(route('admin.supervisors.store')); ?>" class="stack">
            <?php echo csrf_field(); ?>
            <div>
                <label for="name">
                    Full name
                    <?php echo $__viewRenderer->component('required-mark', [], ''); ?>
                </label>
                <input
                id="name"
                name="name"
                autocomplete="name"
                data-person-name
                pattern="[^\p{N}]+"
                title="Enter the full name without numbers."
                aria-describedby="supervisor-name-help"
                maxlength="120"
                value="<?php echo e(is_string(old('name')) ? old('name') : ''); ?>"
                required
                >
                <p id="supervisor-name-help" class="helper">Enter the full name without numbers.</p>
            </div>
            <div>
                <label for="email">
                    Email address
                    <?php echo $__viewRenderer->component('required-mark', [], ''); ?>
                </label>
                <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                placeholder="name@example.com"
                aria-describedby="supervisor-email-help"
                maxlength="254"
                value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>"
                required
                >
                <p id="supervisor-email-help" class="helper">Use a complete email address, for example name@example.com.</p>
            </div>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'required' => true, 'options' => ['' => 'Select faculty'] + collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($faculty) => [$faculty->value => $faculty->label()])->all()], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'required' => true, 'options' => ['' => 'Select branch'] + collect(\App\Enums\Branch::cases())->mapWithKeys(fn ($branch) => [$branch->value => $branch->label()])->all()], ''); ?>
                <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'Initial password', 'strength' => true], ''); ?>
                <?php echo $__viewRenderer->component('password-field', ['id' => 'password_confirmation', 'label' => 'Confirm password'], ''); ?>
                <p class="helper">
                    Share the initial password privately.
                </p>
                <button class="button" type="submit">
                    Create supervisor
                </button>
            </form>
        </section>
    </div>
<?php $__view->stop(); ?>
