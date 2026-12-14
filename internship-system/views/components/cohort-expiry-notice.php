<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<section class="notice notice-warning" role="status">
    <h2>Choose your next internship cohort</h2>
    <p><?php echo e(\App\Services\Internship\CohortEligibilityService::NOTICE); ?></p>
    <p><strong>Previous cohort:</strong> <?php echo e($expiry->session?->name ?? 'Previous cohort'); ?>
        <?php if ($expiry->session?->starts_on): ?> · Started <?php echo e($expiry->session->starts_on->format('d M Y')); ?><?php endif; ?>
    </p>
    <?php if (! request()->routeIs('profile.form')): ?>
        <a class="button button-secondary button-compact" href="<?php echo e(route('profile.form')); ?>">Choose future cohort</a>
    <?php endif; ?>
</section>
