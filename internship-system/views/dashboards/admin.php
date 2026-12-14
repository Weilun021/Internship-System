<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>

<?php $__view->section('title', 'Admin dashboard'); ?>

<?php $__view->section('content'); ?>
    <div class="dashboard-heading">
        <h1>Admin dashboard</h1>
        <a class="button" href="<?php echo e(route('admin.supervisors.create')); ?>">
            <?php echo $__viewRenderer->component('icon', ['name' => 'supervisor'], ''); ?> Create supervisor
        </a>
    </div>

    <div class="statistics-grid" aria-label="Account totals">
        <?php foreach ($statistics as $statistic): ?>
            <a class="statistic-card statistic-card-link" href="<?php echo e($statistic['url']); ?>" aria-label="<?php echo e($statistic['label'].': '.$statistic['value'].'. View accounts'); ?>">
                <div>
                    <h2><?php echo e($statistic['label']); ?></h2>
                    <p>
                        <data value="<?php echo e($statistic['value']); ?>"><?php echo e(number_format($statistic['value'])); ?></data>
                    </p>
                </div>
                <span class="statistic-icon">
                    <?php echo $__viewRenderer->component('icon', ['name' => $statistic['icon']], ''); ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="dashboard-columns">
        <div class="dashboard-stack">
            <section class="dashboard-panel">
                <div class="panel-title">
                    <h2>Recent registrations</h2>
                </div>
                <div class="table-scroll" role="region" aria-label="Recent registrations table" tabindex="0">
                    <table class="dashboard-table">
                        <caption class="visually-hidden">Five most recent accounts</caption>
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Role</th>
                                <th scope="col">Status</th>
                                <th scope="col">Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $empty1 = true; foreach ($recentAccounts as $account): $empty1 = false; ?>
                                <tr>
                                    <td><?php echo e($account->name); ?></td>
                                    <td><?php echo e($account->role->label()); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo e($account->status->value === 'active' ? 'status-active' : 'status-muted'); ?>">
                                            <?php echo e(ucfirst($account->status->value)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo e($account->created_at->format('d M Y')); ?></td>
                                </tr>
                            <?php endforeach; if ($empty1): ?>
                                <tr>
                                    <td colspan="4" class="table-empty">No accounts to display.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="dashboard-shortcuts">
                <h2>Internship tools</h2>
                <div class="shortcut-grid">
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('admin.accounts.index'), 'icon' => 'students'], 'Users'); ?>
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('opportunities.index'), 'icon' => 'briefcase'], 'Opportunities'); ?>
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('applications.index'), 'icon' => 'document'], 'Placement confirmations'); ?>
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('placements.index'), 'icon' => 'book'], 'Placements'); ?>
                </div>
            </section>
            <section class="dashboard-shortcuts">
                <h2>Assessment and reports</h2>
                <div class="shortcut-grid">
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('schemes.index'), 'icon' => 'assessment'], 'Assessment rubrics'); ?>
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('reports.index', ['type' => 'evaluations']), 'icon' => 'document'], 'Assessment results'); ?>
                    <?php echo $__viewRenderer->component('dashboard.shortcut', ['href' => route('reports.index'), 'icon' => 'document'], 'Reports'); ?>
                </div>
            </section>
            <?php echo $__viewRenderer->partial('dashboards.recent-applications', [], get_defined_vars()); ?>
        </div>

        <div class="dashboard-stack">
            <section class="dashboard-panel">
                <div class="panel-title">
                    <h2>Supervisors</h2>
                    <?php echo $__viewRenderer->component('icon', ['name' => 'supervisor'], ''); ?>
                </div>
                <ul class="supervisor-preview">
                    <?php $empty2 = true; foreach ($recentSupervisors as $supervisor): $empty2 = false; ?>
                        <li>
                            <span class="person-icon"><?php echo $__viewRenderer->component('icon', ['name' => 'user'], ''); ?></span>
                            <span><?php echo e($supervisor->name); ?></span>
                            <span
                                class="status-dot <?php echo e($supervisor->status->value === 'active' ? 'is-active' : ''); ?>"
                                role="img"
                                aria-label="<?php echo e(ucfirst($supervisor->status->value)); ?>"
                                title="<?php echo e(ucfirst($supervisor->status->value)); ?>"
                            ></span>
                        </li>
                    <?php endforeach; if ($empty2): ?>
                        <li class="muted-text">No supervisor accounts yet.</li>
                    <?php endif; ?>
                </ul>
                <a class="dashboard-text-link" href="<?php echo e(route('admin.supervisors.index')); ?>">
                    Manage supervisors <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?>
                </a>
            </section>
        </div>
    </div>
<?php $__view->stop(); ?>
