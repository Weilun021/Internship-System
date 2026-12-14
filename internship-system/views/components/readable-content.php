<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['text'], get_defined_vars()), EXTR_SKIP); ?>
<?php $lines = preg_split('/\R/u', trim($text)); ?>
<?php if (count($lines) > 1): ?>
    <ul class="readable-list">
        <?php foreach ($lines as $line): ?>
            <?php if (trim($line) !== ''): ?>
                <li>
                    <?php echo e(preg_replace('/^\s*[-•]\s*/u', '', $line)); ?>
                </li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p class="readable-text">
        <?php echo e($text); ?>
    </p>
<?php endif; ?>
