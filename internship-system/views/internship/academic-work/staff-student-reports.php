<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Student submissions'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <?php echo $__viewRenderer->component('back-link', ['href' => $backUrl], ''); ?>
    <header class="report-student-heading">
        <h1><?php echo e($placement->student->name); ?></h1>
        <p><?php echo e($placement->company->name); ?> · <?php echo e($placement->session?->name ?? $placement->training_period); ?></p>
        <?php if ($assignment): ?><h2><?php echo e($assignment->title); ?></h2><?php endif; ?>
    </header>
    <section class="dashboard-panel table-scroll report-overview">
        <table>
            <thead><tr><th>Report</th><th>Due date</th><th>Status</th><th>Submitted</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($requirements as $requirement): ?>
                    <?php $submission = $requirement->submission; ?>
                    <tr>
                        <td><strong><?php echo e($requirement->title); ?></strong>
                            <?php if ($requirement->report_category && $requirement->title !== \App\Models\ProgressReport::CATEGORIES[$requirement->report_category]): ?><span class="report-table-secondary"><?php echo e(\App\Models\ProgressReport::CATEGORIES[$requirement->report_category]); ?></span><?php endif; ?>
                        </td>
                        <td><?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></td>
                        <td><div class="report-status-badges">
                            <?php echo $__viewRenderer->component('status-chip', ['status' => ! $submission || $submission->status === 'draft' ? 'not_submitted' : $submission->status], ''); ?>
                            <?php if ($submission?->isLate()): ?><?php echo $__viewRenderer->component('status-chip', ['status' => 'late'], ''); ?><?php endif; ?>
                        </div></td>
                        <td><?php echo e($submission?->submitted_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '—'); ?></td>
                        <td><?php if ($submission && $submission->status !== 'draft'): ?>
                            <a class="button button-compact" href="<?php echo e(route('submissions.show', $submission)); ?>">View report</a>
                        <?php else: ?><span class="helper">Awaiting submission</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($requirements->isEmpty()): ?><tr><td colspan="5">No report assignments yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $requirements], ''); ?>
    </section>
    <?php if ($historicalSubmissions->isNotEmpty()): ?>
        <section class="dashboard-panel"><h2>Previous reports</h2>
            <?php foreach ($historicalSubmissions as $submission): ?>
                <div class="report-previous-row"><strong><?php echo e($submission->title); ?></strong>
                    <a class="button button-secondary button-compact" href="<?php echo e(route('submissions.show', $submission)); ?>">View report</a></div>
            <?php endforeach; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $historicalSubmissions], ''); ?>
        </section>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
