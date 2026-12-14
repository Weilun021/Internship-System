<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Report assignments'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <div><h1>Report assignments</h1><p><?php echo e($placement->student->name.' · '.$placement->company->name); ?></p></div>
        <div class="row-actions">
            <?php if ($canSetDeadlines): ?><a class="button" href="<?php echo e(route('report-assignments.create', ['cohort' => $placement->training_session_id])); ?>">Create assignment</a><?php endif; ?>
            <a class="button button-secondary" href="<?php echo e(route('schedules.index')); ?>">Back to assignments</a>
        </div>
    </header>
    <?php if ($progressSummary !== null): ?>
        <dl class="report-schedule-summary">
            <?php foreach (['submitted' => 'Awaiting review', 'approved' => 'Approved', 'missing' => 'Missing'] as $key => $label): ?>
                <div><dt><?php echo e($label); ?></dt><dd><?php echo e($progressSummary[$key]); ?></dd></div>
            <?php endforeach; ?>
        </dl>
    <?php else: ?><p>The progress summary is temporarily unavailable.</p><?php endif; ?>
    <?php foreach ($requirements as $requirement): ?>
        <?php $displayStatus = $requirement->submission?->status ?? ($requirement->due_at->isPast() ? 'missing' : 'not_submitted'); ?>
        <section class="dashboard-panel report-schedule-card">
            <header class="page-actions">
                <h2><?php echo e($requirement->title); ?></h2>
                <div class="row-actions">
                    <?php echo $__viewRenderer->component('status-chip', ['status' => $displayStatus], ''); ?>
                    <?php if ($requirement->submission?->isLate()): ?><?php echo $__viewRenderer->component('status-chip', ['status' => 'late'], ''); ?><?php endif; ?>
                </div>
            </header>
            <dl class="report-assignment-facts">
                <div><dt>Due date</dt><dd><?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></dd></div>
                <?php if ($requirement->submission?->submitted_at): ?>
                    <div><dt>Submitted</dt><dd><?php echo e($requirement->submission->submitted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php if ($requirement->description): ?>
                <div class="report-instructions"><h3>Instructions</h3><p class="preserve-lines"><?php echo e($requirement->description); ?></p></div>
            <?php endif; ?>
            <footer class="row-actions report-card-actions">
                <?php if ($requirement->submission): ?>
                    <?php if ($canSubmit && in_array($requirement->submission->status, ['draft', 'changes_requested'], true)): ?>
                        <a class="button" href="<?php echo e(route('submissions.edit', $requirement->submission)); ?>"><?php echo $requirement->submission->status === 'draft' ? 'Continue draft' : 'Edit and resubmit'; ?></a>
                    <?php else: ?>
                        <a class="button button-secondary" href="<?php echo e(route('submissions.show', $requirement->submission)); ?>">View submission</a>
                    <?php endif; ?>
                <?php elseif ($canSubmit): ?>
                    <a class="button" href="<?php echo e(route('submissions.create', [$placement, 'submission_requirement_id' => $requirement->id])); ?>">Submit reports</a>
                <?php endif; ?>
                <?php if ($canSetDeadlines && $requirement->report_assignment_id): ?>
                    <a class="button button-secondary" href="<?php echo e(route('report-assignments.show', $requirement->report_assignment_id)); ?>">View assignment</a>
                <?php endif; ?>
            </footer>
        </section>
    <?php endforeach; ?>
    <?php if ($requirements->isEmpty()): ?><section class="dashboard-panel"><p>No report deadlines set.</p></section><?php endif; ?>
    <?php echo $__viewRenderer->component('page-links', ['records' => $requirements], ''); ?>
</div>
<?php $__view->stop(); ?>
