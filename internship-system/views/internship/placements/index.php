<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $placementTitle = match (auth()->user()->role) {
    \App\Enums\UserRole::Admin => 'Placements',
    \App\Enums\UserRole::Company => 'Interns',
    default => 'Placements & progress',
}; ?>
<?php $__view->section('title', $placementTitle); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="page-actions"><h1><?php echo e($placementTitle); ?></h1>
        <?php if (\App\Core\Gate::allows('startAll', \App\Models\InternshipPlacement::class)): ?>
            <form method="post" action="<?php echo e(route('placements.start-all')); ?>">
                <?php echo csrf_field(); ?>
                <button class="button" type="submit">Start all eligible placements</button>
            </form>
        <?php endif; ?>
    </header>
    <?php if ($placementRequests): ?>
        <section class="stack">
            <h2>Submitted placement requests</h2>
            <?php foreach ($placementRequests as $application): ?>
                <?php $period = $requestPeriods[$application->id] ?? null; ?>
                <article class="dashboard-panel placement-request-card">
                    <header class="placement-request-heading">
                        <div><h3><?php echo e($application->placement_details['company_name'] ?? $application->opportunity->company->name); ?></h3>
                            <p><?php echo e($application->placement_details['position'] ?? $application->opportunity->title); ?></p>
                        </div>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $application->academic_decision === 'approved' ? 'pending' : $application->academic_decision, 'label' => match ($application->academic_decision) {
                            'approved' => 'Awaiting Admin confirmation', 'changes_requested' => 'Corrections requested', 'rejected' => 'Rejected', default => 'Awaiting Supervisor review',
                        }], ''); ?>
                    </header>
                    <dl class="placement-request-facts">
                        <?php if (auth()->user()->role !== \App\Enums\UserRole::Student): ?>
                            <div><dt>Student</dt><dd><?php echo e($application->student->name); ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Cohort</dt><dd><?php echo e($application->session?->name ?? 'Not provided'); ?></dd></div>
                        <div><dt>Placement period</dt><dd><?php echo e($period ? (new \DateTimeImmutable($period['start']))->format('d M Y').' – '.(new \DateTimeImmutable($period['end']))->format('d M Y') : 'Not provided'); ?></dd></div>
                    </dl>
                    <footer class="placement-request-footer">
                        <a class="button button-secondary button-compact" href="<?php echo e(route('placements.request', $application)); ?>">View details</a>
                    </footer>
                </article>
            <?php endforeach; ?>
            <?php if ($placementRequests->isEmpty()): ?><p class="muted-text">No submitted placement requests awaiting confirmation.</p><?php endif; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $placementRequests], ''); ?>
        </section>
        <h2>Confirmed placements</h2>
    <?php endif; ?>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Student</th><th>Company</th><th>Period</th><th>Dates</th><th>Supervisor</th><th>Lifecycle</th><th>Action</th></tr></thead>
            <tbody>
                <?php $empty1 = true; foreach ($placements as $placement): $empty1 = false; ?>
                    <tr>
                        <td><?php echo e($placement->student->name); ?></td>
                        <td><?php echo e($placement->company->name); ?></td><td><?php echo e($placement->training_period); ?></td>
                        <td><?php echo e($placement->starts_on->format('d M Y')); ?> to <?php echo e($placement->ends_on->format('d M Y')); ?></td>
                        <td><?php echo e($placement->supervisor->name); ?></td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $placement->lifecycle_status], ''); ?></td>
                        <td><a class="button button-charcoal button-compact" href="<?php echo e(route('placements.show', $placement)); ?>">View</a></td>
                    </tr>
                <?php endforeach; if ($empty1): ?>
                    <tr><td colspan="7">No assigned placements.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placements], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
