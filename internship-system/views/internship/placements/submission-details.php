<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $details = $application->placement_details ?? []; ?>
<section class="dashboard-panel placement-submitted-details">
    <div class="page-actions"><h2>Placement details</h2></div>
    <dl class="placement-detail-grid">
        <?php foreach (['company_name' => 'Company', 'position' => 'Position', 'address' => 'Address', 'monthly_allowance' => 'Monthly allowance (RM)', 'company_supervisor_name' => 'Company supervisor', 'company_supervisor_email' => 'Supervisor email'] as $field => $label): ?>
            <div><dt><?php echo e($label); ?></dt><dd><?php echo e($details[$field] ?? 'Not provided'); ?></dd></div>
        <?php endforeach; ?>
        <div><dt>Placement start</dt><dd><?php echo e($requestedPeriod ? (new \DateTimeImmutable($requestedPeriod['start']))->format('d M Y') : 'Not provided'); ?></dd></div>
        <div><dt>Placement end</dt><dd><?php echo e($requestedPeriod ? (new \DateTimeImmutable($requestedPeriod['end']))->format('d M Y') : 'Not provided'); ?></dd></div>
    </dl>
</section>
<section class="dashboard-panel placement-document-panel">
    <h2>Placement documents</h2>
    <div class="placement-document-list">
        <?php foreach (\App\Services\Internship\PlacementSubmissionService::DOCUMENTS as $field => $label): ?>
            <div class="document-entry">
                <strong><?php echo e($label); ?></strong>
                <?php if ($application->{$field.'_path'}): ?>
                    <?php echo $__viewRenderer->component('document-actions', [
                        'name' => $label, 'download' => route('placement-submissions.document', [$application, $field]),
                        'preview' => route('placement-submissions.document', [$application, $field, 'view' => 1]),
                    ], ''); ?>
                <?php else: ?><span class="muted-text"><?php echo $field === 'hired_evidence' ? 'Optional · not provided' : 'Not provided'; ?></span><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
