<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ extract($__component->defaults(['verifyRoute', 'resendRoute'], get_defined_vars()), EXTR_SKIP); ?>

<form method="post" action="<?php echo e(route($verifyRoute)); ?>" class="code-verification-form">
    <?php echo csrf_field(); ?>
    <div>
        <label for="code">Verification code</label>
        <input
            class="code-input"
            id="code"
            name="code"
            type="text"
            inputmode="numeric"
            autocomplete="one-time-code"
            pattern="[0-9]{6}"
            minlength="6"
            maxlength="6"
            aria-describedby="code-help"
            required
            autofocus
            <?php if ($errors->has('code')): ?> aria-invalid="true" <?php endif; ?>
        >
    </div>
    <button class="button" type="submit">Verify code</button>
</form>

<form method="post" action="<?php echo e(route($resendRoute)); ?>" class="code-verification-resend">
    <?php echo csrf_field(); ?>
    <button class="button button-secondary" type="submit">Request a new code</button>
</form>
<p class="code-verification-back"><a href="<?php echo e(route('login')); ?>">Back to sign-in</a></p>
