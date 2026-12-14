<!-- Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. -->
<div class="vacancy-actions">
    <?php if (request()->attributes->get('missed_cohort')): ?>
        <a class="button button-secondary button-compact" href="<?php echo e(route('profile.form')); ?>">Choose cohort to apply</a>
    <?php else: ?>
    <?php echo $__viewRenderer->partial('internship.opportunities.compare-button', ['type' => 'vacancy', 'id' => $opportunity->id], get_defined_vars()); ?>
    <?php if (! $appliedId): ?>
    <form method="post" action="<?php echo e($savedId ? route('saved-jobs.destroy', $savedId) : route('saved-jobs.store', $opportunity)); ?>">
        <?php echo csrf_field(); ?>
        <?php if ($savedId): ?><?php echo method_field('DELETE'); ?><?php endif; ?>
        <button class="button button-secondary button-compact <?php echo $savedId ? 'is-saved' : ''; ?>"
            aria-pressed="<?php echo $savedId ? 'true' : 'false'; ?>"
            title="<?php echo $savedId ? 'Remove from saved jobs' : 'Save this opportunity'; ?>">
            <?php echo $savedId ? 'Saved' : 'Save'; ?>
        </button>
    </form>
    <?php endif; ?>
    <?php if ($appliedId): ?>
        <a class="button button-compact" href="<?php echo e(route('applications.show', $appliedId)); ?>">View application</a>
    <?php elseif ($available): ?>
        <a class="button button-compact" data-apply-open href="<?php echo e(route('opportunities.show', $opportunity)); ?>#apply">Apply Now</a>
    <?php endif; ?>
    <?php endif; ?>
</div>
