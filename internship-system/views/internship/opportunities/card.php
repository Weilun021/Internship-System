<!-- Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. -->
<article class="dashboard-panel listing-card opportunity-card">
    <header class="vacancy-card-header">
        <div class="vacancy-summary">
            <div class="opportunity-identity">
            <?php echo $__viewRenderer->component('company-avatar', ['opportunity' => $opportunity], ''); ?>
            <div>
            <h2>
                <a href="<?php echo e(route('opportunities.show', $opportunity)); ?>">
                    <?php echo e($opportunity->title); ?>
                </a>
            </h2>
            <p>
                <?php echo e($opportunity->company->name); ?> · <?php echo e($opportunity->location); ?>
            </p>
            </div>
            </div>
            <div class="opportunity-facts">
                <?php if ($opportunity->duration): ?><span><?php echo e($opportunity->duration); ?></span><?php endif; ?>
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
                <?php echo $__viewRenderer->component('status-chip', ['status' => in_array($opportunity->id, $availableIds, true) ? 'Accepting applications' : ($opportunity->status === 'needs_review' ? 'Pending verification' : 'Applications closed')], ''); ?>
            </div>
        </div>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
            <?php echo $__viewRenderer->partial('internship.opportunities.actions', [
                'savedId' => $savedIds[$opportunity->id] ?? null,
                'appliedId' => $appliedIds[$opportunity->id] ?? null,
                'available' => in_array($opportunity->id, $availableIds, true),
            ], get_defined_vars()); ?>
        <?php elseif (auth()->user()->role === \App\Enums\UserRole::Company && $opportunity->company->user_id === auth()->user()->id): ?>
            <div class="vacancy-actions">
                <a class="button button-secondary button-compact" href="<?php echo e(route('opportunities.edit', $opportunity)); ?>">Edit opportunity</a>
                <?php echo $__viewRenderer->partial('internship.opportunities.close-button', [], get_defined_vars()); ?>
            </div>
        <?php endif; ?>
    </header>
    <details class="listing-description opportunity-details"><summary>Job details</summary>
        <dl class="job-facts">
            <?php foreach (['About the company' => $opportunity->company->description, 'Responsibilities' => $opportunity->description,
                'Required skills' => $opportunity->required_skills, 'Requirements' => $opportunity->requirements,
                'Internship duration' => $opportunity->duration, 'Working arrangement' => $opportunity->working_arrangement,
                'Internship start date' => $opportunity->starts_on?->format('d M Y'), 'Application deadline' => $opportunity->closing_date?->format('d M Y'),
                'Monthly allowance' => $opportunity->allowance !== null ? 'RM '.number_format($opportunity->allowance, 2) : null] as $label => $value): ?>
                <div><dt><?php echo e($label); ?></dt><dd class="preserve-lines"><?php echo e($value ?? 'Not specified'); ?></dd></div>
            <?php endforeach; ?>
        </dl>
    </details>
</article>
