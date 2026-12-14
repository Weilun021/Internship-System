<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ extract($__component->defaults(['submission', 'files', 'version' => null], get_defined_vars()), EXTR_SKIP); ?>
<div class="report-file-columns <?php echo count($submission->reportSections()) === 1 ? 'is-single' : ''; ?>">
<?php foreach ($submission->reportSections() as $section => $limit): ?>
    <section class="report-file-group">
    <h3><?php echo e(\App\Models\ProgressReport::CATEGORIES[$section]); ?></h3>
    <?php foreach ($files->where('report_section', $section) as $file): ?>
        <div class="document-entry report-file-row">
            <span><?php echo e($file->original_name); ?></span>
            <?php echo $__viewRenderer->component('document-actions', ['name' => $file->original_name,
                'download' => $version ? route('submissions.version-attachment', [$submission, $version, $file]) : route('submissions.attachment', [$submission, $file]),
                'preview' => str_ends_with($file->document_path, '.pdf') ? ($version
                    ? route('submissions.version-attachment', [$submission, $version, $file, 'view' => 1])
                    : route('submissions.attachment', [$submission, $file, 'view' => 1])) : null], ''); ?>
        </div>
    <?php endforeach; ?>
    <?php if ($files->where('report_section', $section)->isEmpty()): ?><p>No files attached.</p><?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
