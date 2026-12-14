<!-- Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. -->
<section id="apply" class="dashboard-panel workflow-page application-wizard" data-application-wizard
    data-reopen="<?php echo old('student_resume_id') || old('opportunity_id') || $errors->has('application_answer') || $errors->has('application_answers') ? 'true' : 'false'; ?>">
    <header class="page-actions">
        <div>
            <h2 id="apply-title">Apply to <?php echo e($opportunity->company->name); ?></h2>
            <p><?php echo e($opportunity->title); ?></p>
        </div>
        <button type="button" class="button button-secondary button-compact" data-apply-close hidden aria-label="Close application">×</button>
    </header>
    <div data-apply-feedback hidden>
        <?php echo $__viewRenderer->partial('partials.messages', [], get_defined_vars()); ?>
    </div>
    <?php if ($invited): ?>
        <p class="notice">You were invited to apply for this internship.</p>
    <?php endif; ?>
    <ol class="application-steps" aria-label="Application progress">
        <li data-step-label="1">1. Resume</li>
        <li data-step-label="2">2. Review and submit</li>
    </ol>
    <form id="apply-resume-upload" method="post" action="<?php echo e(route('resumes.store')); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?><input type="hidden" name="opportunity_id" value="<?php echo e($opportunity->id); ?>">
    </form>
    <form method="post" action="<?php echo e(route('applications.store', $opportunity)); ?>" class="stack" data-application-form>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="opportunity_version" value="<?php echo e(\App\Support\OpportunitySnapshot::version($opportunity)); ?>">
        <fieldset class="resume-picker" data-apply-step="1">
            <legend>Choose a resume <?php echo $__viewRenderer->component('required-mark', [], ''); ?></legend>
            <?php echo $__viewRenderer->partial('internship.resumes.list', ['selectable' => true], get_defined_vars()); ?>
        </fieldset>
        <div data-resume-upload class="application-inline-upload">
            <label for="apply-resume-file">Resume file</label>
            <div class="action-row">
                <input id="apply-resume-file" form="apply-resume-upload" type="file" name="documents[]" accept=".pdf,.docx" required>
                <button form="apply-resume-upload" type="submit" class="button button-secondary button-compact">Upload resume</button>
            </div>
            <p class="helper">PDF or DOCX, up to 10 MB.</p>
        </div>
        <section class="stack" data-apply-step="2" aria-label="Review application">
            <div class="application-review-resume" data-selected-resume hidden>
                <strong>Selected resume</strong>
                <p data-selected-resume-name></p>
            </div>
            <?php $questions = \App\Support\ApplicationQuestions::questions($opportunity->application_question); ?>
            <?php foreach ($questions as $index => $question): ?>
                <div class="workflow-field">
                    <label for="application-answer-<?php echo e($index); ?>"><?php echo e($question); ?> <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                    <textarea id="application-answer-<?php echo e($index); ?>" name="<?php echo count($questions) === 1 ? 'application_answer' : 'application_answers[]'; ?>" rows="6" maxlength="4000" required><?php echo e(count($questions) === 1 ? old('application_answer', '') : old('application_answers.'.$index, '')); ?></textarea>
                </div>
            <?php endforeach; ?>
            <p class="helper">Your selected resume and current recruitment profile will be shared with this company.</p>
        </section>
        <div class="application-wizard-actions">
            <button class="button button-secondary" type="button" data-apply-back hidden>Back</button>
            <button class="button" type="button" data-apply-next hidden>Next</button>
            <button class="button" type="submit" data-apply-submit <?php echo $resumes->isEmpty() ? 'disabled' : ''; ?>>Submit application</button>
        </div>
    </form>
</section>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/application-wizard.js').'?v='.filemtime(public_path('js/application-wizard.js'))); ?>" defer></script>
<?php $__view->stop(); ?>

