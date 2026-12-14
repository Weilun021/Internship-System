<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>
<?php $reportTitle = match (auth()->user()->role) { \App\Enums\UserRole::Student => 'My records', \App\Enums\UserRole::Company => 'Recruitment reports', default => 'Management reports' }; ?>
<?php $__view->section('title', $reportTitle); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/report-filters.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            <?php echo e($reportTitle); ?>
        </h1>
        <section class="dashboard-panel no-print">
            <form method="get" class="stack" data-report-filters data-status-options="<?php echo e(json_encode($reportStatuses)); ?>">
                <div class="form-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'type', 'label' => 'Report', 'value' => $type, 'options' => $reportTypes], ''); ?>
                    <div class="workflow-field" <?php if ($type === 'opportunities'): ?> hidden <?php endif; ?>>
                        <label for="report-cohort">Cohort</label>
                        <select id="report-cohort" name="session" data-native-select <?php echo ($type === 'opportunities') ? ' disabled' : ''; ?>>
                            <option value="">All cohorts</option>
                            <?php foreach ($sessions as $id => $name): ?>
                                <option value="<?php echo e($id); ?>" <?php echo ((string) ($filters['session'] ?? '') === (string) $id) ? ' selected' : ''; ?>><?php echo e($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '', 'options' => ['' => 'All statuses'] + $reportStatuses[$type]], ''); ?>
                </div>
                <details <?php if (collect($filters)->only(['company', 'from', 'to', 'faculty'])->filter()->isNotEmpty()): ?> open <?php endif; ?>>
                    <summary>More filters</summary>
                    <div class="form-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'company', 'label' => 'Company', 'value' => $filters['company'] ?? '', 'options' => ['' => 'All companies'] + $companies->all()], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'from', 'label' => 'Created from', 'type' => 'date', 'value' => $filters['from'] ?? ''], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'to', 'label' => 'Created to', 'type' => 'date', 'value' => $filters['to'] ?? ''], ''); ?>
                    <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $filters['faculty'] ?? '', 'options' => ['' => 'All faculties'] + collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($item) => [$item->value => $item->label()])->all()], ''); ?>

                    <?php endif; ?>
                    </div>
                </details>
                <div class="action-row search-actions">
                    <a class="button button-secondary" href="<?php echo e(route('reports.index', ['type' => $type])); ?>">Clear filters</a>
                    <button class="button">
                        Preview
                    </button>
                    <button class="button button-secondary" name="download" value="csv">
                        Download CSV
                    </button>
                    <button class="button button-secondary" type="button" data-print-report>
                        Print page
                    </button>
                </div>
            </form>
        </section>
        <section class="dashboard-panel">
            <h2>
                <?php echo e(['applications' => 'Applications', 'placements' => 'Placements', 'progress' => 'Student submissions', 'evaluations' => 'Assessment results', 'opportunities' => 'Opportunities'][$type]); ?> · <?php echo e(trans_choice(':count record|:count records', $rowCount)); ?>
            </h2>
            <div class="table-scroll">
                <table class="workflow-table record-table">
                    <?php if ($rows): ?>
                        <thead>
                            <tr>
                                <?php foreach (array_keys($rows[0]) as $column): ?>
                                    <th>
                                        <?php echo e($column); ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                    <?php endif; ?>
                    <tbody>
                        <?php $empty1 = true; foreach ($rows as $row): $empty1 = false; ?>
                            <tr>
                                <?php foreach ($row as $value): ?>
                                    <td>
                                        <?php echo e(\App\Support\DateDisplay::value($value)); ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; if ($empty1): ?>
                            <tr>
                                <td>
                                    No matching records.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="no-print">
                <?php echo $__viewRenderer->component('page-links', ['records' => $pagination], ''); ?>
            </div>
        </section>
        <section class="report-activity no-print" aria-labelledby="report-activity-heading">
            <header>
                <h2 id="report-activity-heading">Current activity</h2>
                <p class="helper">Bars compare counts within each group. Report filters apply to the table.</p>
            </header>
            <div class="summary-grid">
                <?php foreach ($activityCharts as $chart): ?>
                    <section class="dashboard-panel activity-group" data-module="<?php echo e($chart['module']); ?>">
                        <h3>
                            <span class="activity-icon">
                                <?php echo $__viewRenderer->component('icon', ['name' => ['placements' => 'briefcase', 'progress' => 'book', 'evaluations' => 'assessment'][$chart['module']]], ''); ?>
                            </span>
                            <?php echo e($chart['title']); ?>
                        </h3>
                        <?php if (! $chart['items']): ?>
                            <p class="muted-text">Summary temporarily unavailable.</p>
                        <?php else: ?>
                            <dl class="activity-chart">
                                <?php foreach ($chart['items'] as $item): ?>
                                    <div>
                                        <dt><?php echo e($item['label']); ?></dt>
                                        <dd>
                                            <strong><?php echo e(number_format($item['count'])); ?></strong>
                                            <span class="activity-track" aria-hidden="true">
                                                <span style="width: <?php echo e($item['width']); ?>%"></span>
                                            </span>
                                        </dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
<?php $__view->stop(); ?>
