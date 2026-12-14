<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Saved searches'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <div class="page-actions">
            <h1>
                Saved searches
            </h1>
            <a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">
                Browse opportunities
            </a>
        </div>
        <?php $empty1 = true; foreach ($savedSearches as $saved): $empty1 = false; ?>
            <article class="dashboard-panel listing-card">
                <div>
                    <h2>
                        <a href="<?php echo e(route('opportunities.index', $saved->filters)); ?>">
                            <?php echo e($saved->label); ?>
                        </a>
                    </h2>
                    <p>
                        <?php echo e($saved->filters['location'] ?? 'All locations'); ?> · <?php echo e(ucfirst($saved->filters['availability'] ?? 'all')); ?>
                    </p>
                </div>
                <form method="post" action="<?php echo e(route('saved-searches.destroy', $saved)); ?>">
                    <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                    <button class="button button-secondary">
                        Remove
                    </button>
                </form>
            </article>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel">
                <p>
                    No saved searches yet. Save a search from Opportunities.
                </p>
            </section>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $savedSearches], ''); ?>
    </div>
<?php $__view->stop(); ?>
