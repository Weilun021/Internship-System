<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Supervisor dashboard'); ?>
<?php $__view->section('content'); ?>
    <div class="dashboard-heading"><h1>Supervisor dashboard</h1></div>
    <?php echo $__viewRenderer->partial('dashboards.activity', [], get_defined_vars()); ?>
<?php $__view->stop(); ?>
