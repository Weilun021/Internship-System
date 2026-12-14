<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Resources'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page student-resource-page">
        <h1>Resources</h1>
        <?php echo $__viewRenderer->partial('internship.resources.list', [], get_defined_vars()); ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $resources], ''); ?>
    </div>
<?php $__view->stop(); ?>
