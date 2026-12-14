<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Users'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Users
        </h1>
        <form method="post" action="<?php echo e(route('admin.accounts.search')); ?>" class="workflow-filters">
            <?php echo csrf_field(); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Search name or email', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'role', 'label' => 'Role', 'value' => $filters['role'] ?? '', 'options' => ['' => 'All roles'] + collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all()], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '', 'options' => ['' => 'All statuses'] + collect($statuses)->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()], ''); ?>
                    <button class="button" type="submit">
                        Search
                    </button>
                </form>
                <section class="dashboard-panel table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Email
                                </th>
                                <th>
                                    Role
                                </th>
                                <th>
                                    Status
                                </th>
                                <th>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $empty1 = true; foreach ($accounts as $account): $empty1 = false; ?>
                                <tr>
                                    <td>
                                        <?php echo e($account->name); ?>
                                    </td>
                                    <td>
                                        <?php echo e($account->email); ?>
                                    </td>
                                    <td>
                                        <?php echo e($account->role->label()); ?>
                                    </td>
                                    <td>
                                        <?php echo e($account->status->label()); ?>
                                    </td>
                                    <td>
                                        <a class="button button-compact" href="<?php echo e(route('admin.accounts.show', $account)); ?>">
                                            Manage
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; if ($empty1): ?>
                                <tr>
                                    <td colspan="5">
                                        No matching users.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <?php echo $__viewRenderer->component('page-links', ['records' => $accounts], ''); ?>
                </section>
            </div>
        <?php $__view->stop(); ?>
