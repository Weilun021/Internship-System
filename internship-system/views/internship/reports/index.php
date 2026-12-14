<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Reports'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Reports
        </h1>
        <?php $empty1 = true; foreach ($placements as $placement): $empty1 = false; ?>
            <section class="dashboard-panel">
                <h2>
                    <?php echo e($placement->company->name); ?>
                </h2>
                <div class="action-row">
                    <a class="button" href="<?php echo e(route('submissions.create', ['placement' => $placement, 'kind' => 'report', 'report_category' => 'interim'])); ?>">
                        Submit progress report
                    </a>
                    <a class="button button-secondary" href="<?php echo e(route('submissions.create', ['placement' => $placement, 'kind' => 'report', 'report_category' => 'final'])); ?>">
                        Submit final report
                    </a>
                </div>
            </section>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel">
                <p>
                    Report submission becomes available when your confirmed internship is active.
                </p>
            </section>
        <?php endif; ?>
        <section class="dashboard-panel">
            <h2>
                Submitted reports and drafts
            </h2>
            <?php $empty2 = true; foreach ($reports as $report): $empty2 = false; ?>
                <div class="record-row">
                    <a href="<?php echo e(route('submissions.show', $report)); ?>">
                        <?php echo e($report->title); ?>
                    </a>
                    <span>
                        <?php echo e($report->report_category === 'final' ? 'Final report' : 'Progress report'); ?> · <?php echo e(ucfirst(str_replace('_', ' ', $report->status))); ?>
                    </span>
                </div>
            <?php endforeach; if ($empty2): ?>
                <p>
                    No reports yet.
                </p>
            <?php endif; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $reports], ''); ?>
        </section>
    </div>
<?php $__view->stop(); ?>
