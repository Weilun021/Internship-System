<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Internship reports'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Internship reports</h1>
    <section class="dashboard-panel table-scroll report-overview">
        <table>
            <thead><tr><th>Student</th><th>Company</th><th>Cohort</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($placements as $placement): ?>
                    <tr>
                        <td><strong><?php echo e($placement->student->name); ?></strong></td>
                        <td><?php echo e($placement->company->name); ?></td>
                        <td><?php echo e($placement->session?->name ?? $placement->training_period); ?></td>
                        <td><a class="button button-compact" href="<?php echo e(route('logbooks.show', $placement)); ?>">View submissions</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($placements->isEmpty()): ?><tr><td colspan="4">No placements to show.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placements], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
