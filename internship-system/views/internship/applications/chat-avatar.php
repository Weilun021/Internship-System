<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<span class="chat-avatar" aria-hidden="true">
    <?php echo e(mb_strtoupper(mb_substr($person->name, 0, 1))); ?>
    <?php if ($person->profile_photo_path): ?>
        <img src="<?php echo e(route('messaging.photo', [$application, $person])); ?>" alt="" loading="lazy">
    <?php endif; ?>
</span>
