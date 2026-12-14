<!-- Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. -->
<fieldset class="report-assignment-item" data-report-item data-item-category="<?php echo e($category); ?>" data-item-index="<?php echo e($index); ?>">
    <legend><?php echo $category === 'final' ? 'Final report' : 'Progress report'; ?></legend>
    <input type="hidden" name="items[<?php echo e($index); ?>][report_category]" value="<?php echo e($category); ?>">
    <input type="hidden" name="items[<?php echo e($index); ?>][key]" value="<?php echo e($item['key'] ?? ''); ?>" data-report-item-key>
    <div class="form-grid">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'items['.$index.'][subtitle]', 'label' => 'Subtitle', 'required' => true,
            'maxlength' => 160, 'value' => $item['subtitle'] ?? ''], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'items['.$index.'][due_at]', 'label' => 'Due date', 'type' => 'date', 'required' => true,
            'dateRule' => 'today', 'preservedDate' => $item['due_at'] ?? null, 'value' => $item['due_at'] ?? ''], ''); ?>
    </div>
    <?php echo $__viewRenderer->component('form-field', ['name' => 'items['.$index.'][instructions]', 'label' => 'Instructions', 'type' => 'textarea',
        'required' => true, 'maxlength' => 10000, 'value' => $item['instructions'] ?? ''], ''); ?>
    <?php if ($category === 'interim' && empty($item['key'])): ?>
        <button class="button button-danger button-compact" type="button" data-remove-progress hidden>Remove</button>
    <?php endif; ?>
</fieldset>
