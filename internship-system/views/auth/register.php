<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.auth'); ?>

<?php $__view->section('title', 'Create an account'); ?>
<?php $__view->section('heading', 'Create an account'); ?>

<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/cohort-dates.js').'?v='.filemtime(public_path('js/cohort-dates.js'))); ?>" defer></script>
<?php $__view->stop(); ?>

<?php $__view->section('form'); ?>
    <nav class="registration-options" aria-label="Account type">
        <a href="<?php echo e(route('register', ['account_type' => 'student'])); ?>" <?php if (! ($isCompany)): ?> aria-current="true" <?php endif; ?>>Student</a>
        <a href="<?php echo e(route('register', ['account_type' => 'company'])); ?>" <?php if ($isCompany): ?> aria-current="true" <?php endif; ?>>Company</a>
    </nav>

    <form method="post" action="<?php echo e(route('register.store')); ?>" class="stack">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="account_type" value="<?php echo e($isCompany ? 'company' : 'student'); ?>">

        <div>
            <label for="name"><?php echo e($nameLabel); ?> <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="name"
                name="name"
                autocomplete="name"
                value="<?php echo e(is_string(old('name')) ? old('name') : ''); ?>"
                maxlength="120"
                data-person-name
                pattern="[^\p{N}]+"
                title="Enter your full name without numbers."
                required
            >
        </div>

        <?php if (! $isCompany): ?>
            <div>
                <label for="student_id">Student ID <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                <input
                    id="student_id"
                    name="student_id"
                    type="text"
                    inputmode="numeric"
                    value="<?php echo e(is_string(old('student_id')) ? old('student_id') : ''); ?>"
                    minlength="7"
                    maxlength="7"
                    pattern="[0-9]{7}"
                    placeholder="2600001"
                    title="Use exactly 7 digits, for example 2600001."
                    required
                    <?php if ($errors->has('student_id')): ?> aria-invalid="true" <?php endif; ?>
                >
            </div>
        <?php endif; ?>

        <div>
            <label for="email"><?php echo e($isCompany ? 'Company email' : 'Email address'); ?> <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                value="<?php echo e(is_string(old('email')) ? old('email') : ''); ?>"
                maxlength="254"
                required
                placeholder="<?php echo e($isCompany ? 'name@company.com' : 'name@student.tarc.edu.my'); ?>"
                <?php if (! $isCompany): ?> title="Use your name@student.tarc.edu.my student email address." <?php endif; ?>
            >
        </div>

        <div>
            <label for="phone_number"><?php echo e($isCompany ? 'HR contact number' : 'Phone number'); ?> <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
            <input
                id="phone_number"
                name="phone_number"
                type="tel"
                inputmode="numeric"
                autocomplete="tel"
                value="<?php echo e(is_string(old('phone_number')) ? old('phone_number') : ''); ?>"
                minlength="10"
                maxlength="11"
                pattern="<?php echo e(\App\Support\PhoneNumber::HTML_PATTERN); ?>"
                placeholder="0123456789"
                title="Use 10 or 11 digits starting with 0, for example 0123456789. No spaces, symbols or country code."
                required
                <?php if ($errors->has('phone_number')): ?> aria-invalid="true" <?php endif; ?>
            >
        </div>

        <?php if (! $isCompany): ?>
            <div>
                <label for="faculty">Faculty <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                <select
                    id="faculty"
                    data-bounded-native
                    name="faculty"
                    required
                    <?php if ($errors->has('faculty')): ?> aria-invalid="true" <?php endif; ?>
                >
                    <option value="">Select faculty</option>
                    <?php foreach ($faculties as $faculty): ?>
                        <option value="<?php echo e($faculty->value); ?>" <?php echo (old('faculty') === $faculty->value) ? ' selected' : ''; ?>>
                            <?php echo e($faculty->label()); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'required' => true, 'options' => ['' => 'Select branch'] + collect(\App\Enums\Branch::cases())->mapWithKeys(fn ($branch) => [$branch->value => $branch->label()])->all()], ''); ?>
            <div>
                <label for="training_session_id">Cohort <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                <select id="training_session_id" name="training_session_id" data-bounded-native required>
                    <option value="">Select cohort</option>
                    <?php foreach ($cohorts as $id => $name): ?>
                        <option value="<?php echo e($id); ?>" data-cohort-start="<?php echo e($cohortPeriods[$id]['start'] ?? ''); ?>" data-cohort-end="<?php echo e($cohortPeriods[$id]['end'] ?? ''); ?>" <?php echo ((string) old('training_session_id') === (string) $id) ? ' selected' : ''; ?>><?php echo e($name); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($cohorts->isEmpty()): ?>
                    <p class="helper">No cohorts are open for registration. Contact your internship administrator.</p>
                <?php endif; ?>
            </div>
            <?php echo $__viewRenderer->partial('partials.cohort-period', ['cohortPeriod' => $cohortPeriods[old('training_session_id', '')] ?? null], get_defined_vars()); ?>
        <?php endif; ?>

        <?php if ($isCompany): ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'company_name', 'label' => 'Company name', 'required' => true, 'maxlength' => '160'], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'registration_number', 'label' => 'Registration number (12 digits)', 'required' => true, 'maxlength' => '12', 'minlength' => '12', 'pattern' => '[0-9]{12}', 'inputmode' => 'numeric', 'showHint' => false], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'website', 'label' => 'Company website', 'type' => 'url', 'required' => true, 'maxlength' => '2000', 'showHint' => false], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'address', 'label' => 'Company address', 'required' => true, 'maxlength' => '500'], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Company description', 'type' => 'textarea', 'required' => true, 'maxlength' => '4000'], ''); ?>
        <?php endif; ?>

        <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'Password', 'strength' => true], ''); ?>
        <?php echo $__viewRenderer->component('password-field', ['id' => 'password_confirmation', 'label' => 'Confirm password'], ''); ?>

        <button class="button" type="submit"><?php echo e($submitLabel); ?></button>
    </form>

    <p class="form-foot">
        <a href="<?php echo e(route('login')); ?>">Sign in</a>
    </p>
<?php $__view->stop(); ?>

