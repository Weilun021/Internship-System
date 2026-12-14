<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<dl class="candidate-facts">
    <?php foreach (['name' => 'Student', 'email' => 'Email', 'phone_number' => 'Phone', 'skills' => 'Technical skills', 'education' => 'Qualifications'] + \App\Support\CandidateProfile::FIELDS as $key => $label): ?>
        <div>
            <dt><?php echo e($label); ?></dt>
            <dd><?php echo e(in_array($key, ['available_from', 'available_until'], true) ? \App\Support\DateDisplay::value($candidate[$key] ?? 'Not provided') : ($candidate[$key] ?? 'Not provided')); ?></dd>
        </div>
    <?php endforeach; ?>
    <div>
        <dt>Profile links</dt>
        <dd class="profile-links">
            <?php foreach (\App\Support\CandidateProfile::links($candidate) as $link): ?>
                <a class="button button-secondary" href="<?php echo e($link); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(\App\Support\CandidateProfile::linkLabel($link)); ?></a>
            <?php endforeach; ?>
            <?php if (\App\Support\CandidateProfile::links($candidate) === []): ?>Not provided<?php endif; ?>
        </dd>
    </div>
</dl>
