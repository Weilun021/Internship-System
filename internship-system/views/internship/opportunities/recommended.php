<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Recommended internships'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <div class="page-actions"><h1>Recommended internships</h1><a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">Browse opportunities</a></div>
    <p class="helper">Based on your saved skills, preferred positions and availability.</p>
    <div class="recommendation-grid">
        <?php $empty1 = true; foreach ($matches as $match): $empty1 = false; ?>
            <?php $vacancy = $match['vacancy']; ?>
            <article class="dashboard-panel recommended-vacancy">
                <header class="opportunity-identity">
                    <?php echo $__viewRenderer->component('company-avatar', ['opportunity' => $vacancy], ''); ?>
                    <div><h2><?php echo e($vacancy->title); ?></h2>
                    <p class="recommended-company"><?php echo e($vacancy->company->name); ?></p></div>
                </header>
                <dl class="recommended-facts">
                    <div><dt>Location</dt><dd><?php echo e($vacancy->location); ?></dd></div>
                    <div><dt>Allowance / month</dt><dd><?php echo e($vacancy->allowance !== null ? 'RM '.number_format($vacancy->allowance, 2) : 'Not specified'); ?></dd></div>
                    <div><dt>Duration</dt><dd><?php echo e($vacancy->duration ?: 'Not specified'); ?></dd></div>
                    <div><dt>Working arrangement</dt><dd><?php echo e($vacancy->working_arrangement ?: 'Not specified'); ?></dd></div>
                    <div><dt>Apply by</dt><dd><?php echo e($vacancy->closing_date?->format('d M Y') ?? 'Not specified'); ?></dd></div>
                </dl>
                <div class="recommendation-reasons"><h3>Why this matches</h3>
                    <ul class="match-reasons"><?php foreach ($match['reasons'] as $reason): ?><li><?php echo e($reason); ?></li><?php endforeach; ?></ul>
                </div>
                <div class="action-row">
                    <a class="button" href="<?php echo e(route('opportunities.show', $vacancy)); ?>">View internship</a>
                    <?php echo $__viewRenderer->partial('internship.opportunities.compare-button', ['type' => 'vacancy', 'id' => $vacancy->id], get_defined_vars()); ?>
                </div>
            </article>
        <?php endforeach; if ($empty1): ?>
            <section class="dashboard-panel"><p>No matches yet. Add your preferences and skills, or browse all opportunities.</p>
                <a class="button button-secondary" href="<?php echo e(route('profile.form')); ?>">Edit profile</a>
            </section>
        <?php endif; ?>
    </div>
</div>
<?php $__view->stop(); ?>
