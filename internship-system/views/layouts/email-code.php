<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ $__view->extend('layouts.app'); ?>

<?php $__view->section('body-class', 'code-verification-page'); ?>

<?php $__view->section('content'); ?>
    <section class="code-verification-card" aria-labelledby="form-title">
        <p class="code-verification-brand">TAR UMT ACCOUNT</p>
        <h1 id="form-title">Verify your email</h1>
        <p id="code-help" class="code-verification-intro">Enter the six-digit code sent to your registered email. It expires after 10 minutes and allows up to five incorrect attempts.</p>

        <?php echo $__viewRenderer->partial('partials.messages', [], get_defined_vars()); ?>
        <?php echo $__view->yield('form'); ?>
    </section>
<?php $__view->stop(); ?>
