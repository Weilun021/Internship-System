<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Placement'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1><?php echo e($placement->student->name); ?></h1>
        <a class="button button-secondary" href="<?php echo e(route('placements.index')); ?>">Back to placements</a>
    </header>
    <section class="dashboard-panel">
        <h2><?php echo e($placement->company->name); ?></h2>
        <dl class="placement-detail-grid">
            <div><dt>Cohort</dt><dd><?php echo e($placement->training_period); ?></dd></div>
            <div><dt>Status</dt><dd><?php echo $__viewRenderer->component('status-chip', ['status' => $placement->lifecycle_status], ''); ?></dd></div>
            <div><dt>Internship period</dt><dd><?php echo e($placement->starts_on->format('d M Y').' – '.$placement->ends_on->format('d M Y')); ?></dd></div>
            <div><dt>Academic supervisor</dt><dd><?php echo e($placement->supervisor->name); ?></dd></div>
        </dl>
        <?php if (\App\Core\Gate::allows('manage', $placement) && $placement->lifecycle_status === 'confirmed'): ?>
            <form method="post" action="<?php echo e(route('placements.transition', $placement)); ?>" class="placement-transition">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="activate">
                <button class="button" type="submit">Start placement</button>
            </form>
        <?php endif; ?>
    </section>
    <?php if ($application && $application->request_submitted_at): ?>
        <?php echo $__viewRenderer->partial('internship.placements.submission-details', [], get_defined_vars()); ?>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
