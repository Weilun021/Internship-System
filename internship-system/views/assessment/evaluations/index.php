<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Evaluations'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Evaluations</h1>
    <div class="evaluation-cohorts">
        <?php foreach ($cohorts as $cohort): ?>
            <a class="dashboard-panel evaluation-cohort-card" href="<?php echo e(route('evaluations.cohort', $cohort)); ?>">
                <h2><?php echo e($cohort->name); ?></h2>
                <p><?php echo e($cohort->starts_on?->format('d M Y').' – '.$cohort->ends_on?->format('d M Y')); ?></p>
                <span class="helper"><?php echo e($cohort->ready_students); ?> ready for evaluation · <?php echo e($cohort->submitted_students); ?> submitted</span>
            </a>
        <?php endforeach; ?>
    </div>
    <?php if ($cohorts->isEmpty()): ?><section class="dashboard-panel"><p>No assigned students in a cohort yet.</p></section><?php endif; ?>
    <?php echo $__viewRenderer->component('page-links', ['records' => $cohorts], ''); ?>
</div>
<?php $__view->stop(); ?>
