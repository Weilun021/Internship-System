<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */
    $startsLocal = $meeting->scheduled_at->timezone('Asia/Kuala_Lumpur');
    $endsLocal = $meeting->ends_at?->timezone('Asia/Kuala_Lumpur');
    $endFormat = $endsLocal && $startsLocal->toDateString() !== $endsLocal->toDateString() ? 'd M Y, g:i a' : 'g:i a';
    $hasMeetingUrl = $meeting->location && filter_var($meeting->location, FILTER_VALIDATE_URL)
        && in_array(strtolower((string) parse_url($meeting->location, PHP_URL_SCHEME)), ['http', 'https'], true);
?>
<section class="dashboard-panel interview-card" id="interview-<?php echo e($meeting->id); ?>">
    <header class="page-actions">
        <h2><?php echo e($meeting->method ?: 'Recruitment'); ?> interview</h2>
        <?php echo $__viewRenderer->component('status-chip', [
            'status' => $meeting->status,
            'label' => $meeting->status === 'scheduled' && $meeting->student_reply === 'confirmed' ? 'Confirmed' : ucfirst($meeting->status),
        ], ''); ?>
    </header>
    <dl class="interview-facts">
        <div><dt>Date</dt><dd><?php echo e($startsLocal->format('d M Y')); ?></dd></div>
        <div><dt>Time (Malaysia)</dt><dd><?php echo e($startsLocal->format('g:i a')); ?><?php if ($endsLocal): ?> – <?php echo e($endsLocal->format($endFormat)); ?><?php endif; ?></dd></div>
        <div><dt><?php echo $meeting->method === 'Online' ? 'Meeting link' : 'Location / contact'; ?></dt>
            <dd><?php if ($meeting->method === 'Online' && ! $meeting->location): ?>
                <span class="meeting-link-pending">Link pending</span>
            <?php elseif ($meeting->method === 'Online' && $meeting->status === 'scheduled' && $hasMeetingUrl): ?>
                <a class="meeting-url" href="<?php echo e($meeting->location); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($meeting->location); ?></a>
            <?php else: ?><?php echo e($meeting->location); ?><?php endif; ?></dd>
        </div>
    </dl>
    <?php if ($meeting->notes): ?>
        <section class="interview-instructions"><h3>Instructions</h3><p class="preserve-lines"><?php echo e($meeting->notes); ?></p></section>
    <?php endif; ?>
    <?php if ($inRecruitment && $meeting->status === 'scheduled'): ?>
        <?php if ($studentParticipant && $meeting->scheduled_at->isFuture()): ?>
            <p class="helper">For a time change, contact HR in the application chat. HR will update the agreed booking.</p>
            <a class="button button-secondary button-compact" href="<?php echo e(route('messaging.page', $application)); ?>"
                data-open-conversation data-message-id="<?php echo e($application->id); ?>"
                data-message-endpoint="<?php echo e(route('messaging.thread', $application)); ?>"
                data-message-label="<?php echo e($application->opportunity->company->name.' HR'); ?>"
                data-message-position="<?php echo e($application->opportunity->title); ?>"
                data-message-url="<?php echo e(route('applications.show', $application)); ?>">Contact HR</a>
        <?php elseif ($companyParticipant): ?>
            <?php if ($meeting->scheduled_at->isFuture()): ?><p class="helper">Agree on any time change in the application chat before updating this booking.</p><?php endif; ?>
            <div class="interview-management">
                <form method="post" action="<?php echo e(route('applications.recruitment', [$application, 'complete'])); ?>">
                    <?php echo csrf_field(); ?><input type="hidden" name="meeting_id" value="<?php echo e($meeting->id); ?>">
                    <button class="button button-compact" type="submit">Complete interview</button>
                </form>
                <?php if ($meeting->scheduled_at->isFuture()): ?>
                <details class="interview-editor" <?php if ((string) old('_editing_meeting') === (string) $meeting->id): ?>open<?php endif; ?>>
                    <summary class="button button-secondary button-compact">Edit interview</summary>
                    <form class="stack" method="post" action="<?php echo e(route('interviews.update', [$application, $meeting])); ?>">
                        <?php echo csrf_field(); ?><?php echo method_field('PATCH'); ?>
                        <input type="hidden" name="_editing_meeting" value="<?php echo e($meeting->id); ?>">
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', [
                                'name' => 'starts_at',
                                'label' => 'Start (Malaysia time)',
                                'type' => 'datetime-local',
                                'dateRule' => 'future',
                                'required' => true,
                                'value' => $meeting->scheduled_at->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'),
                            ], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', [
                                'name' => 'ends_at',
                                'label' => 'End (Malaysia time)',
                                'type' => 'datetime-local',
                                'dateRule' => 'after-time',
                                'startField' => 'starts_at',
                                'startValue' => $meeting->scheduled_at->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'),
                                'required' => true,
                                'value' => ($meeting->ends_at ?? $meeting->scheduled_at->copy()->addMinutes(30))->timezone('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i'),
                            ], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'method', 'label' => 'Method', 'required' => true, 'value' => $meeting->method, 'options' => ['Online' => 'Online', 'In person' => 'In person', 'Phone' => 'Phone']], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'location', 'label' => 'Meeting link', 'maxlength' => '500', 'value' => $meeting->location], ''); ?>
                        </div>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'instructions', 'label' => 'Instructions (optional)', 'type' => 'textarea', 'maxlength' => '4000', 'value' => $meeting->notes], ''); ?>
                        <button class="button">Save interview changes</button>
                    </form>
                </details>
                <?php endif; ?>
                <?php if ($meeting->scheduled_at->isFuture()): ?>
                <form method="post" action="<?php echo e(route('interviews.cancel', [$application, $meeting])); ?>"
                    data-confirm-action="Cancel interview" data-confirm-message="Cancel this interview? The student will be notified. The booking remains in history.">
                    <?php echo csrf_field(); ?><?php echo method_field('DELETE'); ?>
                    <button class="button button-secondary button-compact">Cancel interview</button>
                </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
