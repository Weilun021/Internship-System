<!-- Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. -->
<section class="dashboard-panel evaluation-rubric-panel">
    <header class="page-actions">
        <h2><?php echo e($evaluation->scheme->name); ?></h2>
        <?php echo $__viewRenderer->component('status-chip', ['status' => $evaluation->status], ''); ?>
    </header>
    <?php if ($evaluation->scheme->description): ?><p class="preserve-lines"><?php echo e($evaluation->scheme->description); ?></p><?php endif; ?>
    <?php $editing = \App\Core\Gate::allows('score', $evaluation) && $evaluation->status === 'draft' && ($canScore ?? true); ?>
    <?php if ($editing): ?>
        <form method="post" action="<?php echo e($evaluation->exists ? route('evaluations.save', $evaluation) : route('evaluations.assess', $evaluation->placement)); ?>" class="stack">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="assessment_scheme_id" value="<?php echo e($evaluation->assessment_scheme_id); ?>">
    <?php endif; ?>
    <div class="evaluation-criteria">
        <?php foreach ($criteria as $index => $criterion): ?>
            <fieldset class="evaluation-criterion">
                <legend><?php echo e(($index + 1).'. '.$criterion->label); ?> (<?php echo e($criterion->maximum_score); ?> marks)</legend>
                <?php if ($criterion->description): ?><p class="preserve-lines"><?php echo e($criterion->description); ?></p><?php endif; ?>
                <div class="evaluation-criterion-inputs">
                    <div class="workflow-field">
                        <label for="criterion-<?php echo e($criterion->id); ?>"><?php echo $evaluation->scheme->scoring_method === 'rubric' ? 'Rating' : 'Mark awarded'; ?></label>
                        <?php if ($editing): ?>
                            <?php if ($evaluation->scheme->scoring_method !== 'rubric'): ?>
                                <input id="criterion-<?php echo e($criterion->id); ?>" name="scores[<?php echo e($criterion->id); ?>]"
                                    type="number" min="0" max="<?php echo e($criterion->maximum_score); ?>" step="1"
                                    value="<?php echo e(old('scores.'.$criterion->id, $evaluation->scores[$criterion->id] ?? '')); ?>" required>
                            <?php else: ?>
                                <select id="criterion-<?php echo e($criterion->id); ?>" name="scores[<?php echo e($criterion->id); ?>]" required>
                                    <option value="">Select rating</option>
                                    <?php foreach ($criterion->rating_options as $label => $value): ?>
                                        <option value="<?php echo e($label); ?>" <?php echo old('scores.'.$criterion->id, $evaluation->scores[$criterion->id] ?? '') === $label ? 'selected' : ''; ?>><?php echo e($label.' · '.$value.'%'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        <?php else: ?>
                            <input id="criterion-<?php echo e($criterion->id); ?>" type="text" value="<?php echo e($evaluation->scores[$criterion->id] ?? 'Not scored'); ?>" readonly>
                        <?php endif; ?>
                    </div>
                    <div class="workflow-field">
                        <label for="criterion-comment-<?php echo e($criterion->id); ?>">Comment</label>
                        <textarea id="criterion-comment-<?php echo e($criterion->id); ?>" rows="4" maxlength="2000"
                            <?php if ($editing): ?>name="criterion_comments[<?php echo e($criterion->id); ?>]"<?php else: ?>readonly<?php endif; ?>
                        ><?php echo e($editing ? old('criterion_comments.'.$criterion->id, $evaluation->criterion_comments[$criterion->id] ?? '') : ($evaluation->criterion_comments[$criterion->id] ?? '')); ?></textarea>
                    </div>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </div>
    <?php if ($editing): ?>
            <div class="evaluation-feedback-panel">
                <?php echo $__viewRenderer->component('form-field', ['name' => 'feedback', 'label' => 'Overall feedback', 'type' => 'textarea', 'value' => $evaluation->feedback, 'required' => true, 'maxlength' => 10000], ''); ?>
            </div>
            <div class="action-row">
                <button class="button button-secondary" name="intent" value="save" formnovalidate>Save draft</button>
                <button class="button" name="intent" value="submit">Submit evaluation</button>
            </div>
        </form>
    <?php else: ?>
        <?php if ($evaluation->score_micros !== null): ?><p class="evaluation-form-score">Total <strong><?php echo e(number_format($evaluation->score_micros / 1000000, 2)); ?> / 100</strong></p><?php endif; ?>
        <?php if ($evaluation->feedback): ?>
            <section class="evaluation-feedback-panel"><h3>Overall feedback</h3><p class="preserve-lines"><?php echo e($evaluation->feedback); ?></p></section>
        <?php endif; ?>
    <?php endif; ?>
    <?php if (($canScore ?? true) && $evaluation->status === 'submitted' && \App\Core\Gate::allows('score', $evaluation)): ?>
            <form method="post" action="<?php echo e(route('evaluations.edit', $evaluation)); ?>" class="evaluation-edit-action">
                <?php echo csrf_field(); ?>
                <button class="button">Edit evaluation</button>
            </form>
    <?php endif; ?>
</section>
