<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Create evaluation'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1>Create evaluation</h1>
        <a class="button button-secondary" href="<?php echo e(route('evaluations.index')); ?>">Back to evaluations</a>
    </header>
    <?php if ($placement): ?>
        <section class="dashboard-panel">
            <h2><?php echo e($placement->student->name); ?></h2>
            <p><?php echo e($placement->company->name.' · '.$placement->training_period); ?></p>
            <?php if ($schemes->isEmpty()): ?>
                <p>No published rubric for this cohort.</p>
            <?php else: ?>
                <form method="post" action="<?php echo e(route('evaluations.request', $placement)); ?>" class="stack">
                    <?php echo csrf_field(); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'assessment_scheme_id', 'label' => 'Assessment scheme', 'required' => true, 'options' => ['' => 'Select scheme'] + $schemes->all()], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'due_at', 'label' => 'Evaluation deadline (Malaysia time)', 'type' => 'datetime-local', 'dateRule' => 'future', 'required' => true], ''); ?>
                    <button class="button" type="submit">Create evaluation</button>
                </form>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="dashboard-panel table-scroll">
            <table>
                <thead><tr><th>Student</th><th>Company</th><th>Cohort</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($placements as $candidate): ?>
                        <tr>
                            <td><?php echo e($candidate->student->name); ?></td>
                            <td><?php echo e($candidate->company->name); ?></td>
                            <td><?php echo e($candidate->training_period); ?></td>
                            <td><a class="button button-secondary" href="<?php echo e(route('evaluations.create', ['placement' => $candidate->id])); ?>">Choose student</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($placements->isEmpty()): ?><tr><td colspan="4">No active placements awaiting an evaluation.</td></tr><?php endif; ?>
                </tbody>
            </table>
            <?php echo $__viewRenderer->component('page-links', ['records' => $placements], ''); ?>
        </section>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
