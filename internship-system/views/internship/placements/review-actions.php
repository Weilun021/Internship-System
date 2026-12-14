<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ if ($application->request_submitted_at && ! $application->placement
    && ! in_array($application->session?->status, ['archived', 'deleted'], true)): ?>
    <?php if (\App\Core\Gate::allows('review', $application) && $application->academic_decision === 'pending'): ?>
        <section class="dashboard-panel">
            <h2>Academic placement review</h2>
            <form method="post" action="<?php echo e(route('applications.review', $application)); ?>" class="stack">
                <?php echo csrf_field(); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'academic_decision', 'label' => 'Decision', 'required' => true, 'options' => ['' => 'Select decision', 'approved' => 'Approve', 'changes_requested' => 'Request changes', 'rejected' => 'Reject']], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'academic_comment', 'label' => 'Comment (required for changes or rejection)', 'type' => 'textarea', 'maxlength' => '4000'], ''); ?>
                <button class="button">Save review</button>
            </form>
        </section>
    <?php endif; ?>
    <?php if (\App\Core\Gate::allows('confirm', $application) && $application->academic_decision === 'approved'): ?>
        <section class="dashboard-panel">
            <h2>Administrative confirmation</h2>
            <form method="post" action="<?php echo e(route('applications.confirm', $application)); ?>">
                <?php echo csrf_field(); ?>
                <button class="button">Confirm approved placement</button>
            </form>
        </section>
    <?php endif; ?>
<?php endif; ?>
