<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<section class="placement-feedback notice <?php echo $application->academic_decision === 'rejected' ? 'notice-error' : 'notice-warning'; ?>" aria-label="Placement review feedback">
    <?php if ($application->academic_decision === 'changes_requested'): ?>
        <h3>Corrections required</h3>
        <p><?php echo auth()->user()->role === \App\Enums\UserRole::Student
            ? 'Choose Edit and resubmit to correct the details or documents, then submit them for review again.'
            : 'The Student must correct the details or documents below and resubmit for review.'; ?></p>
    <?php elseif ($application->academic_decision === 'rejected'): ?>
        <h3>Placement request rejected</h3>
        <p>Review the Supervisor's feedback below.</p>
    <?php elseif ($application->academic_decision === 'approved'): ?>
        <h3>Awaiting Admin confirmation</h3>
        <p>Supervisor approved. This placement is awaiting Admin confirmation.</p>
    <?php else: ?>
        <h3>Awaiting Supervisor review</h3>
        <p>Submitted for Supervisor review.</p>
    <?php endif; ?>
    <?php if ($application->academic_comment): ?>
        <div class="placement-review-comment">
            <h4>Supervisor feedback</h4>
            <p class="preserve-lines"><?php echo e($application->academic_comment); ?></p>
        </div>
    <?php endif; ?>
</section>
