<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $assignment->title); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1><?php echo e($assignment->title); ?></h1>
        <div class="row-actions">
            <a class="button button-secondary" href="<?php echo e(route('schedules.index')); ?>">Back to assignments</a>
            <a class="button" href="<?php echo e(route('report-assignments.edit', $assignment)); ?>">Edit assignment</a>
        </div>
    </header>
    <?php if ($assignment->report_items !== null): ?>
        <section class="report-assignment-sections">
            <?php foreach ($assignment->report_items as $item): ?>
                <article class="dashboard-panel assignment-instructions">
                    <header class="page-actions"><h2><?php echo e($item['subtitle']); ?></h2><span class="status-chip"><?php echo e(\App\Models\ProgressReport::CATEGORIES[$item['report_category']]); ?></span></header>
                    <strong>Due <?php echo e((new \DateTimeImmutable($item['due_at']))->format('d M Y')); ?></strong>
                    <h3>Instructions</h3><p class="preserve-lines"><?php echo e($item['instructions']); ?></p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php else: ?>
    <section class="dashboard-panel assignment-instructions">
        <strong>Due <?php echo e($assignment->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></strong>
        <h2>Instructions</h2>
        <p class="preserve-lines"><?php echo e($assignment->description); ?></p>
    </section>
    <?php endif; ?>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Student</th><th>Company</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($placements as $placement): ?>
                    <tr>
                        <td><strong><?php echo e($placement->student->name); ?></strong></td>
                        <td><?php echo e($placement->company->name); ?></td>
                        <td><a class="button button-compact" href="<?php echo e(route('logbooks.show', [$placement, 'assignment' => $assignment->id])); ?>">View submissions</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($placements->isEmpty()): ?><tr><td colspan="3">No assigned Students to show.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placements], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
