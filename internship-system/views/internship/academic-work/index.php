<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $title); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1><?php echo e($title); ?></h1>
        <?php if ($assignments !== null): ?><a class="button" href="<?php echo e(route('report-assignments.create')); ?>">Create assignment</a><?php endif; ?>
    </header>
    <?php if ($assignments !== null): ?>
        <?php foreach ($assignments as $assignment): ?>
            <section class="dashboard-panel page-actions">
                <div><h2><?php echo e($assignment->title); ?></h2><p><?php echo e($assignment->session?->name); ?></p>
                    <p class="helper"><?php if ($assignment->report_items !== null): ?><?php echo e(count($assignment->report_items)); ?> reports<?php else: ?>Due <?php echo e($assignment->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?><?php endif; ?> · <?php echo e($assignment->recipient_count); ?> students</p>
                </div>
                <a class="button button-secondary" href="<?php echo e(route('report-assignments.show', $assignment)); ?>">View assignment</a>
            </section>
        <?php endforeach; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $assignments], ''); ?>
    <?php endif; ?>
    <?php if ($assignments === null): ?><section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Student</th><th>Company</th><th>Internship period</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($placements as $placement): ?>
                    <tr>
                        <td><?php echo e($placement->student->name); ?></td>
                        <td><?php echo e($placement->company->name); ?></td>
                        <td><?php echo e($placement->starts_on->format('d M Y').' – '.$placement->ends_on->format('d M Y')); ?></td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $placement->lifecycle_status], ''); ?></td>
                        <td><a class="button button-secondary" href="<?php echo e(route($detailRoute, $placement)); ?>"><?php echo e($actionLabel); ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($placements->isEmpty()): ?><tr><td colspan="5">No placements available.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placements], ''); ?>
    </section><?php endif; ?>
</div>
<?php $__view->stop(); ?>
