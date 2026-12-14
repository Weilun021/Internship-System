<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', match (auth()->user()->role) {
    \App\Enums\UserRole::Admin => 'Placement confirmation',
    \App\Enums\UserRole::Supervisor => 'Placement review',
    default => 'Placement submission',
}); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <nav class="row-actions placement-request-navigation" aria-label="Placement navigation">
        <a class="button button-secondary" href="<?php echo e(route($fromReviews || $fromConfirmations ? 'applications.index' : 'placements.index')); ?>"><?php echo $fromReviews ? 'Back to placement reviews' : ($fromConfirmations ? 'Back to placement confirmations' : 'Back to Placements &amp; progress'); ?></a>
    </nav>
    <section class="dashboard-panel placement-review-summary">
        <header class="placement-submission-heading"><h1>Submission status</h1>
            <?php echo $__viewRenderer->component('status-chip', ['status' => $application->academic_decision], ''); ?>
        </header>
        <div class="placement-submission-identity">
            <p class="helper"><?php echo auth()->user()->role === \App\Enums\UserRole::Admin ? 'Placement confirmation' : 'Placements &amp; progress'; ?></p>
            <h2><?php echo e($application->placement_details['company_name'] ?? $application->opportunity->company->name); ?></h2>
            <p><?php echo e($application->placement_details['position'] ?? $application->opportunity->title); ?> · <?php echo e($application->student->name); ?></p>
        </div>
        <dl class="placement-detail-grid">
            <div><dt>Cohort</dt><dd><?php echo e($application->session?->name ?? 'Not provided'); ?></dd></div>
            <div><dt>Required cohort period</dt><dd><?php echo e($application->session ? $application->session->starts_on->format('d M Y').' – '.$application->session->ends_on->format('d M Y') : 'Not provided'); ?></dd></div>
            <div><dt>Academic supervisor</dt><dd><?php echo e($application->supervisor?->name ?? 'Awaiting assignment'); ?></dd></div>
            <div><dt>Last submitted</dt><dd><?php echo e($application->request_submitted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></dd></div>
        </dl>
        <?php echo $__viewRenderer->partial('internship.placements.review-feedback', [], get_defined_vars()); ?>
        <?php if ($canUpdate || (auth()->user()->role === \App\Enums\UserRole::Student && $application->offer_source !== 'external')): ?>
        <div class="row-actions">
            <?php if ($canUpdate): ?>
                <a class="button" href="<?php echo e(route('placement-submissions.edit', $application)); ?>">Edit and resubmit</a>
            <?php endif; ?>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Student && $application->offer_source !== 'external'): ?>
                <a class="button button-secondary" href="<?php echo e(route('applications.show', $application)); ?>">View application</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </section>
    <?php echo $__viewRenderer->partial('internship.placements.submission-details', [], get_defined_vars()); ?>
    <?php echo $__viewRenderer->partial('internship.placements.review-actions', [], get_defined_vars()); ?>
</div>
<?php $__view->stop(); ?>
