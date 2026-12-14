<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Internship reports'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page student-report-feed">
    <h1>Internship reports</h1>
    <?php foreach ($requirements as $requirement): ?>
        <article class="dashboard-panel report-post-card">
            <header class="report-post-heading">
                <h2><?php echo e($requirement->title); ?></h2>
                <div class="report-status-badges">
                    <?php echo $__viewRenderer->component('status-chip', ['status' => ! $requirement->submission || $requirement->submission->status === 'draft' ? 'not_submitted' : $requirement->submission->status], ''); ?>
                    <?php if ($requirement->submission?->isLate()): ?><?php echo $__viewRenderer->component('status-chip', ['status' => 'late'], ''); ?><?php endif; ?>
                </div>
            </header>
            <div class="report-post-body">
            <p class="report-post-author"><?php echo e($requirement->placement->supervisor->name); ?> · <?php echo e($requirement->placement->session?->name ?? $requirement->placement->training_period); ?></p>
            <?php if ($requirement->report_item_key && $requirement->assignment->title !== $requirement->title): ?><p class="report-post-assignment"><?php echo e($requirement->assignment->title); ?></p><?php endif; ?>
            <?php if ($requirement->description || $requirement->template?->instructions): ?>
                <section class="report-post-description">
                    <h3>Instructions</h3>
                    <?php if ($requirement->description): ?><p class="preserve-lines report-post-instructions"><?php echo e($requirement->description); ?></p><?php endif; ?>
                    <?php if ($requirement->template?->instructions): ?><p class="preserve-lines report-post-instructions"><?php echo e($requirement->template->instructions); ?></p><?php endif; ?>
                </section>
            <?php endif; ?>
            </div>
            <footer class="report-card-footer">
                <strong>Due <?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></strong>
                <div class="row-actions">
                <?php if (($reportMessagesEnabled ?? false) && $requirement->messages_count > 0): ?>
                    <a class="button button-secondary button-compact" href="<?php echo e(route('report-messages.show', $requirement)); ?>">Message supervisor</a>
                <?php endif; ?>
                <a class="button button-compact" href="<?php echo e($requirement->usesReportAttachments() || ! $requirement->submission
                    ? route('submissions.create', [$requirement->placement, 'submission_requirement_id' => $requirement->id])
                    : route('submissions.show', $requirement->submission)); ?>">Open assignment</a>
                </div>
            </footer>
        </article>
    <?php endforeach; ?>
    <?php if ($requirements->isEmpty()): ?><section class="dashboard-panel"><p>No assignments posted yet.</p></section><?php endif; ?>
    <?php echo $__viewRenderer->component('page-links', ['records' => $requirements], ''); ?>
    <?php if ($historicalSubmissions->isNotEmpty()): ?>
        <details class="dashboard-panel">
            <summary>Previous reports</summary>
            <?php foreach ($historicalSubmissions as $historical): ?>
                <p><a href="<?php echo e(route('submissions.show', $historical)); ?>"><?php echo e($historical->title); ?></a></p>
            <?php endforeach; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $historicalSubmissions], ''); ?>
        </details>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
