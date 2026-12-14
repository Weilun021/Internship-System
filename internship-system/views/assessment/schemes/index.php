<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Assessment rubrics'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php if ($cohort): ?>
            <?php echo $__viewRenderer->component('back-link', ['href' => route('sessions.index')], ''); ?>
        <?php endif; ?>
        <div class="page-actions">
            <div>
                <h1>Assessment rubrics</h1>
                <?php if ($cohort): ?>
                    <p class="helper"><?php echo e($cohort->name); ?></p>
                <?php endif; ?>
            </div>
            <a class="button" href="<?php echo e(route('schemes.rubric.create', $cohort ? ['session' => $cohort->id] : [])); ?>">Create rubric</a>
        </div>
        <?php $empty1 = true; foreach ($schemes as $scheme): $empty1 = false; ?>
            <section class="dashboard-panel rubric-row rubric-list-card">
                <div>
                    <div class="rubric-card-heading">
                        <h2><?php echo e($scheme->session->name); ?></h2>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $scheme->status === 'published' ? 'approved' : 'pending', 'label' => ucfirst($scheme->status)], ''); ?>
                    </div>
                    <p><?php echo e($scheme->name); ?></p>
                    <p class="helper"><?php echo e($scheme->criteria_count); ?> criteria · <?php echo e((int) $scheme->criteria_sum_maximum_score); ?> marks<?php if ($scheme->publication_number): ?> · Version <?php echo e($scheme->publication_number); ?><?php endif; ?></p>
                </div>
                <div class="row-actions">
                <a class="button button-secondary" href="<?php echo e(route('schemes.rubric', $scheme)); ?>">
                    <?php echo e($scheme->status === 'draft' ? 'Edit rubric' : 'View rubric'); ?>
                </a>
                    <?php echo $__viewRenderer->component('rubric-remove', ['scheme' => $scheme], ''); ?>
                </div>
            </section>
        <?php endforeach; if ($empty1): ?>
            <p class="empty-state">No rubrics yet.</p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $schemes], ''); ?>
    </div>
<?php $__view->stop(); ?>
