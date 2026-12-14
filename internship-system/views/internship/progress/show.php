<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $submission->title); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page report-detail">
        <a class="button button-secondary" href="<?php echo e(route('logbooks.show', $submission->placement)); ?>">Back to internship reports</a>
        <h1><?php echo e($submission->title); ?></h1>
        <?php if ($submission->requirement): ?>
            <p>Due <?php echo e($submission->requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?><?php if ($submission->isLate()): ?> · <strong>Late</strong><?php endif; ?></p>
        <?php endif; ?>
        <section class="dashboard-panel report-submission-card">
            <header class="page-actions report-student-identity"><div><h2><?php echo e($submission->placement->student->name); ?></h2><p class="report-company-name"><?php echo e($submission->placement->company->name); ?></p></div>
                <?php echo $__viewRenderer->component('status-chip', ['status' => $submission->status], ''); ?>
            </header>
            <?php if ($submission->requirement?->description): ?>
                <div class="report-instructions"><h3>Instructions</h3><p class="preserve-lines"><?php echo e($submission->requirement->description); ?></p></div>
            <?php endif; ?>
            <?php if ($submission->usesReportAttachments()): ?>
                <?php echo $__viewRenderer->component('report-attachments', ['submission' => $submission, 'files' => $submission->attachments], ''); ?>
            <?php endif; ?>
            <?php if ($submission->week_start): ?>
                <p>Week starting <?php echo e($submission->week_start->format('d M Y')); ?></p>
            <?php endif; ?>
            <?php foreach (['activities' => 'Activities', 'tasks' => 'Completed tasks', 'learning' => 'Learning experiences', 'challenges' => 'Challenges'] as $field => $label): ?>
                <?php if ($submission->$field): ?>
                    <h2><?php echo e($label); ?></h2>
                    <p class="preserve-lines"><?php echo e($submission->$field); ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($submission->document_path): ?>
                <div class="document-entry">
                    <span><?php echo e($submission->kind === 'logbook' ? 'Evidence' : 'Report'); ?></span>
                    <?php echo $__viewRenderer->component('document-actions', ['name' => $submission->original_name ?: 'Report', 'download' => route('submissions.document', $submission), 'preview' => strtolower(pathinfo($submission->document_path, PATHINFO_EXTENSION)) === 'pdf' ? route('submissions.document', [$submission, 'view' => 1]) : null], ''); ?>
                </div>
            <?php endif; ?>
            <?php if (\App\Core\Gate::allows('update', $submission)): ?>
                <?php if (in_array($submission->status, ['draft', 'changes_requested'], true) && $submission->placement->lifecycle_status === 'active'): ?>
                    <a class="button" href="<?php echo e(route('submissions.edit', $submission)); ?>">Edit submission</a>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php $latestReview = $submission->versions->sortByDesc('revision')->first()?->reviews->sortByDesc('id')->first(); ?>
        <?php if ($latestReview): ?><?php echo $__viewRenderer->component('report-feedback', ['review' => $latestReview], ''); ?><?php endif; ?>
        <?php if (\App\Core\Gate::allows('review', $submission)): ?>
            <?php if ($submission->status === 'submitted'): ?>
                <section class="dashboard-panel report-review-panel">
                    <h2>Review submission</h2>
                    <form method="post" action="<?php echo e(route('submissions.review', $submission)); ?>" class="stack">
                        <?php echo csrf_field(); ?>
                        <input
                            type="hidden"
                            name="version_id"
                            value="<?php echo e($submission->versions->sortByDesc('revision')->first()?->id); ?>"
                        >
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'decision', 'label' => 'Decision', 'required' => true, 'options' => ['changes_requested' => 'Request corrections', 'approved' => 'Approve']], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'feedback', 'label' => 'Feedback', 'type' => 'textarea', 'required' => true, 'maxlength' => '10000'], ''); ?>
                        <button class="button" type="submit">Save review</button>
                    </form>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <section class="dashboard-panel report-history">
            <h2>Submission and review history</h2>
            <?php $empty1 = true; foreach ($submission->versions->sortByDesc('revision') as $version): $empty1 = false; ?>
                <details class="workflow-revision">
                    <summary>Revision <?php echo e($version->revision); ?> · <?php echo e($version->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></summary>
                    <div class="report-revision-intro">
                        <h3><?php echo e($version->content['title']); ?></h3>
                    <?php if (($version->content['report_category'] ?? null) === 'combined' || $version->attachments->isNotEmpty()): ?>
                        <?php if (! empty($version->content['description'])): ?><p class="preserve-lines"><?php echo e($version->content['description']); ?></p><?php endif; ?>
                    <?php endif; ?>
                    </div>
                    <?php if (($version->content['report_category'] ?? null) === 'combined' || $version->attachments->isNotEmpty()): ?>
                        <?php echo $__viewRenderer->component('report-attachments', ['submission' => $submission, 'files' => $version->attachments, 'version' => $version], ''); ?>
                    <?php endif; ?>
                    <?php foreach (['activities', 'tasks', 'learning', 'challenges'] as $field): ?>
                        <?php if (! empty($version->content[$field])): ?>
                            <h3><?php echo e(ucfirst($field)); ?></h3>
                            <p class="preserve-lines"><?php echo e($version->content[$field]); ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($version->document_path): ?>
                        <?php echo $__viewRenderer->component('document-actions', ['name' => $version->original_name ?: 'Report revision', 'download' => route('submissions.version-document', [$submission, $version]), 'preview' => strtolower(pathinfo($version->document_path, PATHINFO_EXTENSION)) === 'pdf' ? route('submissions.version-document', [$submission, $version, 'view' => 1]) : null], ''); ?>
                    <?php endif; ?>
                    <?php foreach ($version->reviews as $review): ?>
                        <?php echo $__viewRenderer->component('report-feedback', ['review' => $review], ''); ?>
                    <?php endforeach; ?>
                </details>
            <?php endforeach; if ($empty1): ?>
                <p>No submitted revisions yet.</p>
            <?php endif; ?>
        </section>
    </div>
<?php $__view->stop(); ?>
