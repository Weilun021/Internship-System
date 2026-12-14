<!-- Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. -->
<section class="dashboard-panel">
    <h2>
        <?php echo e(auth()->user()->role === \App\Enums\UserRole::Supervisor ? 'Placement reviews' : 'Recent applications'); ?>
    </h2>
    <?php $empty1 = true; foreach ($recentApplications as $application): $empty1 = false; ?>
        <a class="application-card" href="<?php echo e(auth()->user()->role === \App\Enums\UserRole::Supervisor ? route('placements.request', [$application, 'from' => 'reviews']) : route('applications.show', $application)); ?>">
            <span>
                <strong><?php echo e($application->opportunity->title); ?></strong>
                <span class="application-card-meta">
                    <?php echo e($application->student->name); ?> · <?php echo e(ucfirst(str_replace('_', ' ', auth()->user()->role === \App\Enums\UserRole::Supervisor ? $application->academic_decision : $application->company_response))); ?>
                </span>
            </span>
            <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?>
        </a>
    <?php endforeach; if ($empty1): ?>
        <p>
            <?php echo auth()->user()->role === \App\Enums\UserRole::Supervisor ? 'No submitted placement requests.' : 'No applications yet.'; ?>
        </p>
    <?php endif; ?>
</section>
