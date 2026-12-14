<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Placement reviews'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Placement reviews</h1>
    <form method="get" class="dashboard-panel application-filters placement-review-filters">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Student, company or position', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'approval', 'label' => 'Review status', 'value' => $filters['approval'] ?? '', 'options' => ['' => 'All reviews'] + $reviewStatuses], ''); ?>
        <div class="row-actions">
            <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">Clear filters</a>
            <button class="button" type="submit">Filter reviews</button>
        </div>
    </form>
    <section class="dashboard-panel table-scroll">
        <table>
            <thead><tr><th>Student</th><th>Company</th><th>Position</th><th>Cohort</th><th>Submitted</th><th>Review status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($placementRequests as $application): ?>
                    <tr>
                        <td><?php echo e($application->student->name); ?></td>
                        <td><?php echo e($application->placement_details['company_name'] ?? $application->opportunity->company->name); ?></td>
                        <td><?php echo e($application->placement_details['position'] ?? $application->opportunity->title); ?></td>
                        <td><?php echo e($application->session?->name ?? 'Not provided'); ?></td>
                        <td><?php echo e($application->request_submitted_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $application->academic_decision === 'approved' ? 'pending' : $application->academic_decision, 'label' => $reviewStatuses[$application->academic_decision] ?? 'Awaiting review'], ''); ?></td>
                        <td><a class="button button-secondary" href="<?php echo e(route('placements.request', [$application, 'from' => 'reviews'])); ?>">Review placement</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($placementRequests->isEmpty()): ?><tr><td colspan="7">No submitted placement requests match these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
        <?php echo $__viewRenderer->component('page-links', ['records' => $placementRequests], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
