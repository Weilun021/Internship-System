<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['title', 'tools'], get_defined_vars()), EXTR_SKIP); ?>

<section class="dashboard-panel">
    <div class="panel-title">
        <h2><?php echo e($title); ?></h2>
        <span class="availability-badge">Not available yet</span>
    </div>
    <ul class="planned-tool-list">
        <?php foreach ($tools as $tool): ?>
            <li>
                <span class="tool-icon"><?php echo $__viewRenderer->component('icon', ['name' => $tool['icon']], ''); ?></span>
                <span><?php echo e($tool['label']); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
