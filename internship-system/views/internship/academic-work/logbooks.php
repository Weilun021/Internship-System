<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Internship reports'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <div><h1>Internship reports</h1><p><?php echo e($placement->student->name.' · '.$placement->company->name); ?></p></div>
        <div class="row-actions">
            <a class="button button-secondary" href="<?php echo e(route('logbooks.index')); ?>">Back to internship reports</a>
        </div>
    </header>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Report</th><th>Type</th><th>Due date</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($submissions as $submission): ?>
                    <tr>
                        <td><?php echo e($submission->title); ?></td>
                        <td><?php echo e(\App\Models\ProgressReport::CATEGORIES[$submission->report_category] ?? 'Report'); ?></td>
                        <td><?php echo e($submission->requirement?->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y') ?? 'Not assigned'); ?></td>
                        <td><?php echo e($submission->submitted_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? 'Not submitted'); ?></td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $submission->status], ''); ?>
                            <?php if ($submission->isLate()): ?><?php echo $__viewRenderer->component('status-chip', ['status' => 'pending', 'label' => 'Late'], ''); ?><?php endif; ?></td>
                        <td><a class="button button-secondary" href="<?php echo e(route('submissions.show', $submission)); ?>">View report</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($submissions->isEmpty()): ?><tr><td colspan="6">No reports yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $submissions], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
