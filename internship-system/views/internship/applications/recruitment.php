<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ if ($application->offer_source !== 'external'): ?>
    <?php
        $companyParticipant = auth()->user()->can('companyResponse', $application);
        $studentParticipant = auth()->user()->can('studentDecision', $application);
        $status = $application->recruitmentStatus();
        $inRecruitment = ! $application->withdrawn_at && in_array($application->company_response, ['pending', 'shortlisted'], true);
    ?>
    <?php if ($companyParticipant || $studentParticipant): ?>
        <?php echo $__viewRenderer->partial('internship.applications.job-details', [], get_defined_vars()); ?>
        <?php if ($companyParticipant): ?>
        <section class="dashboard-panel"><h2>Candidate profile</h2>
            <?php if ($application->candidate_snapshot): ?>
                <?php echo $__viewRenderer->partial('internship.applications.candidate', ['candidate' => $application->candidate_snapshot], get_defined_vars()); ?>
            <?php else: ?>
                <p>No recruitment profile was attached to this earlier application.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php foreach ($interviews->where('status', 'scheduled') as $meeting): ?>
            <?php echo $__viewRenderer->partial('internship.applications.interview', [], get_defined_vars()); ?>
        <?php endforeach; ?>
        <?php if ($interviews->where('status', '!=', 'scheduled')->isNotEmpty()): ?>
            <details class="dashboard-panel interview-history"><summary>Previous interviews</summary>
                <?php foreach ($interviews->where('status', '!=', 'scheduled') as $meeting): ?>
                    <?php echo $__viewRenderer->partial('internship.applications.interview', [], get_defined_vars()); ?>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
