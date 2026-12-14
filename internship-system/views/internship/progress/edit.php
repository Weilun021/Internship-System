<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $submission->exists ? 'Edit report' : 'Submit report'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1><?php echo $submission->exists ? 'Edit report' : 'Submit report'; ?></h1>
    <?php foreach ($requirements->filter(fn ($requirement) => $requirement->template !== null) as $requirement): ?>
        <details class="dashboard-panel"><summary><?php echo e($requirement->title); ?> · Required format</summary><p class="preserve-lines"><?php echo e($requirement->template->instructions); ?></p></details>
    <?php endforeach; ?>
    <section class="dashboard-panel">
        <?php if ($requirements->isEmpty()): ?>
            <p>No report deadline assigned.</p>
            <a class="button button-secondary" href="<?php echo e(route('logbooks.index')); ?>">Back to internship reports</a>
        <?php else: ?>
            <?php $latestReview = $submission->versions->sortByDesc('revision')->first()?->reviews->sortByDesc('id')->first(); ?>
            <?php if ($latestReview?->decision === 'changes_requested'): ?>
                <p class="notice">Upload an updated report file before resubmitting. Uploading the same file again or renaming it does not count as a correction.</p>
            <?php endif; ?>
            <form method="post" enctype="multipart/form-data" class="stack"
                action="<?php echo e($submission->exists ? route('submissions.update', $submission) : route('submissions.store', $placement)); ?>">
                <?php echo csrf_field(); ?>
                <?php if ($submission->exists): ?><?php echo method_field('PUT'); ?><?php endif; ?>
                <input type="hidden" name="kind" value="report">
                <?php echo $__viewRenderer->component('form-field', [
                    'name' => 'submission_requirement_id', 'label' => 'Assigned report', 'required' => true,
                    'value' => $submission->submission_requirement_id ?? '',
                    'options' => ['' => 'Select report'] + $requirements->mapWithKeys(fn ($item) => [$item->id => $item->title.' · Due '.$item->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')])->all(),
                ], ''); ?>
                <?php if ($requirements->contains(fn ($item) => $item->report_category === null)): ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'report_category', 'label' => 'Report type', 'value' => $submission->report_category ?? '', 'options' => ['' => 'Follow assigned report'] + \App\Models\ProgressReport::CATEGORIES], ''); ?>
                <?php endif; ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'document', 'label' => 'Report file (PDF or Word .docx, up to 10 MB)', 'type' => 'file', 'accept' => '.pdf,.docx'], ''); ?>
                <?php if ($submission->document_path): ?>
                    <div class="document-entry">
                        <span><?php echo e($submission->original_name ?: 'Current report'); ?></span>
                        <?php echo $__viewRenderer->component('document-actions', [
                            'name' => $submission->original_name ?: 'Current report', 'download' => route('submissions.document', $submission),
                            'preview' => strtolower(pathinfo($submission->document_path, PATHINFO_EXTENSION)) === 'pdf' ? route('submissions.document', [$submission, 'view' => 1]) : null,
                        ], ''); ?>
                    </div>
                <?php endif; ?>
                <div class="workflow-actions">
                    <a class="button button-secondary" href="<?php echo e(route('logbooks.index')); ?>">Cancel</a>
                    <button class="button button-secondary" name="intent" value="save" type="submit">Save draft</button>
                    <button class="button" name="intent" value="submit" type="submit">Submit report</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php $__view->stop(); ?>
