<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Results'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Results
        </h1>
        <?php $empty1 = true; foreach ($results as $result): $empty1 = false; ?>
            <section class="dashboard-panel">
                <h2>
                    <a href="<?php echo e(route('results.show', $result->placement)); ?>">
                        <?php echo e($result->placement->company->name); ?>
                    </a>
                </h2>
                <p>
                    <?php echo e(number_format($result->score_hundredths / 100, 2)); ?>%
                </p>
            </section>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel">
                <p>
                    No results have been released yet.
                </p>
            </section>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $results], ''); ?>
    </div>
<?php $__view->stop(); ?>
