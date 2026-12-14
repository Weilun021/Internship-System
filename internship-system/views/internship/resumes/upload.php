<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<form method="post" action="<?php echo e(route('resumes.store')); ?>" enctype="multipart/form-data" class="stack">
    <?php echo csrf_field(); ?>
    <?php if (isset($applicationOpportunity)): ?>
        <input type="hidden" name="opportunity_id" value="<?php echo e($applicationOpportunity->id); ?>">
    <?php endif; ?>
    <div class="workflow-field">
        <label for="resume-uploads">Resume files <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
        <input id="resume-uploads" type="file" name="documents[]" accept=".pdf,.docx" multiple required aria-describedby="resume-upload-limit">
        <p class="helper" id="resume-upload-limit">Up to 5 PDF or DOCX files, 10 MB each.</p>
    </div>
    <button class="button" type="submit">Upload resumes</button>
</form>

