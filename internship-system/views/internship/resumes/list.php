<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<ul class="resume-list">
    <?php $empty1 = true; foreach ($resumes as $resume): $empty1 = false; ?>
        <li class="resume-file">
            <span class="file-extension"><?php echo e($resume->isPdf() ? 'PDF' : 'DOCX'); ?></span>
            <div class="file-identity">
                <?php if ($selectable): ?>
                    <label for="resume-<?php echo e($resume->id); ?>"><?php echo e($resume->displayName()); ?></label>
                <?php else: ?>
                    <strong><?php echo e($resume->displayName()); ?></strong>
                <?php endif; ?>
                <time id="resume-date-<?php echo e($resume->id); ?>" datetime="<?php echo e($resume->created_at->toIso8601String()); ?>">
                    <?php echo e($resume->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?>
                </time>
            </div>
            <?php echo $__viewRenderer->component('document-actions', ['name' => $resume->displayName(), 'download' => route('resumes.download', $resume), 'preview' => $resume->isPdf() ? route('resumes.download', [$resume, 'view' => 1]) : null], ''); ?>
            <?php if ($selectable): ?>
                <input
                    id="resume-<?php echo e($resume->id); ?>"
                    type="radio"
                    name="student_resume_id"
                    value="<?php echo e($resume->id); ?>"
                    aria-describedby="resume-date-<?php echo e($resume->id); ?>"
                    <?php echo ((string) old('student_resume_id', session('apply_resume_id')) === (string) $resume->id) ? ' checked' : ''; ?>
                    required
                >
            <?php endif; ?>
        </li>
    <?php endforeach; if ($empty1): ?>
        <li class="muted-text">Upload a resume to get started.</li>
    <?php endif; ?>
</ul>
