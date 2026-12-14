<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.auth'); ?>

<?php $__view->section('title', 'Sign in'); ?>
<?php $__view->section('heading', 'Sign in'); ?>

<?php $__view->section('form'); ?>
    <form method="post" action="<?php echo e(route('login.store')); ?>" class="stack">
        <?php echo csrf_field(); ?>

        <div>
            <label for="email">Email address <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                placeholder="name@example.com"
                value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>"
                maxlength="254"
                required
                autofocus
                <?php if ($errors->has('email')): ?> aria-invalid="true" <?php endif; ?>
            >
        </div>

        <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'Password', 'autocomplete' => 'current-password'], ''); ?>

        <div class="login-options">
            <label class="checkbox-field" for="remember">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    value="1"
                    <?php echo (old('remember') === '1') ? ' checked' : ''; ?>
                >
                <span>Remember me</span>
            </label>

            <a href="<?php echo e(route('password.request')); ?>">Forgot password?</a>
        </div>

        <button class="button" type="submit">Sign in</button>
    </form>

    <p class="form-foot">
        <a href="<?php echo e(route('register')); ?>">Create an account</a>
    </p>
<?php $__view->stop(); ?>
