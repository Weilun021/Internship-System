<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Contact support'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page account-support-page">
        <h1>Contact support</h1>
        <section class="dashboard-panel stack">
            <h2>Request help in the portal</h2>
            <p>Send a question or request a correction to your account details. You can follow Admin replies and the request status here.</p>
            <a class="button" href="<?php echo e(route('support.index')); ?>">Support requests</a>
        </section>
        <section class="dashboard-panel stack" aria-label="Help with account details">
            <?php if ($supportEmail): ?>
                <p>Email the portal support team from your registered email address. Include your full name and the account details you want corrected.</p>
                <a
                    class="button"
                    href="<?php echo e($supportLink); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Email support in Gmail (opens in a new tab)"
                >
                    <?php echo $__viewRenderer->component('icon', ['name' => 'mail'], ''); ?>
                    Email support
                </a>
                <p class="muted-text"><?php echo e($supportEmail); ?></p>
            <?php else: ?>
                <p>The portal administrator still needs to set up the support email address.</p>
            <?php endif; ?>
        </section>
    </div>
<?php $__view->stop(); ?>
