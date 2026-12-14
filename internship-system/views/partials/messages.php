<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ if (session('status') && ! ($hideStatus ?? false)): ?>
    <div class="notice<?php echo session('status_tone') === 'warning' ? ' notice-warning' : ''; ?>" role="status"><?php echo e(session('status')); ?></div>
<?php endif; ?>

<?php if ($errors->any()): ?>
    <?php $messages = array_values(array_unique($errors->all())); ?>
    <div class="error-summary" role="alert" tabindex="-1">
        <?php if (count($messages) === 1): ?>
            <?php echo e($messages[0]); ?>
        <?php else: ?>
            <ul>
                <?php foreach ($messages as $message): ?>
                    <li><?php echo e($message); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>
