<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.auth'); ?>

<?php $__view->section('title', 'Choose a new password'); ?>
<?php $__view->section('heading', 'Choose a new password'); ?>

<?php $__view->section('form'); ?>
    <form method="post" action="<?php echo e(route('password.store')); ?>" class="stack">
        <?php echo csrf_field(); ?>

        <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'New password', 'strength' => true], ''); ?>
        <?php echo $__viewRenderer->component('password-field', ['id' => 'password_confirmation', 'label' => 'Confirm new password'], ''); ?>

        <button class="button" type="submit">Reset password</button>
    </form>
<?php $__view->stop(); ?>
