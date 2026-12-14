<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
    $hr = auth()->user()->can('companyResponse', $application);
    $candidate = auth()->user()->can('studentDecision', $application);
    $recruiting = ! $application->withdrawn_at && in_array($application->company_response, ['pending', 'shortlisted'], true);
    $hasBookedInterview = $interviews->contains('status', 'scheduled');
?>
<?php if ($application->offer_source !== 'external'): ?>
    <?php if (($hr || $candidate) && $recruiting && ! $hasBookedInterview): ?>
        <section class="dashboard-panel stack interview-booking" id="interview-booking">
            <h2><?php echo $hr ? 'Schedule an interview' : 'Choose an interview time'; ?></h2>
            <p class="helper">All times are in Malaysia time. Agree on timing in the application chat, then offer a slot for the student to book.</p>
            <?php $empty1 = true; foreach ($slots as $slot): $empty1 = false; ?>
                <article class="slot-row">
                    <div><strong><?php echo e($slot->starts_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?> – <?php echo e($slot->ends_at->timezone('Asia/Kuala_Lumpur')->format($slot->starts_at->timezone('Asia/Kuala_Lumpur')->toDateString() === $slot->ends_at->timezone('Asia/Kuala_Lumpur')->toDateString() ? 'g:i a' : 'd M Y, g:i a')); ?></strong>
                        <p class="helper"><?php echo e($slot->method); ?> · <?php echo e($slot->location ?: 'Meeting link pending'); ?></p>
                        <?php if ($slot->instructions): ?><p class="preserve-lines"><?php echo e($slot->instructions); ?></p><?php endif; ?>
                    </div>
                    <?php if ($candidate): ?>
                        <form method="post" action="<?php echo e(route('interview-slots.book', [$application, $slot])); ?>">
                            <?php echo csrf_field(); ?><button class="button">Choose this time</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="<?php echo e(route('interview-slots.destroy', [$application, $slot])); ?>">
                            <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?><button class="button button-secondary">Remove slot</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; if ($empty1): ?>
                <p class="interview-empty"><?php echo $hr ? 'No interview times offered yet.' : 'HR has not offered an interview time yet.'; ?></p>
            <?php endif; ?>
            <?php if ($hr): ?>
                <details class="interview-slot-editor" <?php if ($slots->isEmpty() || $errors->has('starts_at') || $errors->has('ends_at') || $errors->has('location')): ?>open<?php endif; ?>>
                    <summary>Add an available time</summary>
                    <form class="stack" method="post" action="<?php echo e(route('interview-slots.store', $application)); ?>">
                        <?php echo csrf_field(); ?>
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'starts_at', 'label' => 'Start (Malaysia time)', 'type' => 'datetime-local', 'dateRule' => 'future', 'required' => true], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'ends_at', 'label' => 'End (Malaysia time)', 'type' => 'datetime-local', 'dateRule' => 'after-time', 'startField' => 'starts_at', 'required' => true], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'method', 'label' => 'Method', 'required' => true, 'options' => ['Online' => 'Online', 'In person' => 'In person', 'Phone' => 'Phone']], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'location', 'label' => 'Meeting link', 'maxlength' => '500'], ''); ?>
                        </div>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'instructions', 'label' => 'Instructions (optional)', 'type' => 'textarea', 'maxlength' => '4000'], ''); ?>
                        <p class="helper">For online interviews, you can add the meeting link later using Edit interview. The student sees Link pending until then.</p>
                        <button class="button">Offer interview time</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($application->company_response === 'accepted' && ($application->offer_due_at || $deadlineHistory->isNotEmpty())): ?>
        <section class="dashboard-panel stack">
            <h2>Historical offer deadline</h2>
            <?php if ($application->offer_due_at): ?>
                <p class="deadline-value"><?php echo e($application->offer_due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?> <small>Malaysia time</small></p>
                <?php if ($application->student_decision === 'pending'): ?>
                    <p><?php echo e($application->offerExpired() ? 'The historical response deadline has passed.' : 'Time remaining: '.$application->offer_due_at->diffForHumans(now(), true)); ?></p>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($deadlineHistory->isNotEmpty()): ?>
                <details><summary>Deadline history</summary>
                    <?php foreach ($deadlineHistory as $entry): ?>
                        <div class="record-row"><strong><?php echo e(\Carbon\Carbon::parse($entry->due_at)->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></strong>
                            <span><?php echo e($entry->reason); ?></span>
                            <small>Changed <?php echo e(\Carbon\Carbon::parse($entry->created_at)->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></small>
                        </div>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
