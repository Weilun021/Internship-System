<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */
    $questions = old('application_questions', \App\Support\ApplicationQuestions::questions($opportunity?->application_question));
    $questions = is_array($questions) ? array_slice($questions, 0, 5) : [];
?>
<fieldset class="application-questions" data-question-editor>
    <legend>Application questions (optional)</legend>
    <p class="helper">Add up to five questions. Applicants answer each question before submitting.</p>
    <div data-question-rows>
        <?php foreach ($questions ?: [''] as $index => $question): ?>
            <div class="question-row">
                <label>Question <span data-question-number><?php echo e($index + 1); ?></span>
                    <input name="application_questions[]" value="<?php echo e(is_string($question) ? $question : ''); ?>" maxlength="500">
                </label>
                <button class="button button-secondary button-compact" type="button" data-remove-question hidden>Remove</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button class="button button-secondary button-compact" type="button" data-add-question hidden>Add question</button>
</fieldset>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/application-questions.js')); ?>" defer></script>
<?php $__view->stop(); ?>
