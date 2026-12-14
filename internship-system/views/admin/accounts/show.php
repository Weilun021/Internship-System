<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Manage user'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('admin.accounts.index')], ''); ?>

        <header class="dashboard-panel managed-account-heading">
            <span class="managed-account-icon"><?php echo $__viewRenderer->component('icon', ['name' => 'user'], ''); ?></span>
            <div class="managed-account-identity">
                <h1><?php echo e($account->name); ?></h1>
                <p><?php echo e($account->email); ?></p>
            </div>
            <div class="managed-account-badges">
                <span class="status-badge status-muted"><?php echo e($account->role->label()); ?></span>
                <span  class="<?php echo e(\App\View\Attributes::classes(['status-badge', 'status-active' => $account->status === \App\Enums\AccountStatus::Active, 'status-muted' => $account->status !== \App\Enums\AccountStatus::Active])); ?>">
                    <?php echo e($account->status->label()); ?>
                </span>
            </div>
        </header>

        <section class="dashboard-panel" aria-labelledby="managed-details-heading">
            <form method="post" action="<?php echo e(route('admin.accounts.update', $account)); ?>" class="stack managed-account-form">
                <?php echo csrf_field(); ?>
                <?php echo method_field('PATCH'); ?>
                <h2 id="managed-details-heading">Account details</h2>
                <div class="form-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Full name', 'value' => $account->name, 'required' => true, 'maxlength' => '120'], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $account->email, 'required' => true, 'maxlength' => '254', 'hint' => $account->role === \App\Enums\UserRole::Student ? 'Use the Student email address in the format name@student.tarc.edu.my.' : 'Use a complete email address, for example name@example.com.'], ''); ?>
                </div>
                <?php if ($hasAcademicDetails): ?>
                    <fieldset>
                        <legend>Academic details</legend>
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $account->faculty?->value, 'required' => $account->faculty !== null, 'options' => ['' => 'Select faculty'] + $faculties], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'value' => $account->branch?->value, 'required' => $account->branch !== null, 'options' => ['' => 'Select branch'] + $branches], ''); ?>
                        </div>
                        <?php if ($account->role === \App\Enums\UserRole::Student): ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'training_session_id', 'label' => 'Cohort', 'required' => true, 'value' => $account->training_session_id, 'options' => ['' => 'Select cohort'] + ($cohorts ?? collect())->all()], ''); ?>
                            <p class="helper">A cohort correction applies to new applications. Existing applications, placements and Supervisor assignments keep their recorded cohort.</p>
                        <?php endif; ?>
                    </fieldset>
                <?php endif; ?>
                <fieldset>
                    <legend>Permissions</legend>
                    <div class="form-grid">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'role', 'label' => 'Role', 'value' => $account->role->value, 'required' => true, 'options' => $roles], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Account status', 'value' => $account->status->value, 'required' => true, 'options' => $statuses], ''); ?>
                    </div>
                </fieldset>
                <button class="button" type="submit">Save changes</button>
            </form>
        </section>

        <section class="dashboard-panel" aria-labelledby="managed-placements-heading">
            <h2 id="managed-placements-heading">Placement records</h2>
            <?php if ($placementSummary === null): ?>
                <p>The placement service is unavailable. Try again later.</p>
            <?php else: ?>
                <?php if ($placementSummary['placements']): ?>
                    <ul class="managed-placement-list">
                        <?php foreach ($placementSummary['placements'] as $placement): ?>
                            <li class="managed-placement-card">
                                <div>
                                    <p class="managed-placement-label">Cohort</p>
                                    <div class="managed-placement-title">
                                        <h3><?php echo e($placement['trainingPeriod']); ?></h3>
                                        <?php echo $__viewRenderer->component('status-chip', ['status' => $placement['lifecycleStatus']], ''); ?>
                                    </div>
                                </div>
                                <a class="button button-secondary" href="<?php echo e(route('placements.show', $placement['placementId'])); ?>">View placement</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="helper">No placement records.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

    </div>
<?php $__view->stop(); ?>
