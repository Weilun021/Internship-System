<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $supervisor->name); ?>
<?php $__view->section('content'); ?>
    <?php
        $faculties = collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($faculty) => [$faculty->value => $faculty->label()])->all();
        $branches = collect(\App\Enums\Branch::cases())->mapWithKeys(fn ($branch) => [$branch->value => $branch->label()])->all();
    ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('admin.supervisors.index', $supervisor->trashed() ? ['deleted' => 1] : [])], ''); ?>
        <h1><?php echo e($supervisor->name); ?></h1>
        <section class="dashboard-panel stack">
            <?php if ($supervisor->trashed()): ?>
                <p><?php echo e($supervisor->email); ?> · Deleted</p>
                <form method="post" action="<?php echo e(route('admin.supervisors.restore', $supervisor)); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="button">Restore supervisor</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?php echo e(route('admin.supervisors.update', $supervisor)); ?>" class="stack">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PATCH'); ?>
                    <div class="form-grid supervisor-detail-fields">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Full name', 'value' => $supervisor->name, 'required' => true, 'maxlength' => '120'], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $supervisor->email, 'required' => true], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Account status', 'value' => $supervisor->status->value, 'required' => true, 'options' => collect(\App\Enums\AccountStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $supervisor->faculty?->value, 'required' => true, 'options' => ['' => 'Select faculty'] + $faculties], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'value' => $supervisor->branch?->value, 'required' => true, 'options' => ['' => 'Select branch'] + $branches], ''); ?>
                    </div>
                    <div class="form-grid">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'training_session_id', 'label' => 'Cohort', 'options' => ['' => 'Select a cohort to change its limit'] + $sessions->all()], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'capacity', 'label' => 'Student limit', 'type' => 'number', 'min' => '0', 'step' => '1'], ''); ?>
                    </div>
                    <div class="action-row"><button class="button">Save changes</button></div>
                </form>
            <?php endif; ?>
        </section>
        <?php if (! $supervisor->trashed() && $capacities->isNotEmpty()): ?>
            <section class="dashboard-panel" aria-labelledby="cohort-capacity-title">
                <h2 id="cohort-capacity-title">Cohort capacity</h2>
                <dl class="supervisor-capacity-list">
                    <?php foreach ($capacities as $capacity): ?>
                        <div class="supervisor-capacity-card">
                            <dt><?php echo e($capacity['cohort']); ?></dt>
                            <dd><span class="supervisor-capacity-value"><?php echo e($capacity['limit']); ?></span><span>Student limit</span></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endif; ?>
        <section class="dashboard-panel">
            <h2>Assigned students</h2>
            <div class="table-scroll">
                <table class="record-table">
                    <thead>
                        <tr><th scope="col">Student</th><th scope="col">Student ID</th><th scope="col">Email</th>
                            <th scope="col">Faculty</th><th scope="col">Branch</th><th scope="col">Cohort</th></tr>
                    </thead>
                    <tbody>
                        <?php $empty1 = true; foreach ($assignments as $assignment): $empty1 = false; ?>
                            <tr>
                                <td><a href="<?php echo e(route('admin.accounts.show', $assignment->student)); ?>"><?php echo e($assignment->student->name); ?></a></td>
                                <td><?php echo e($assignment->student->student_id ?? '—'); ?></td>
                                <td><?php echo e($assignment->student->email); ?></td>
                                <td><?php echo e($assignment->student->faculty?->value ?? '—'); ?></td>
                                <td><?php echo e($assignment->student->branch?->label() ?? '—'); ?></td>
                                <td><?php echo e($assignment->session->name); ?></td>
                            </tr>
                        <?php endforeach; if ($empty1): ?>
                            <tr><td colspan="6">No students assigned.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php echo $__viewRenderer->component('page-links', ['records' => $assignments], ''); ?>
        </section>
    </div>
<?php $__view->stop(); ?>
