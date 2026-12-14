<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Evaluations · '.$cohort->name); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1><?php echo e($cohort->name); ?></h1>
        <a class="button button-secondary" href="<?php echo e(route('evaluations.index')); ?>">Back to evaluations</a>
    </header>
    <section class="dashboard-panel evaluation-picker-panel">
        <form method="get" action="<?php echo e(route('evaluations.cohort', $cohort)); ?>" class="evaluation-student-picker" data-evaluation-student-picker>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'placement', 'label' => 'Student', 'value' => $placement?->id,
                'bounded' => true, 'required' => true, 'useOld' => false, 'options' => ['' => 'Select student'] + $placements->mapWithKeys(fn ($item) => [
                    $item->id => $item->student->name.' · '.$item->company->name,
                ])->all()], ''); ?>
            <noscript><button class="button" type="submit">View evaluation</button></noscript>
        </form>
        <?php if ($placements->isEmpty()): ?><p class="helper">Students appear here after their required reports are approved.</p><?php endif; ?>
    </section>
    <?php if ($placement): ?>
        <section class="dashboard-panel page-actions evaluation-student-context">
            <div><h2><?php echo e($placement->student->name); ?></h2><p><?php echo e($placement->company->name); ?></p></div>
            <div class="row-actions">
                <a class="button button-secondary" href="<?php echo e(route('logbooks.show', $placement)); ?>">View reports</a>
                <?php if ($evaluation?->exists && $evaluation->status === 'submitted'): ?>
                    <a class="button button-charcoal" href="<?php echo e(route('results.show', $placement)); ?>">Assessment result</a>
                <?php endif; ?>
            </div>
        </section>
        <?php if (! $canScore): ?><div class="alert alert-warning" role="status"><?php echo $placement->result()->exists()
            ? 'This evaluation is finalised and cannot be changed.'
            : ($placement->lifecycle_status === 'confirmed' ? 'Start the placement before evaluating.' : 'This placement or cohort is closed for evaluation changes.'); ?></div><?php endif; ?>
        <?php if ($evaluation): ?>
            <?php echo $__viewRenderer->partial('assessment.evaluations.panel', ['evaluation' => $evaluation, 'criteria' => $criteria, 'canScore' => $canScore], get_defined_vars()); ?>
        <?php else: ?>
            <section class="dashboard-panel"><p>No published rubric for this cohort. Admin must publish the rubric before evaluation.</p></section>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
<?php $__view->push('scripts', true, 'evaluation-student-picker'); ?>
    <script src="<?php echo e(asset('js/evaluation-student-picker.js')); ?>" defer></script>
<?php $__view->stop(); ?>
