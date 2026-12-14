<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['opportunity'], get_defined_vars()), EXTR_SKIP); ?>
<span class="company-avatar" aria-hidden="true">
    <?php echo e(mb_strtoupper(mb_substr($opportunity->company->name, 0, 1))); ?>
    <?php if ($opportunity->company->contact?->profile_photo_path): ?>
        <img src="<?php echo e(route('opportunities.company-photo', $opportunity)); ?>" alt="" loading="lazy">
    <?php endif; ?>
</span>
