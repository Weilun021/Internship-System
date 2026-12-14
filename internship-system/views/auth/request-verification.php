<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.auth'); ?>

<?php $__view->section('title', 'Verify your email'); ?>
<?php $__view->section('heading', 'Verify your email'); ?>

<?php $__view->section('form'); ?>
    <form method="post" action="<?php echo e(route('verification.send')); ?>" class="stack">
        <?php echo csrf_field(); ?>
        <div>
            <label for="email">Email address <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                placeholder="name@example.com"
                aria-describedby="verification-email-help"
                maxlength="254"
                value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>"
                required
            >
            <p id="verification-email-help" class="helper">Use the email address you registered with. Students use name@student.tarc.edu.my.</p>
        </div>
        <button class="button" type="submit">Send verification code</button>
    </form>
    <p class="form-foot"><a class="button button-secondary" href="<?php echo e(route('login')); ?>">Back to sign in</a></p>
<?php $__view->stop(); ?>
