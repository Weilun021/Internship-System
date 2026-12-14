<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Evaluation'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('evaluations.index')], ''); ?>
        <h1>
            <?php echo e($evaluation->placement->student->name); ?> · <?php echo e(ucfirst($evaluation->reviewer_type)); ?> evaluation
        </h1>
        <a class="button button-secondary" href="<?php echo e(route('logbooks.show', $evaluation->placement)); ?>">View internship reports</a>
        <?php echo $__viewRenderer->partial('assessment.evaluations.panel', ['evaluation' => $evaluation, 'criteria' => $criteria], get_defined_vars()); ?>
    </div>
<?php $__view->stop(); ?>

