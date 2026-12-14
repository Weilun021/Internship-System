<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Active accounts'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions">
        <h1>Active accounts</h1>
        <a class="button button-secondary" href="<?php echo e(route('workspace.admin')); ?>">Back to dashboard</a>
    </header>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr><td><?php echo e($account->name); ?></td><td><?php echo e($account->email); ?></td>
                        <td><?php echo e($account->role->label()); ?></td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $account->status->value], ''); ?></td></tr>
                <?php endforeach; ?>
                <?php if ($accounts->isEmpty()): ?><tr><td colspan="4">No active accounts.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $accounts], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
