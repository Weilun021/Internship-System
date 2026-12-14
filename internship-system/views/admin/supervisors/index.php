<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Supervisors'); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/supervisor-delete.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <div class="page-actions">
            <h1><?php echo e($deleted ? 'Deleted supervisors' : 'Supervisors'); ?></h1>
            <div class="action-row">
                <a class="button button-secondary" href="<?php echo e(route('admin.supervisors.index', $deleted ? [] : ['deleted' => 1])); ?>">
                    <?php echo e($deleted ? 'Current supervisors' : 'Deleted supervisors'); ?>
                </a>
                <?php if (! ($deleted)): ?>
                    <a class="button" href="<?php echo e(route('admin.supervisors.create')); ?>">Create supervisor</a>
                <?php endif; ?>
            </div>
        </div>
        <section class="dashboard-panel">
            <div
                class="table-scroll"
                tabindex="0"
                role="region"
                aria-label="<?php echo e($deleted ? 'Deleted supervisors' : 'Supervisors'); ?>"
            >
                <table class="record-table supervisor-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Email</th>
                            <th scope="col">Faculty</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Email verification</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $empty1 = true; foreach ($supervisors as $supervisor): $empty1 = false; ?>
                            <tr>
                                <th scope="row"><?php echo e($supervisor->name); ?></th>
                                <td><?php echo e($supervisor->email); ?></td>
                                <td><?php echo e($supervisor->faculty?->value ?? '—'); ?></td>
                                <td><?php echo e($supervisor->branch?->label() ?? '—'); ?></td>
                                <td><?php echo e($supervisor->hasVerifiedEmail() ? 'Verified' : 'Pending'); ?></td>
                                <td><?php echo e($deleted ? 'Deleted' : ucfirst($supervisor->status->value)); ?></td>
                                <td>
                                    <div class="row-actions">
                                        <a
                                             class="<?php echo e(\App\View\Attributes::classes(['button', 'compact-action', 'button-secondary' => $deleted])); ?>"
                                            href="<?php echo e(route('admin.supervisors.show', $supervisor)); ?>"
                                        >
                                            <?php echo e($deleted ? 'View' : 'Edit'); ?>
                                        </a>
                                        <?php if (! ($deleted)): ?>
                                            <a
                                                class="button compact-action danger-action"
                                                href="<?php echo e(route('admin.supervisors.delete-confirm', $supervisor)); ?>"
                                                data-supervisor-delete="<?php echo e(route('admin.supervisors.destroy', $supervisor)); ?>"
                                                data-supervisor-name="<?php echo e($supervisor->name); ?>"
                                            >
                                                Delete
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; if ($empty1): ?>
                            <tr><td colspan="7">No supervisors to display.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php echo $__viewRenderer->component('page-links', ['records' => $supervisors], ''); ?>
        </section>
    </div>
    <?php if (! ($deleted)): ?>
        <dialog class="confirmation-dialog" data-supervisor-dialog aria-labelledby="delete-supervisor-title">
            <h2 id="delete-supervisor-title">Delete supervisor?</h2>
            <p>Delete <strong data-supervisor-name></strong>? You can restore this account from Deleted supervisors.</p>
            <form method="post" data-delete-form>
                <?php echo csrf_field(); ?>
                <?php echo method_field('DELETE'); ?>
                <div class="row-actions">
                    <button class="button button-secondary" type="button" data-cancel-delete autofocus>Cancel</button>
                    <button class="button danger-action" type="submit" name="confirm_delete" value="1">Delete supervisor</button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
<?php $__view->stop(); ?>
