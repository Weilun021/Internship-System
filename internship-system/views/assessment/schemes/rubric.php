<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $scheme?->name ?? 'Create rubric'); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/rubric-editor.js').'?v='.filemtime(public_path('js/rubric-editor.js'))); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('schemes.index')], ''); ?>
        <?php if (in_array($scheme?->status, ['published', 'removed'], true)): ?>
            <div class="page-actions">
                <h1><?php echo e($scheme->name); ?></h1>
                <div class="row-actions">
                <?php if ($scheme->status === 'published'): ?>
                <form method="post" action="<?php echo e(route('schemes.rubric.version', $scheme)); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="button button-secondary">Create new version</button>
                </form>
                <?php endif; ?>
                    <?php echo $__viewRenderer->component('rubric-remove', ['scheme' => $scheme], ''); ?>
                </div>
            </div>
            <section class="dashboard-panel rubric-published-panel">
                <header class="rubric-summary">
                    <div><h2><?php echo e($scheme->session->name); ?></h2>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $scheme->status === 'published' ? 'approved' : 'rejected', 'label' => ucfirst($scheme->status)], ''); ?>
                        <?php if ($scheme->publication_number): ?><span class="helper">Version <?php echo e($scheme->publication_number); ?></span><?php endif; ?>
                    </div>
                    <div class="rubric-mark-total"><span>Total marks</span><strong><?php echo e($scheme->criteria->sum('maximum_score')); ?></strong></div>
                </header>
                <?php if ($scheme->description): ?>
                    <p class="preserve-lines"><?php echo e($scheme->description); ?></p>
                <?php endif; ?>
                <div class="table-scroll"><table class="record-table rubric-criteria-table">
                    <thead><tr><th scope="col">Criterion</th><th scope="col">Maximum marks</th></tr></thead>
                    <tbody>
                        <?php foreach ($scheme->criteria as $criterion): ?>
                            <tr>
                                <td>
                                    <strong><?php echo e($criterion->label); ?></strong>
                                    <?php if ($criterion->description): ?>
                                        <p class="helper preserve-lines"><?php echo e($criterion->description); ?></p>
                                    <?php endif; ?>
                                </td>
                                <td><span class="criterion-mark"><?php echo e($criterion->maximum_score); ?> marks</span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
        <?php else: ?>
            <header class="page-actions">
                <h1><?php echo e($scheme ? 'Edit rubric' : 'Create rubric'); ?></h1>
                <?php if ($scheme): ?><?php echo $__viewRenderer->component('rubric-remove', ['scheme' => $scheme], ''); ?><?php endif; ?>
            </header>
            <?php
                $rows = old('criteria', $scheme?->criteria->map->only(['label', 'maximum_score', 'description'])->all() ?? [[]]);
                $rows = is_array($rows) ? array_slice(array_values($rows), 0, 50) : [];
            ?>
            <form method="post" action="<?php echo e($scheme ? route('schemes.rubric.update', $scheme) : route('schemes.rubric.store')); ?>" class="dashboard-panel stack" data-rubric-editor>
                <?php echo csrf_field(); ?>
                <?php if ($scheme): ?>
                    <?php echo method_field('PUT'); ?>
                    <p><?php echo e($scheme->session->name); ?></p>
                <?php else: ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'training_session_id', 'label' => 'Cohort', 'value' => request('session'), 'required' => true, 'options' => ['' => 'Select cohort'] + $sessions->all()], ''); ?>
                <?php endif; ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Rubric title', 'value' => $scheme?->name, 'required' => true, 'maxlength' => '120'], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Description (optional)', 'type' => 'textarea', 'value' => $scheme?->description, 'maxlength' => '2000'], ''); ?>

                <h2>Marking criteria</h2>
                <div class="stack" data-criteria>
                    <?php foreach ($rows as $index => $row): ?>
                        <?php echo $__viewRenderer->partial('assessment.schemes.criterion-fields', ['index' => $index, 'row' => is_array($row) ? $row : []], get_defined_vars()); ?>
                    <?php endforeach; ?>
                </div>
                <template data-criterion-template>
                    <?php echo $__viewRenderer->partial('assessment.schemes.criterion-fields', ['index' => 0, 'row' => []], get_defined_vars()); ?>
                </template>
                <div class="action-row">
                    <button class="button button-secondary" type="button" data-add-criterion hidden>Add criterion</button>
                </div>
                <div class="rubric-total" data-rubric-total role="status">Publishing requires 100 marks.</div>
                <div class="error-summary" data-rubric-error role="alert" tabindex="-1" hidden></div>
                <div class="action-row">
                    <button class="button button-secondary" name="intent" value="draft">Save draft</button>
                    <button class="button" name="intent" value="publish">Publish rubric</button>
                </div>
                <p class="helper">Existing evaluations keep the rubric they started with.</p>
            </form>
        <?php endif; ?>
    </div>
<?php $__view->stop(); ?>
