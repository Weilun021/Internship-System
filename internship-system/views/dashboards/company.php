<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Company dashboard'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page company-home">
    <header class="company-home-header">
        <div>
            <h1><?php echo e($companyProfile?->name ?: 'Company dashboard'); ?></h1>
            <?php if ($companyProfile): ?>
                <?php echo $__viewRenderer->component('status-chip', ['status' => $companyProfile->verification_status, 'label' => 'Verification: '.ucfirst(str_replace('_', ' ', $companyProfile->verification_status))], ''); ?>
            <?php endif; ?>
        </div>
        <div class="action-row">
            <a class="button" href="<?php echo e(route('opportunities.create')); ?>">Create opportunity</a>
            <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">View applicants</a>
        </div>
    </header>
    <?php if (! $companyProfile || $companyProfile->verification_status !== 'approved'): ?>
        <div class="company-verification-notice">
            <p><?php echo $companyProfile ? 'Your vacancies stay hidden until Company verification is approved.' : 'Complete your Company information and submit the registration PDF for verification.'; ?></p>
            <a class="button button-secondary button-compact" href="<?php echo e(route('companies.index')); ?>">Company verification</a>
        </div>
    <?php endif; ?>
    <section aria-labelledby="hiring-title">
        <h2 id="hiring-title">Recruitment overview</h2>
        <div class="hiring-metrics">
            <?php foreach ($hiringCounts as $label => $count): ?>
                <a class="hiring-metric-link" href="<?php echo e($hiringLinks[$label]); ?>" aria-label="<?php echo e($label.': '.$count.'. View applicants'); ?>">
                    <span class="hiring-metric-label"><?php echo e($label); ?></span><strong class="hiring-metric-count"><?php echo e($count); ?></strong>
                    <span class="hiring-metric-action">View applicants <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <div class="company-home-columns">
        <section class="dashboard-panel">
            <h2>Recent applicants</h2>
            <?php foreach ($recentApplications as $application): ?>
                <article class="company-dashboard-row">
                    <div><h3><?php echo e($application->candidate_snapshot['name'] ?? $application->student->name); ?></h3>
                        <p><?php echo e($application->opportunity->title); ?></p>
                        <small>Applied <?php echo e($application->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></small>
                    </div>
                    <div class="company-row-actions">
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $application->recruitmentStatus()], ''); ?>
                        <a class="button button-secondary button-compact" href="<?php echo e(route('applications.show', $application)); ?>">Review</a>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if ($recentApplications->isEmpty()): ?><p class="helper">No applications yet.</p><?php endif; ?>
        </section>
        <section class="dashboard-panel">
            <h2>Upcoming interviews</h2>
            <?php foreach ($upcomingInterviews as $interview): ?>
                <article class="company-dashboard-row">
                    <div><h3><?php echo e($interview->application->student->name); ?></h3>
                        <p><?php echo e($interview->application->opportunity->title); ?></p>
                        <strong class="interview-dashboard-time"><?php echo e($interview->scheduled_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></strong>
                        <small>Malaysia time · <?php echo e($interview->method); ?></small>
                    </div>
                    <a class="button button-secondary button-compact" href="<?php echo e(route('applications.show', $interview->internship_application_id)); ?>">View interview</a>
                </article>
            <?php endforeach; ?>
            <?php if ($upcomingInterviews->isEmpty()): ?><p class="helper">No upcoming interviews.</p><?php endif; ?>
        </section>
    </div>
    <div class="company-home-columns">
        <section class="dashboard-panel">
            <div class="page-actions"><h2>Vacancies</h2><a class="button button-secondary button-compact" href="<?php echo e(route('opportunities.index')); ?>">Manage opportunities</a></div>
            <dl class="company-vacancy-counts">
                <?php foreach (['open' => 'Open', 'needs_review' => 'Pending verification', 'closed' => 'Closed'] as $key => $label): ?>
                    <div><dt><?php echo e($label); ?></dt><dd><?php echo e($vacancyCounts->get($key, 0)); ?></dd></div>
                <?php endforeach; ?>
            </dl>
        </section>
        <section class="dashboard-panel">
            <h2>Company tools</h2>
            <div class="company-tool-actions">
                <a class="button" href="<?php echo e(route('companies.index')); ?>">Edit company information</a>
                <?php if ($companyProfile?->verification_status === 'approved'): ?>
                    <a class="button button-secondary" href="<?php echo e(route('talent.index')); ?>">Browse student talent</a>
                <?php endif; ?>
                <a class="button button-secondary" href="<?php echo e(route('placements.index')); ?>">Intern records</a>
                <a class="button button-secondary" href="<?php echo e(route('notices.index')); ?>">Updates (<?php echo e($activityCounts[2]['value']); ?> unread)</a>
            </div>
        </section>
    </div>
</div>
<?php $__view->stop(); ?>
