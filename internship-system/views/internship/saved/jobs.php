<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Saved jobs'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <div class="page-actions">
            <h1>
                Saved jobs
            </h1>
            <a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">
                Browse opportunities
            </a>
        </div>
        <?php $empty1 = true; foreach ($savedJobs as $saved): $empty1 = false; ?>
            <?php
                $opportunity = $saved->opportunity;
                $savedIds = [$opportunity->id => $saved->id];
                $appliedIds = [];
                echo $__viewRenderer->partial('internship.opportunities.card', [], get_defined_vars());
            ?>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel">
                <p>
                    No saved jobs yet.
                </p>
            </section>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $savedJobs], ''); ?>
    </div>
<?php $__view->stop(); ?>
