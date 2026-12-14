<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ $__view->extend('layouts.app'); ?>

<?php $__view->section('content'); ?>
    <section class="auth-card" aria-labelledby="form-title">
        <h1 id="form-title"><?php echo $__view->yield('heading'); ?></h1>

        <?php echo $__viewRenderer->partial('partials.messages', [], get_defined_vars()); ?>

        <?php echo $__view->yield('form'); ?>
    </section>
<?php $__view->stop(); ?>
