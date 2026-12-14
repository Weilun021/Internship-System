<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>

<?php $__view->section('title', 'Change password'); ?>

<?php $__view->section('content'); ?>
    <div class="password-page<?php if ($awaitingCode): ?> password-code-page<?php endif; ?>">
        <header class="password-page-heading">
            <?php if ($awaitingCode): ?><p class="password-page-eyebrow">Account security</p><?php endif; ?>
            <h1>Change password</h1>
            <p>Verify your email, then set a new password. Your current password stays active until the update succeeds.</p>
        </header>

        <section class="dashboard-panel password-panel" aria-labelledby="password-step-title">
            <?php if ($emailVerified): ?>
                <h2 id="password-step-title">Set your new password</h2>
                <p class="password-step-description">Your email is verified. Enter your current password and choose a different new password.</p>
                <form id="password-update-form" method="post" action="<?php echo e(route('password.update')); ?>" class="stack password-fields">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <?php echo $__viewRenderer->component('password-field', ['id' => 'current_password', 'label' => 'Current password', 'autocomplete' => 'current-password'], ''); ?>
                    <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'New password', 'strength' => true], ''); ?>
                    <?php echo $__viewRenderer->component('password-field', ['id' => 'password_confirmation', 'label' => 'Confirm new password'], ''); ?>
                </form>
            <?php elseif ($awaitingCode): ?>
                <h2 id="password-step-title">Enter your verification code</h2>
                <p id="code-help" class="password-step-description">Enter the six-digit code. It expires after 10 minutes and allows up to five incorrect attempts.</p>
                <div class="password-code-notice" role="status"><?php echo e(session('status') ?: 'A verification code was sent to '.$email.'.'); ?></div>
                <form id="password-code-form" method="post" action="<?php echo e(route('password.change.verify')); ?>" class="stack password-fields">
                    <?php echo csrf_field(); ?>
                    <div>
                        <label for="code">Verification code <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                        <input class="code-input" id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code"
                            pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus aria-describedby="code-help"
                            <?php if ($errors->has('code')): ?> aria-invalid="true" <?php endif; ?>>
                    </div>
                </form>
            <?php else: ?>
                <h2 id="password-step-title">Verify your email</h2>
                <p class="password-step-description">We will send a verification code to <strong><?php echo e($email); ?></strong>.</p>
            <?php endif; ?>

            <div class="password-actions">
                <?php if ($emailVerified): ?>
                    <button class="button" type="submit" form="password-update-form">Update password</button>
                <?php elseif ($awaitingCode): ?>
                    <button class="button" type="submit" form="password-code-form">Verify code</button>
                    <form method="post" action="<?php echo e(route('password.change.resend')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="button button-secondary" type="submit">Send a new code</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?php echo e(route('password.change.code')); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="button" type="submit">Send verification code</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?php echo e(route('password.change.cancel')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="button button-secondary" type="submit">Cancel</button>
                </form>
            </div>
        </section>
    </div>
<?php $__view->stop(); ?>
