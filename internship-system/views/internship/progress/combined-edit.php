<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $requirement->title); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <a class="button button-secondary report-back-link" href="<?php echo e(route('logbooks.index')); ?>">Back to internship reports</a>
    <?php $latestReview = $submission->versions->sortByDesc('revision')->first()?->reviews->sortByDesc('id')->first(); ?>
    <div class="report-classroom">
        <div class="report-classroom-main">
        <section class="dashboard-panel report-classroom-instructions">
            <h1><?php echo e($requirement->title); ?></h1>
            <?php if ($requirement->report_item_key): ?><p class="report-post-author"><?php echo e($requirement->assignment->title); ?></p><?php endif; ?>
            <p class="report-post-author"><?php echo e($placement->supervisor->name); ?> · <?php echo e($requirement->created_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></p>
            <p class="report-classroom-due"><strong>Due <?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></strong></p>
            <div class="report-instruction-body"><h2>Instructions</h2>
                <p class="preserve-lines report-post-instructions"><?php echo e($requirement->description); ?></p>
            </div>
        </section>
        <?php if ($latestReview): ?><?php echo $__viewRenderer->component('report-feedback', ['review' => $latestReview], ''); ?><?php endif; ?>
        </div>
        <aside class="report-classroom-work">
            <section class="dashboard-panel report-your-work">
                <header class="page-actions">
                    <h2>Your work</h2>
                    <?php echo $__viewRenderer->component('status-chip', ['status' => $submission->exists ? $submission->status : 'not_submitted'], ''); ?>
                </header>
                <?php if ($submission->isLate()): ?><p><?php echo $__viewRenderer->component('status-chip', ['status' => 'late'], ''); ?></p><?php endif; ?>
                <?php if ($canEdit): ?>
                    <?php if ($latestReview?->decision === 'changes_requested'): ?>
                        <p class="notice">Update your report files before resubmitting. You can add, remove or replace a file. Uploading the same file again or renaming it does not count as a correction.</p>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data" class="stack"
                        action="<?php echo e($submission->exists ? route('submissions.update', $submission) : route('submissions.store', $placement)); ?>">
                        <?php echo csrf_field(); ?>
                        <?php if ($submission->exists): ?><?php echo method_field('PUT'); ?><?php endif; ?>
                        <input type="hidden" name="kind" value="report">
                        <input type="hidden" name="submission_requirement_id" value="<?php echo e($requirement->id); ?>">
                        <input type="hidden" name="assignment_revision" value="<?php echo e($requirement->assignment->revision); ?>">
                        <input type="hidden" name="edit_revision" value="<?php echo e($submission->edit_revision ?? 0); ?>">
                        <?php foreach ($requirement->reportSections() as $section => $limit): ?>
                            <section class="report-upload-card" data-report-upload-section>
                                <h3><?php echo e(\App\Models\ProgressReport::CATEGORIES[$section]); ?></h3>
                                <?php echo $__viewRenderer->component('attachment-picker', ['name' => $section.'_files', 'id' => $section.'-files',
                                    'label' => \App\Models\ProgressReport::CATEGORIES[$section].' files', 'compact' => true, 'limit' => $limit, 'maxMb' => 10, 'previewPdf' => true,
                                    'savedFiles' => $submission->attachments->where('report_section', $section), 'savedSubmission' => $submission], ''); ?>
                            </section>
                        <?php endforeach; ?>
                        <div class="workflow-actions report-submit-actions">
                            <button class="button button-secondary" name="intent" value="save" type="submit">Save draft</button>
                            <button class="button" name="intent" value="submit" type="submit"><?php echo $requirement->report_category === 'combined' ? 'Submit reports' : 'Submit report'; ?></button>
                        </div>
                    </form>
                <?php else: ?>
                    <?php echo $__viewRenderer->component('report-attachments', ['submission' => $submission, 'files' => $submission->attachments], ''); ?>
                    <?php if ($submission->submitted_at): ?><p class="helper">Submitted <?php echo e($submission->submitted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></p><?php endif; ?>
                    <?php if ($placement->lifecycle_status === 'confirmed'): ?><p class="helper">You can submit after your placement starts.</p><?php endif; ?>
                <?php endif; ?>
            </section>
        </aside>
    </div>
    <?php if ($submission->versions->isNotEmpty()): ?>
        <details class="dashboard-panel report-history">
            <summary>Submission history</summary>
            <?php foreach ($submission->versions->sortByDesc('revision') as $version): ?>
                <details class="workflow-revision">
                    <summary>Revision <?php echo e($version->revision); ?> · <?php echo e($version->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></summary>
                    <?php echo $__viewRenderer->component('report-attachments', ['submission' => $submission, 'files' => $version->attachments, 'version' => $version], ''); ?>
                    <?php foreach ($version->reviews as $review): ?><?php echo $__viewRenderer->component('report-feedback', ['review' => $review], ''); ?><?php endforeach; ?>
                </details>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
<?php $__view->push('scripts', true, 'report-work'); ?>
    <script src="<?php echo e(asset('js/report-work.js').'?v='.filemtime(public_path('js/report-work.js'))); ?>" defer></script>
<?php $__view->stop(); ?>
