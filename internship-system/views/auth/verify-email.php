<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.email-code'); ?>

<?php $__view->section('title', 'Verify your email'); ?>

<?php $__view->section('form'); ?>
    <?php echo $__viewRenderer->component('email-code-form', ['verifyRoute' => 'verification.verify', 'resendRoute' => 'verification.resend'], ''); ?>
<?php $__view->stop(); ?>
