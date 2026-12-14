<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>

<?php $__view->section('title', 'My profile'); ?>

<?php $__view->push('scripts'); ?>
    <?php if ($isEditing): ?>
        <script src="<?php echo e(asset('js/profile-photo.js')); ?>" type="module"></script>
        <script src="<?php echo e(asset('js/profile-skills.js')); ?>" defer></script>
        <script src="<?php echo e(asset('js/cohort-dates.js').'?v='.filemtime(public_path('js/cohort-dates.js'))); ?>" defer></script>
    <?php endif; ?>
<?php $__view->stop(); ?>

<?php $__view->section('content'); ?>
    <?php
        $isStudent = $user->role === \App\Enums\UserRole::Student;
        $isSupervisor = $user->role === \App\Enums\UserRole::Supervisor;
        $needsSupervisorProfile = $user->needsSupervisorProfile();
    ?>
    <div class="profile-page">
        <div class="dashboard-heading">
            <h1><?php echo e($needsSupervisorProfile || ($isStudent && ! \App\Support\CandidateProfile::complete($user)) ? 'Complete your profile' : ($isEditing ? 'Edit profile' : 'My profile')); ?></h1>
        </div>
        <?php if ($isStudent && ! ($missedCohort ?? null) && ! \App\Support\CandidateProfile::complete($user)): ?>
            <p class="notice notice-warning">Complete all required contact, academic and recruitment details before using the portal. Preferred job positions and profile links are optional.</p>
        <?php elseif ($needsSupervisorProfile): ?>
            <p class="notice notice-warning">Complete your required profile details before using the portal.</p>
        <?php endif; ?>

        <div class="profile-grid">
            <section class="dashboard-panel profile-identity" aria-label="Profile photo">
                <span class="profile-role-badge"><?php echo e($user->role->label()); ?></span>
                <?php echo $__viewRenderer->component('user-avatar', ['user' => $user, 'class' => 'profile-avatar'], ''); ?>
                <h2 class="profile-display-name"><?php echo e($user->name); ?></h2>
                <?php if ($isStudent): ?>
                    <div class="profile-student-id">
                        <span>Student ID</span>
                        <strong><?php echo e($user->student_id ?: 'Not provided'); ?></strong>
                    </div>
                <?php endif; ?>

                <?php if ($isEditing): ?>
                    <form
                        method="post"
                        action="<?php echo e(route('profile.photo.store')); ?>"
                        enctype="multipart/form-data"
                        class="stack profile-photo-form"
                        data-photo-upload
                        data-profile-url="<?php echo e(route('profile.edit')); ?>"
                    >
                        <?php echo csrf_field(); ?>
                        <div data-photo-fallback>
                            <label for="photo">Profile photo <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                            <input
                                id="photo"
                                name="photo"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-describedby="photo-requirements"
                                required
                                <?php if ($errors->has('photo')): ?> aria-invalid="true" <?php endif; ?>
                            >
                        </div>
                        <button class="button" type="button" data-photo-choose hidden>Upload photo</button>
                        <button class="button" type="submit" data-photo-fallback>Upload photo</button>
                    </form>
                    <p id="photo-requirements" class="helper">JPG, PNG, WebP · 2 MB max</p>
                    <p class="photo-error" role="alert" data-photo-error hidden></p>
                <?php endif; ?>
            </section>

            <section class="dashboard-panel profile-information" aria-label="Profile details">
                <?php if ($isEditing): ?>
                    <form method="post" action="<?php echo e(route('profile.update')); ?>" class="profile-details-form">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>
                        <div class="profile-field">
                            <label for="name">Full name <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                            <input
                                id="name"
                                name="name"
                                value="<?php echo e(is_string(old('name', $user->name)) ? old('name', $user->name) : ''); ?>"
                                maxlength="120"
                                autocomplete="name"
                                data-person-name
                                pattern="[^\p{N}]+"
                                title="Enter your full name without numbers."
                                required
                                <?php if ($errors->has('name')): ?> aria-invalid="true" <?php endif; ?>
                            >
                        </div>
                        <div class="profile-field">
                            <label for="profile-email">Email address</label>
                            <input id="profile-email" type="email" value="<?php echo e($user->email); ?>" readonly>
                        </div>
                        <div class="profile-field">
                            <label for="profile-phone">
                                Phone number <?php echo $__viewRenderer->component('required-mark', [], ''); ?>
                            </label>
                            <input
                                id="profile-phone"
                                name="phone_number"
                                type="tel"
                                value="<?php echo e(old('phone_number', $user->phone_number)); ?>"
                                pattern="<?php echo e(\App\Support\PhoneNumber::HTML_PATTERN); ?>"
                                minlength="10"
                                inputmode="numeric"
                                placeholder="0123456789"
                                title="Use 10 or 11 digits starting with 0, for example 0123456789. No spaces, symbols or country code."
                                maxlength="11"
                                autocomplete="tel"
                                required
                                <?php if ($errors->has('phone_number')): ?> aria-invalid="true" <?php endif; ?>
                            >
                        </div>
                        <?php if ($isStudent || $isSupervisor): ?>
                            <?php if ($isStudent && $user->faculty === null): ?>
                                <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $user->faculty?->value, 'required' => true, 'options' => ['' => 'Select faculty'] + collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($item) => [$item->value => $item->label()])->all()], ''); ?>
                            <?php else: ?>
                                <div class="profile-field">
                                    <label for="profile-faculty">Faculty</label>
                                    <input id="profile-faculty" value="<?php echo e($user->faculty?->label() ?? 'Not provided'); ?>" readonly>
                                </div>
                            <?php endif; ?>
                            <?php if ($isStudent && $user->branch === null): ?>
                                <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'value' => $user->branch?->value, 'required' => true, 'options' => ['' => 'Select branch'] + collect(\App\Enums\Branch::cases())->mapWithKeys(fn ($branch) => [$branch->value => $branch->label()])->all()], ''); ?>
                            <?php else: ?>
                                <div class="profile-field">
                                    <label for="profile-branch">Branch</label>
                                    <input id="profile-branch" value="<?php echo e($user->branch?->label() ?? 'Not provided'); ?>" readonly>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($isSupervisor): ?>
                            <p class="helper">Faculty and branch are managed by Admin. Contact support to request a correction.</p>
                            <a class="button button-secondary" href="<?php echo e(route('support.index')); ?>">Request a correction</a>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <?php if ($user->training_session_id === null): ?>
                                 <div class="workflow-field">
                                    <label for="profile-cohort-select">Cohort <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                                    <select id="profile-cohort-select" name="training_session_id" required>
                                        <option value="">Select cohort</option>
                                        <?php foreach ($cohorts as $id => $name): ?>
                                            <option value="<?php echo e($id); ?>" data-cohort-start="<?php echo e($cohortPeriods[$id]['start'] ?? ''); ?>" data-cohort-end="<?php echo e($cohortPeriods[$id]['end'] ?? ''); ?>" <?php echo ((string) old('training_session_id') === (string) $id) ? 'selected' : ''; ?>><?php echo e($name); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($cohorts->isEmpty()): ?>
                                        <p class="helper">No future cohort is open yet. You can browse opportunities and return when a new cohort opens.</p>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="profile-field">
                                    <label for="profile-cohort">Cohort</label>
                                    <input id="profile-cohort" value="<?php echo e($user->cohort?->name); ?>" readonly>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'education', 'label' => 'Educational qualifications', 'type' => 'textarea', 'required' => true, 'value' => $user->education, 'maxlength' => '2000'], ''); ?>
                            <div class="profile-field" data-skills-editor>
                                <label for="profile-skills">Technical skills <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                                <textarea id="profile-skills" name="skills" rows="4" maxlength="2000" required data-skills-value><?php echo e(is_string(old('skills', $user->skills)) ? old('skills', $user->skills) : ''); ?></textarea>
                                <p class="helper" data-skills-fallback>Separate skills with commas or new lines.</p>
                                <div data-skills-controls hidden>
                                    <ul class="skill-chips" data-skills-list aria-label="Your skills"></ul>
                                    <label class="visually-hidden" for="new-skill">Add a skill</label>
                                    <div class="skill-add-row">
                                        <input id="new-skill" type="text" maxlength="80" placeholder="Add a skill" data-skill-entry>
                                        <button type="button" class="button button-secondary" data-skill-add>Add</button>
                                    </div>
                                    <p class="helper">Press Enter or Add. Up to 20 skills.</p>
                                    <p class="photo-error" data-skill-error role="status"></p>
                                </div>
                            </div>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <h2>Recruitment profile</h2>
                            <div class="form-grid recruitment-fields">
                                <?php foreach (array_diff_key(\App\Support\CandidateProfile::FIELDS, array_flip(['available_from', 'available_until'])) as $key => $label): ?>
                                    <?php echo $__viewRenderer->component('form-field', [
                                        'name' => $key,
                                        'label' => $label.($key === 'preferred_positions' ? ' (optional)' : ''),
                                        'required' => $key !== 'preferred_positions',
                                        'value' => $user->$key,
                                        'type' => $key === 'cgpa' ? 'number' : 'text',
                                        'step' => $key === 'cgpa' ? '0.01' : null,
                                        'min' => $key === 'cgpa' ? '2.00' : null,
                                        'max' => $key === 'cgpa' ? '4' : null,
                                    ], ''); ?>
                                <?php endforeach; ?>
                            </div>
                            <?php echo $__viewRenderer->partial('partials.cohort-period', ['cohortPeriod' => $internshipPeriod ?? ($cohortPeriods[old('training_session_id', '')] ?? null)], get_defined_vars()); ?>
                            <div class="profile-links-field">
                                <?php echo $__viewRenderer->component('form-field', ['name' => 'profile_links', 'label' => 'Profile links (optional)', 'type' => 'textarea', 'value' => implode("\n", \App\Support\CandidateProfile::links($user)), 'maxlength' => '6006'], ''); ?>
                                <p class="helper">Add up to three links. Put one link on each line: press Enter after your LinkedIn link before adding GitHub or another link.</p>
                            </div>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'talent_resume_id', 'label' => 'Talent pool visibility', 'value' => $user->talent_resume_id, 'options' => ['' => 'Private'] + $user->resumes()->latest('id')->get()->mapWithKeys(fn ($resume) => [$resume->id => $resume->displayName().' · '.$resume->created_at->format('d M Y')])->all()], ''); ?>
                            <p class="helper">Choose a resume to share it and your recruitment profile with verified companies. Choose Private to leave the talent pool.</p>
                        <?php endif; ?>
                        <div class="profile-form-actions">
                            <?php if (! ($needsSupervisorProfile)): ?>
                                <a class="button button-secondary profile-cancel" href="<?php echo e(route('profile.edit')); ?>">Cancel</a>
                            <?php endif; ?>
                            <button class="button" type="submit">Save changes</button>
                        </div>
                    </form>
                <?php else: ?>
                    <dl class="profile-summary">
                        <div>
                            <dt>Email address</dt>
                            <dd class="profile-readonly"><?php echo e($user->email); ?></dd>
                        </div>
                        <div>
                            <dt>Phone number</dt>
                            <dd class="profile-readonly"><?php echo e($user->phone_number ?: 'Not provided'); ?></dd>
                        </div>
                        <?php if ($isStudent || $isSupervisor): ?>
                            <div>
                                <dt>Faculty</dt>
                                <dd class="profile-readonly"><?php echo e($user->faculty?->label() ?? 'Not provided'); ?></dd>
                            </div>
                            <div>
                                <dt>Branch</dt>
                                <dd class="profile-readonly"><?php echo e($user->branch?->label() ?? 'Not provided'); ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <div>
                                <dt>Cohort</dt>
                                <dd class="profile-readonly"><?php echo e($user->cohort?->name ?? 'Not provided'); ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <div>
                                <dt>Educational qualifications</dt>
                                <dd class="preserve-lines"><?php echo e($user->education ?: 'Not provided'); ?></dd>
                            </div>
                            <div>
                                <dt>Skills</dt>
                                <dd>
                                    <?php if ($skillItems): ?>
                                        <ul class="skill-chips">
                                            <?php foreach ($skillItems as $skill): ?>
                                                <li class="skill-chip"><?php echo e($skill); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        Not provided
                                    <?php endif; ?>
                                </dd>
                            </div>
                        <?php endif; ?>
                        <?php if ($isStudent): ?>
                            <?php foreach (\App\Support\CandidateProfile::FIELDS as $key => $label): ?>
                                <?php $profileValue = match ($key) { 'available_from' => \App\Support\DateDisplay::value($internshipPeriod['start'] ?? null), 'available_until' => \App\Support\DateDisplay::value($internshipPeriod['end'] ?? null), default => $user->$key }; ?>
                                <?php if (filled($profileValue)): ?>
                                    <div><dt><?php echo e($label); ?></dt><dd><?php echo e($profileValue); ?></dd></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <div>
                                <dt>Profile links</dt>
                                <dd class="profile-links">
                                    <?php foreach (\App\Support\CandidateProfile::links($user) as $link): ?>
                                        <a class="button button-secondary" href="<?php echo e($link); ?>" target="_blank" rel="noopener noreferrer"><?php echo e(\App\Support\CandidateProfile::linkLabel($link)); ?></a>
                                    <?php endforeach; ?>
                                    <?php if (\App\Support\CandidateProfile::links($user) === []): ?>Not provided<?php endif; ?>
                                </dd>
                            </div>
                            <div><dt>Talent pool</dt><dd><?php echo e($user->talent_resume_id ? 'Visible to verified companies' : 'Private'); ?></dd></div>
                        <?php endif; ?>
                    </dl>
                <?php endif; ?>
            </section>
        </div>
        <?php if (! $isEditing): ?>
            <div class="profile-actions">
                <a class="button" href="<?php echo e(route('profile.form')); ?>">Edit profile</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($isEditing): ?>
        <?php echo $__viewRenderer->component('photo-editor', [], ''); ?>
    <?php endif; ?>
<?php $__view->stop(); ?>
