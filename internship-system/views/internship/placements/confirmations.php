<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Placement confirmations'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header>
        <h1>Placement confirmations</h1>
        <p class="helper">Supervisor-approved placement requests awaiting Admin confirmation. Open a request to check its details and documents before confirming.</p>
    </header>
    <form method="get" class="dashboard-panel application-filters placement-confirmation-filters">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Student, company or position', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
        <div class="row-actions">
            <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">Clear filters</a>
            <button class="button" type="submit">Search requests</button>
        </div>
    </form>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead>
                <tr><th>Student</th><th>Company</th><th>Position</th><th>Cohort</th><th>Academic supervisor</th><th>Submitted</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($placementRequests as $application): ?>
                    <tr>
                        <td><?php echo e($application->student->name); ?></td>
                        <td><?php echo e($application->placement_details['company_name'] ?? $application->opportunity->company->name); ?></td>
                        <td><?php echo e($application->placement_details['position'] ?? $application->opportunity->title); ?></td>
                        <td><?php echo e($application->session?->name ?? 'Not provided'); ?></td>
                        <td><?php echo e($application->supervisor?->name ?? 'Awaiting assignment'); ?></td>
                        <td><?php echo e($application->request_submitted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></td>
                        <td><a class="button button-secondary" href="<?php echo e(route('placements.request', [$application, 'from' => 'confirmations'])); ?>">Review and confirm</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($placementRequests->isEmpty()): ?>
                    <tr><td colspan="7">No Supervisor-approved placement requests are awaiting confirmation.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placementRequests], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
