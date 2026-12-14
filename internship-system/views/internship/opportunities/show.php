<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', $opportunity->title); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('opportunities.index')], ''); ?>
        <header class="dashboard-panel job-heading vacancy-card-header">
            <div class="vacancy-summary">
                <div class="opportunity-identity">
                <?php echo $__viewRenderer->component('company-avatar', ['opportunity' => $opportunity], ''); ?>
                <div>
                <h1>
                    <?php echo e($opportunity->title); ?>
                </h1>
                <p>
                    <?php echo e($opportunity->company->name); ?>
                </p>
                </div>
                </div>
                <div class="opportunity-facts">
                    <span>
                        <?php echo e($opportunity->location); ?>
                    </span>
                    <?php if ($opportunity->working_arrangement): ?><span><?php echo e($opportunity->working_arrangement); ?></span><?php endif; ?>
                    <?php if ($opportunity->starts_on): ?><span>Starts <?php echo e($opportunity->starts_on->format('d M Y')); ?></span><?php endif; ?>
                    <?php if ($opportunity->allowance !== null): ?>
                        <span>
                            RM <?php echo e(number_format($opportunity->allowance, 2)); ?> / month
                        </span>
                    <?php endif; ?>
                    <?php if ($opportunity->closing_date): ?>
                        <span>
                            Closing <?php echo e($opportunity->closing_date->format('d M Y')); ?>
                        </span>
                    <?php endif; ?>
                    <?php echo $__viewRenderer->component('status-chip', ['status' => $acceptingApplications ? 'Accepting applications' : ($opportunity->status === 'needs_review' ? 'Pending verification' : 'Applications closed')], ''); ?>
                </div>
            </div>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                <?php echo $__viewRenderer->partial('internship.opportunities.actions', [
                    'savedId' => $saved?->id,
                    'appliedId' => $applicationId,
                    'available' => $acceptingApplications,
                ], get_defined_vars()); ?>
            <?php endif; ?>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Company): ?>
                <div class="vacancy-actions">
                    <a class="button button-secondary button-compact" href="<?php echo e(route('opportunities.edit', $opportunity)); ?>">Edit opportunity</a>
                    <?php echo $__viewRenderer->partial('internship.opportunities.close-button', [], get_defined_vars()); ?>
                </div>
            <?php endif; ?>
        </header>
        <div class="opportunity-layout <?php echo auth()->user()->role === \App\Enums\UserRole::Student ? 'opportunity-layout-student' : ''; ?>">
            <section class="dashboard-panel job-content">
                <section class="job-description-block">
                    <h2>Job responsibilities</h2>
                    <?php echo $__viewRenderer->component('readable-content', ['text' => $opportunity->description], ''); ?>
                </section>
                <section class="job-description-block">
                    <h2>Required skills</h2>
                    <p><?php echo e($opportunity->required_skills ?: 'Not specified'); ?></p>
                </section>
                <section class="job-description-block">
                    <h2>Internship duration</h2>
                    <p><?php echo e($opportunity->duration ?: 'Not specified'); ?></p>
                </section>
                <section class="job-description-block">
                    <h2>About <?php echo e($opportunity->company->name); ?></h2>
                    <p class="preserve-lines"><?php echo e($opportunity->company->description ?: 'No company description provided.'); ?></p>
                </section>
                <?php if ($opportunity->requirements): ?>
                    <section class="job-description-block">
                        <h2>
                            Qualifications and requirements
                        </h2>
                        <?php echo $__viewRenderer->component('readable-content', ['text' => $opportunity->requirements], ''); ?>
                    </section>
                <?php endif; ?>
            </section>
            <?php if (auth()->user()->role !== \App\Enums\UserRole::Student): ?>
            <aside class="dashboard-panel job-sidebar">
                    <h2>
                        Company
                    </h2>
                    <p>
                        <?php echo e($opportunity->company->name); ?>
                    </p>
                    <?php if ($opportunity->company->industry): ?>
                        <p>
                            <?php echo e($opportunity->company->industry); ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($opportunity->company->address): ?>
                        <p>
                            <?php echo e($opportunity->company->address); ?>
                        </p>
                    <?php endif; ?>

            </aside>
            <?php endif; ?>
        </div>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Student && ! $alreadyApplied && $acceptingApplications): ?>
            <?php echo $__viewRenderer->partial('internship.opportunities.apply', [], get_defined_vars()); ?>
        <?php endif; ?>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
            <section class="dashboard-panel">
                <h2>
                    Manage opportunity
                </h2>
                <form method="post" action="<?php echo e(route('opportunities.review', $opportunity)); ?>" class="stack">
                    <?php echo csrf_field(); ?>

                    <p>Status: <?php echo e($opportunity->status === 'needs_review' ? 'Waiting for Company verification' : ucfirst($opportunity->status)); ?></p>
                    <?php if ($opportunity->status !== 'closed'): ?>
                        <button class="button" name="status" value="closed">Close opportunity</button>
                    <?php endif; ?>
                </form>
            </section>
        <?php endif; ?>
    </div>
<?php $__view->stop(); ?>
