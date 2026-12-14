<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Opportunities'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <div class="page-actions">
            <h1>
                Opportunities
            </h1>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Company): ?>
                <a class="button" href="<?php echo e(route('opportunities.create')); ?>">
                    Add opportunity
                </a>
            <?php elseif (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                <div class="action-row">
                    <a class="button button-secondary" href="<?php echo e(route('opportunities.recommended')); ?>">Recommended</a>
                    <a class="button button-secondary" href="<?php echo e(route('opportunities.compare')); ?>">Compare (<?php echo e(count(session('comparison', []))); ?>)</a>
                </div>
            <?php endif; ?>
        </div>
        <form method="get" action="<?php echo e(route('opportunities.index')); ?>" class="dashboard-panel search-grid opportunity-search <?php echo auth()->user()->role === \App\Enums\UserRole::Company ? 'company-opportunity-search' : ''; ?>">
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => auth()->user()->role === \App\Enums\UserRole::Company ? 'Position' : 'Position or company', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'location', 'label' => 'Location', 'value' => $filters['location'] ?? '', 'maxlength' => '120'], ''); ?>

            <div class="action-row search-actions">
                <?php if (! empty($filters['q']) || ! empty($filters['location'])): ?>
                    <a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">Clear filters</a>
                <?php endif; ?>
                <button class="button">
                    Search
                </button>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                    <button class="button button-secondary" formmethod="post" formaction="<?php echo e(route('saved-searches.store')); ?>" name="_token" value="<?php echo e(csrf_token()); ?>">
                        Save search
                    </button>
                <?php endif; ?>
            </div>
        </form>
        <?php $empty1 = true; foreach ($opportunities as $opportunity): $empty1 = false; ?>
            <?php echo $__viewRenderer->partial('internship.opportunities.card', [], get_defined_vars()); ?>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel">
                <p>
                    No opportunities found.
                </p>
            </section>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $opportunities], ''); ?>
    </div>
<?php $__view->stop(); ?>
