<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Student talent pool'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Student talent pool</h1>
    <form method="get" class="dashboard-panel talent-filters">
        <div class="talent-filter-fields">
            <?php foreach (['positions' => 'Preferred position', 'skills' => 'Technical skills'] as $field => $label): ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => $field, 'label' => $label, 'value' => $filters[$field] ?? ''], ''); ?>
            <?php endforeach; ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'cgpa', 'label' => 'Minimum CGPA', 'type' => 'number', 'min' => '2.5', 'max' => '4', 'step' => '0.01', 'value' => $filters['cgpa'] ?? ''], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'available', 'label' => 'Available on', 'type' => 'date', 'value' => $filters['available'] ?? ''], ''); ?>
        </div>
        <div class="row-actions"><a class="button button-secondary" href="<?php echo e(route('talent.index')); ?>">Clear filters</a><button class="button">Search students</button></div>
    </form>
    <div class="vacancy-cards">
        <?php $empty1 = true; foreach ($students as $student): $empty1 = false; ?>
            <article class="dashboard-panel"><h2><?php echo e($student->name); ?></h2><p><?php echo e($student->preferred_positions); ?></p><p><?php echo e($student->skills); ?></p>
                <a class="button button-secondary" href="<?php echo e(route('talent.show', $student)); ?>">View profile</a>
            </article>
        <?php endforeach; if ($empty1): ?>
            <p>No available students match these filters.</p>
        <?php endif; ?>
    </div>
    <?php echo $__viewRenderer->component('page-links', ['records' => $students], ''); ?>
</div>
<?php $__view->stop(); ?>
