<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */ $__view->extend('layouts.app'); ?>

<?php $__view->section('title', 'Contact support'); ?>
<?php $__view->section('body-class', 'code-verification-page'); ?>

<?php $__view->section('content'); ?>
    <section class="code-verification-card support-contact-card" aria-labelledby="form-title">
        <p class="code-verification-brand">TAR UMT ACCOUNT</p>
        <h1 id="form-title">Contact support</h1>
        <p class="notice">
            <?php if ($supportEmail): ?>
                Contact <strong><?php echo e($supportEmail); ?></strong> for more support.
            <?php else: ?>
                The support email address has not been configured.
            <?php endif; ?>
        </p>
        <a class="button" href="<?php echo e(route('login')); ?>">Back to sign in</a>
    </section>
<?php $__view->stop(); ?>
