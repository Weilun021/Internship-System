<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.auth'); ?>

<?php $__view->section('title', 'Reset your password'); ?>
<?php $__view->section('heading', 'Forgot your password?'); ?>

<?php $__view->section('form'); ?>
    <form method="post" action="<?php echo e(route('password.email')); ?>" class="stack">
        <?php echo csrf_field(); ?>

        <div>
            <label for="email">Email address <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                placeholder="name@example.com"
                aria-describedby="recovery-email-help"
                value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>"
                maxlength="254"
                required
            >
            <p id="recovery-email-help" class="helper">Use your registered email address, for example name@example.com. Students use name@student.tarc.edu.my.</p>
        </div>

        <button class="button" type="submit">Send reset code</button>
    </form>

    <p class="form-foot"><a class="button button-secondary" href="<?php echo e(route('login')); ?>">Back to sign in</a></p>
<?php $__view->stop(); ?>
