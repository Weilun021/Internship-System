<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Talent profile'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <?php echo $__viewRenderer->component('back-link', ['href' => route('talent.index')], ''); ?><h1><?php echo e($student->name); ?></h1>
    <section class="dashboard-panel"><h2>Recruitment profile</h2>
        <?php echo $__viewRenderer->partial('internship.applications.candidate', [], get_defined_vars()); ?>
    </section>
    <section class="dashboard-panel"><h2>Shared resume</h2><div class="document-entry"><strong><?php echo e($resume->displayName()); ?></strong>
        <?php echo $__viewRenderer->component('document-actions', ['name' => $resume->displayName(), 'download' => route('talent.resume', $student), 'preview' => $resume->isPdf() ? route('talent.resume', [$student, 'view' => 1]) : null, 'showDownloadLabel' => true], ''); ?></div>
    </section>
    <section class="dashboard-panel"><h2>Invite to apply</h2>
        <?php if ($vacancies->isNotEmpty()): ?>
            <form method="post" action="<?php echo e(route('talent.invite', $student)); ?>" class="stack"><?php echo csrf_field(); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'opportunity_id', 'label' => 'Open vacancy', 'options' => $vacancies->all(), 'required' => true], ''); ?>
                <button class="button">Send invitation</button>
            </form>
        <?php else: ?>
            <p>No open vacancies are available for a new invitation to this student.</p>
        <?php endif; ?>
    </section>
</div>
<?php $__view->stop(); ?>
