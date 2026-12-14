<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $assignment->exists ? 'Edit assignment' : 'Create assignment'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1><?php echo $assignment->exists ? 'Edit assignment' : 'Create assignment'; ?></h1>
        <a class="button button-secondary" href="<?php echo e(route('schedules.index')); ?>">Back to assignments</a>
    </header>
    <?php if (! $assignment->exists): ?>
        <section class="dashboard-panel">
            <form method="get" action="<?php echo e(route('report-assignments.create')); ?>" class="row-actions" data-cohort-picker>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'cohort', 'label' => 'Cohort', 'value' => $cohort?->id,
                    'options' => $cohorts->pluck('name', 'id')->all(), 'bounded' => true], ''); ?>
                <noscript><button class="button button-secondary" type="submit">Apply cohort</button></noscript>
            </form>
            <p class="field-error" role="alert" data-cohort-error></p>
        </section>
    <?php endif; ?>
    <section class="dashboard-panel">
        <form method="post" class="stack" data-report-assignment-form action="<?php echo e($assignment->exists ? route('report-assignments.update', $assignment) : route('report-assignments.store')); ?>">
            <?php echo csrf_field(); ?>
            <?php if ($assignment->exists): ?>
                <?php echo method_field('PUT'); ?>
                <input type="hidden" name="revision" value="<?php echo e($assignment->revision); ?>">
            <?php else: ?>
                <input type="hidden" name="training_session_id" value="<?php echo e($cohort?->id); ?>">
            <?php endif; ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => 160, 'value' => $assignment->title], ''); ?>
            <?php if (! $assignment->exists || $assignment->report_items !== null): ?>
                <?php $reportItems = (array) old('items', $assignment->report_items ?? [
                    ['report_category' => 'interim', 'subtitle' => '', 'instructions' => '', 'due_at' => ''],
                    ['report_category' => 'final', 'subtitle' => '', 'instructions' => '', 'due_at' => ''],
                ]); ?>
                <div class="report-assignment-items" data-report-items>
                    <div class="page-actions"><h2>Progress reports</h2><button class="button button-secondary button-compact" type="button" data-add-progress hidden>Add Progress report</button></div>
                    <div class="stack" data-progress-items>
                        <?php foreach ($reportItems as $index => $item): ?>
                            <?php if (($item['report_category'] ?? '') === 'interim'): ?>
                                <?php echo $__viewRenderer->partial('internship.academic-work.report-item-fields', ['index' => $index, 'item' => $item, 'category' => 'interim'], get_defined_vars()); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php foreach ($reportItems as $index => $item): ?>
                        <?php if (($item['report_category'] ?? '') === 'final'): ?>
                            <?php echo $__viewRenderer->partial('internship.academic-work.report-item-fields', ['index' => $index, 'item' => $item, 'category' => 'final'], get_defined_vars()); ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <template data-progress-item-template>
                        <?php echo $__viewRenderer->partial('internship.academic-work.report-item-fields', ['index' => '__index__', 'item' => [], 'category' => 'interim'], get_defined_vars()); ?>
                    </template>
                </div>
            <?php else: ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Instructions', 'type' => 'textarea', 'required' => true, 'maxlength' => 10000, 'value' => $assignment->description], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'due_at', 'label' => 'Due date', 'type' => 'date', 'required' => true,
                'value' => $assignment->due_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d')], ''); ?>
            <?php endif; ?>
            <?php if (! $assignment->exists): ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'audience', 'label' => 'Assign to',
                    'options' => ['all' => 'All eligible students in this cohort', 'selected' => 'Selected students']], ''); ?>
                <fieldset class="report-recipients" data-assignment-recipients>
                    <legend>Students</legend>
                    <div class="report-recipient-list" data-assignment-students>
                    <?php foreach ($placements as $placement): ?>
                        <label><input type="checkbox" name="placement_ids[]" value="<?php echo e($placement->id); ?>"
                            <?php echo in_array($placement->id, (array) old('placement_ids', [])) ? 'checked' : ''; ?>>
                            <?php echo e($placement->student->name.' · '.$placement->company->name); ?></label>
                    <?php endforeach; ?>
                    </div>
                </fieldset>
                <p class="helper" data-assignment-empty <?php echo $placements->isNotEmpty() ? 'hidden' : ''; ?>>No eligible students. Students with existing report assignments keep their current assignments.</p>
            <?php endif; ?>
            <div class="workflow-actions">
                <button class="button" data-assignment-publish type="submit" <?php echo ! $assignment->exists && $placements->isEmpty() ? 'disabled' : ''; ?>><?php echo $assignment->exists ? 'Save changes' : 'Publish assignment'; ?></button>
            </div>
        </form>
    </section>
</div>
<?php $__view->stop(); ?>
<?php $__view->push('scripts', true, 'report-assignment-items'); ?>
    <script src="<?php echo e(asset('js/report-assignment-items.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->push('scripts', true, 'assignment-cohort'); ?>
    <script src="<?php echo e(asset('js/assignment-cohort.js')); ?>" defer></script>
<?php $__view->stop(); ?>
