<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Reports'); ?>
<?php $__view->push('scripts'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('css/staff-reports.css').'?v='.filemtime(public_path('css/staff-reports.css'))); ?>">
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
<div class="staff-report-page workflow-page">
    <header class="report-heading">
        <div><h1><?php echo e($report['title']); ?></h1><p><?php echo e($report['purpose']); ?></p></div>
        <div class="row-actions no-print">
            <a class="button button-secondary" href="<?php echo e(route('reports.index', array_merge(collect($filters)->except(['page', 'detail_page'])->all(), ['download' => 'csv']))); ?>">Download CSV</a>
            <button class="button button-secondary" type="button" data-print-report>Print report</button>
        </div>
    </header>
    <nav class="report-categories no-print" aria-label="Report categories" style="--report-category-count: <?php echo count($reportTypes); ?>">
        <?php $priority = 0; foreach ($reportTypes as $key => $title): $priority++; ?>
            <a href="<?php echo e(route('reports.index', collect($filters)->only(['session', 'company', 'faculty', 'supervisor'])->all() + ['type' => $key])); ?>"
                <?php if ($report['type'] === $key): ?>aria-current="page"<?php endif; ?>>
                <span class="report-priority"><?php echo e(str_pad((string) $priority, 2, '0', STR_PAD_LEFT)); ?></span><span><?php echo e($title); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <section class="dashboard-panel report-filter-panel no-print">
        <form method="get" action="<?php echo e(route('reports.index')); ?>">
            <input type="hidden" name="type" value="<?php echo e($report['type']); ?>">
            <div class="report-filter-grid">
                <?php echo $__viewRenderer->component('form-field', ['name' => 'session', 'label' => 'Cohort', 'value' => $filters['session'] ?? '', 'options' => ['' => 'All permitted cohorts'] + $sessions->all()], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '', 'options' => ['' => 'All statuses'] + $statuses], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => $report['type'] === 'company_placements' ? 'Company name' : 'Student name or matric number', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
                <div class="row-actions"><a class="button button-secondary" href="<?php echo e(route('reports.index', ['type' => $report['type']])); ?>">Clear filters</a><button class="button">Apply filters</button></div>
            </div>
            <details class="report-more-filters" <?php if (collect($filters)->only(['company', 'faculty', 'supervisor', 'from', 'to', 'kind', 'benchmark'])->filter()->isNotEmpty()): ?>open<?php endif; ?>>
                <summary>More filters</summary>
                <div class="report-filter-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'company', 'label' => 'Company', 'value' => $filters['company'] ?? '', 'options' => ['' => 'All permitted companies'] + $companies->all()], ''); ?>
                    <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $filters['faculty'] ?? '', 'options' => ['' => 'All faculties'] + collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($faculty) => [$faculty->value => $faculty->label()])->all()], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'supervisor', 'label' => 'Supervisor', 'value' => $filters['supervisor'] ?? '', 'options' => ['' => 'All supervisors'] + $supervisors->all()], ''); ?>
                    <?php endif; ?>
                    <?php if ($report['type'] === 'weekly_submissions'): ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'kind', 'label' => 'Submission type', 'value' => $filters['kind'] ?? '', 'options' => ['' => 'Logbooks and reports', 'logbook' => 'Logbooks', 'report' => 'Reports']], ''); ?>
                    <?php endif; ?>
                    <?php if (in_array($report['type'], ['student_applications', 'weekly_submissions'], true)): ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'from', 'label' => 'From date (Malaysia)', 'type' => 'date', 'value' => $filters['from'] ?? ''], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'to', 'label' => 'Until date (Malaysia)', 'type' => 'date', 'value' => $filters['to'] ?? ''], ''); ?>
                    <?php endif; ?>
                    <?php if ($report['type'] === 'internship_completion'): ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'benchmark', 'label' => 'Low-score benchmark (%)', 'type' => 'number', 'min' => '0', 'max' => '100', 'step' => '0.01', 'value' => $filters['benchmark'] ?? ''], ''); ?>
                    <?php endif; ?>
                </div>
            </details>
        </form>
    </section>
    <p class="report-context">Cohort: <strong><?php echo e($sessions->get($filters['session'] ?? null, 'All permitted cohorts')); ?></strong> · Generated <?php echo e(now('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?> (Malaysia)</p>
    <section class="report-metrics" aria-label="Report summary">
        <?php foreach ($report['metrics'] as $metric): ?>
            <article class="report-metric">
                <span><?php echo e($metric['label']); ?></span>
                <strong><?php echo e(is_int($metric['value']) ? number_format($metric['value']) : ($metric['value'] ?? 'Not available')); ?></strong>
                <?php if ($metric['hint']): ?><small><?php echo e($metric['hint']); ?></small><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
    <div class="report-charts">
        <?php foreach ($report['charts'] as $chartIndex => $chart): ?>
            <?php echo $__viewRenderer->partial('reports.chart', ['chart' => $chart, 'donut' => $chartIndex === 0 && count($chart['items']) <= 8 && $chart['unit'] !== '%'], get_defined_vars()); ?>
        <?php endforeach; ?>
    </div>
    <?php foreach ($report['tables'] as $index => $table): ?>
        <section class="dashboard-panel report-table-panel">
            <div class="report-table-heading"><h2><?php echo e($table['title']); ?></h2><span><?php echo e(trans_choice(':count record|:count records', $table['pagination']->total())); ?></span></div>
            <?php if ($table['note']): ?><p class="helper"><?php echo e($table['note']); ?></p><?php endif; ?>
            <?php if ($table['rows']): ?>
                <div class="table-scroll" tabindex="0" role="region" aria-label="<?php echo e($table['title']); ?>">
                    <table class="record-table"><thead><tr>
                        <?php foreach (array_keys($table['rows'][0]) as $column): ?><th scope="col"><?php echo e($column); ?></th><?php endforeach; ?>
                    </tr></thead><tbody>
                        <?php foreach ($table['rows'] as $row): ?><tr>
                            <?php foreach ($row as $column => $value): ?>
                                <td><?php if (in_array($column, ['Status', 'Review', 'Evaluation', 'Result release'], true)): ?>
                                    <?php echo $__viewRenderer->component('status-chip', ['status' => (string) $value], ''); ?>
                                <?php else: ?><?php echo e($value === '' || $value === null ? 'Not provided' : \App\Support\DateDisplay::value($value)); ?><?php endif; ?></td>
                            <?php endforeach; ?>
                        </tr><?php endforeach; ?>
                    </tbody></table>
                </div>
                <?php echo $__viewRenderer->component('page-links', ['records' => $table['pagination']], ''); ?>
            <?php else: ?><p class="report-empty">No matching records. Adjust the cohort or filters to view available data.</p><?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
<?php $__view->stop(); ?>
