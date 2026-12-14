<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Internship sessions'); ?>

<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php $showDeleted = $showDeleted ?? false; ?>
        <div class="page-actions">
            <h1><?php echo $showDeleted ? 'Deleted cohorts' : 'Internship sessions'; ?></h1>
            <a class="button button-secondary" href="<?php echo e(route('sessions.index', $showDeleted ? [] : ['view' => 'deleted'])); ?>"><?php echo $showDeleted ? 'Back to cohorts' : 'Deleted cohorts'; ?></a>
        </div>
        <?php if (! $showDeleted): ?>
        <details class="dashboard-panel cohort-create">
            <summary>
                Create session
            </summary>
            <form method="post" action="<?php echo e(route('sessions.store')); ?>" class="stack">
                <?php echo csrf_field(); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Cohort', 'required' => true], ''); ?>
                <div class="form-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'starts_on', 'label' => 'Start date', 'type' => 'date', 'dateRule' => 'tomorrow', 'required' => true], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'ends_on', 'label' => 'End date', 'type' => 'date', 'dateRule' => 'after-day', 'startField' => 'starts_on', 'required' => true], ''); ?>
                </div>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'remark', 'label' => 'Remark', 'type' => 'textarea', 'maxlength' => '2000'], ''); ?>
                    <button class="button">
                        Create session
                    </button>
                </form>
            </details>
        <?php endif; ?>
            <?php $empty1 = true; foreach ($sessions as $session): $empty1 = false; ?>
                <section class="dashboard-panel">
                    <h2>
                        Summary
                    </h2>
                    <dl class="record-summary">
                        <div>
                            <dt>
                                Cohort
                            </dt>
                            <dd>
                                <?php echo e($session->name); ?>
                            </dd>
                        </div>
                        <div>
                            <dt>
                                Intern period
                            </dt>
                            <dd>
                                <?php echo e($session->starts_on->format('d M Y')); ?> – <?php echo e($session->ends_on->format('d M Y')); ?>
                            </dd>
                        </div>
                        <div>
                            <dt>
                                Status
                            </dt>
                            <dd>
                                <?php echo e(ucfirst($session->status)); ?>
                            </dd>
                        </div>
                        <div>
                            <dt>
                                Remark
                            </dt>
                            <dd>
                                <?php echo e($session->remark ?: 'Not provided'); ?>
                            </dd>
                        </div>
                    </dl>
                    <div class="row-actions cohort-actions">
                        <?php if ($session->status === 'deleted'): ?>
                            <form method="post" action="<?php echo e(route('sessions.restore', $session)); ?>">
                                <?php echo csrf_field(); ?><button class="button">Restore cohort</button>
                            </form>
                        <?php elseif ($session->status === 'archived'): ?>
                            <form method="post" action="<?php echo e(route('sessions.unarchive', $session)); ?>">
                                <?php echo csrf_field(); ?><button class="button button-secondary">Unarchive session</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="<?php echo e(route('sessions.archive', $session)); ?>">
                                <?php echo csrf_field(); ?>
                                <button class="button button-secondary">Archive session</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($session->status !== 'deleted'): ?>
                            <form method="post" action="<?php echo e(route('sessions.destroy', $session)); ?>"
                                data-confirm-action="Delete cohort" data-confirm-tone="danger" data-confirm-message="Move this cohort to Deleted cohorts? Applications, placements, assignments and assessment records will be kept. You can restore the cohort later.">
                                <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?>
                                <button class="button danger-action">Delete cohort</button>
                            </form>
                        <?php endif; ?>
                        <a class="button button-secondary" href="<?php echo e(route('schemes.index', ['session' => $session->id])); ?>">
                            Assessment rubrics
                        </a>
                    </div>
                </section>
            <?php endforeach; if ($empty1): ?>
                <p class="empty-state">
                    No internship sessions yet.
                </p>
            <?php endif; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $sessions]); ?>
        </div>
    <?php $__view->stop(); ?>
