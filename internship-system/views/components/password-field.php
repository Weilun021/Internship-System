<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['id', 'label', 'autocomplete' => 'new-password', 'strength' => false], get_defined_vars()), EXTR_SKIP); ?>

<div data-password-field>
    <div class="label-row">
        <label for="<?php echo e($id); ?>"><?php echo e($label); ?> <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
        <?php echo e($action ?? ''); ?>
    </div>

    <div class="password-control">
        <input
            id="<?php echo e($id); ?>"
            name="<?php echo e($id); ?>"
            type="password"
            autocomplete="<?php echo e($autocomplete); ?>"
            required
            <?php if ($strength): ?> minlength="8" data-strength-input aria-describedby="<?php echo e($id); ?>-help <?php echo e($id); ?>-strength" <?php endif; ?>
            <?php if ($errors->has($id)): ?> aria-invalid="true" <?php endif; ?>
        >
        <button
            class="password-toggle"
            type="button"
            data-password-toggle="<?php echo e($id); ?>"
            aria-label="Show <?php echo e(strtolower($label)); ?>"
            aria-controls="<?php echo e($id); ?>"
            aria-pressed="false"
            hidden
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
                <path class="eye-slash" d="m3 3 18 18" />
            </svg>
        </button>
    </div>

    <?php if ($strength): ?>
        <p id="<?php echo e($id); ?>-help" class="helper">Use at least 8 characters, with uppercase, lowercase, a number, and a special character.</p>
        <div class="password-strength" data-password-strength hidden>
            <meter min="0" max="4" value="0" aria-label="Estimated password strength"></meter>
            <p id="<?php echo e($id); ?>-strength" class="helper" aria-live="polite">Password strength: not entered</p>
        </div>
    <?php endif; ?>
</div>
