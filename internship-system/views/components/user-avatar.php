<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['user'], get_defined_vars()), EXTR_SKIP); ?>

<span <?php echo e($attributes->class(['user-avatar'])); ?> aria-hidden="true">
    <span><?php echo e(\Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->name, 0, 1))); ?></span>
    <?php if ($user->profile_photo_path): ?>
        <img src="<?php echo e(route('profile.photo.show')); ?>" alt="" data-profile-photo>
    <?php endif; ?>
</span>
