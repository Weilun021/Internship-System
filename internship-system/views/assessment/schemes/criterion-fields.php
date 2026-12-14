<!-- Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. -->
<fieldset class="rubric-criterion" data-criterion>
    <legend data-criterion-title>Criterion <?php echo e($index + 1); ?></legend>
    <div class="action-row rubric-criterion-actions" data-criterion-actions hidden>
        <button class="button button-secondary" type="button" data-move="-1" aria-label="Move criterion up">↑</button>
        <button class="button button-secondary" type="button" data-move="1" aria-label="Move criterion down">↓</button>
        <button class="button button-secondary" type="button" data-remove-criterion>Remove</button>
    </div>
    <div class="rubric-criterion-grid">
        <div class="workflow-field">
            <label for="rubric-<?php echo e($index); ?>-label" data-label="label">Criterion name <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input id="rubric-<?php echo e($index); ?>-label" name="criteria[<?php echo e($index); ?>][label]" data-key="label" maxlength="160"
                value="<?php echo e(is_scalar($row['label'] ?? null) ? $row['label'] : ''); ?>" required>
        </div>
        <div class="workflow-field">
            <label for="rubric-<?php echo e($index); ?>-maximum_score" data-label="maximum_score">Maximum marks <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input id="rubric-<?php echo e($index); ?>-maximum_score" name="criteria[<?php echo e($index); ?>][maximum_score]" data-key="maximum_score" type="number" min="1" max="100"
                value="<?php echo e(is_scalar($row['maximum_score'] ?? null) ? $row['maximum_score'] : ''); ?>" required>
        </div>
    </div>
    <div class="workflow-field">
        <label for="rubric-<?php echo e($index); ?>-description" data-label="description">What should be assessed? (optional)</label>
        <textarea id="rubric-<?php echo e($index); ?>-description" name="criteria[<?php echo e($index); ?>][description]" data-key="description" maxlength="2000" rows="2"><?php echo e(is_scalar($row['description'] ?? null) ? $row['description'] : ''); ?></textarea>
    </div>
</fieldset>
