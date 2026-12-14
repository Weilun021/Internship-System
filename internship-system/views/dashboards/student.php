<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Student dashboard'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page student-home">
    <div class="student-home-grid">
        <div class="student-home-column">
            <section class="dashboard-panel student-welcome">
                <?php echo $__viewRenderer->component('user-avatar', ['user' => $user, 'class' => 'welcome-avatar'], ''); ?>
                <div>
                    <h1>Welcome back, <?php echo e($user->name); ?></h1>
                    <?php if ($user->cohort): ?>
                        <p><?php echo e($user->cohort->name); ?></p>
                    <?php endif; ?>
                    <?php if (! $user->faculty || ! $user->branch || ! $user->phone_number || ! $user->training_session_id): ?>
                        <a class="button button-secondary" href="<?php echo e(route('profile.form')); ?>">Complete profile</a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="dashboard-panel">
                <div class="page-actions">
                    <h2>My applications</h2>
                    <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">Open tracker</a>
                </div>
                <?php foreach ($recentApplications as $application): ?>
                    <a class="application-card" href="<?php echo e(route('applications.show', $application)); ?>">
                        <span>
                            <strong><?php echo e($application->opportunity->title); ?></strong>
                            <span class="application-card-meta"><?php echo e($application->opportunity->company->name); ?></span>
                        </span>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $application->recruitmentStatus()], ''); ?>
                    </a>
                <?php endforeach; ?>
                <?php if ($recentApplications->isEmpty()): ?>
                    <p>You haven’t applied for an internship yet.</p>
                <?php endif; ?>
            </section>
        </div>

        <div class="student-home-column">
            <section class="dashboard-panel">
                <h2>Quick actions</h2>
                <div class="quick-list">
                    <?php foreach (['opportunities.recommended' => 'Recommended internships', 'opportunities.index' => 'Browse internships', 'resumes.index' => 'Manage resumes', 'profile.form' => 'Edit recruitment profile'] as $route => $label): ?>
                        <a href="<?php echo e(route($route)); ?>">
                            <?php echo e($label); ?>
                            <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="dashboard-panel">
                <h2>Technical skills</h2>
                <ul class="skill-chips">
                    <?php foreach (\App\Support\ProfileSkills::items($user->skills) as $skill): ?>
                        <li class="skill-chip"><?php echo e($skill); ?></li>
                    <?php endforeach; ?>
                </ul>
                <a class="button button-secondary" href="<?php echo e(route('profile.form')); ?>">Update skills</a>
            </section>
        </div>
    </div>

    <section>
        <div class="page-actions">
            <h2>Open internships</h2>
        </div>
        <div class="vacancy-cards">
            <?php foreach ($vacancies as $vacancy): ?>
                <article class="dashboard-panel vacancy-card">
                    <?php echo $__viewRenderer->component('status-chip', ['status' => 'Verified company'], ''); ?>
                    <h3><a class="vacancy-card-link" href="<?php echo e(route('opportunities.show', $vacancy)); ?>"><?php echo e($vacancy->title); ?></a></h3>
                    <p><?php echo e($vacancy->company->name); ?></p>
                    <p>
                        <?php echo e($vacancy->location); ?>
                        <?php if ($vacancy->duration): ?> · <?php echo e($vacancy->duration); ?><?php endif; ?>
                    </p>
                    <?php if ($vacancy->required_skills): ?>
                        <p><?php echo e($vacancy->required_skills); ?></p>
                    <?php endif; ?>
                    <a class="button" href="<?php echo e(route('opportunities.show', $vacancy)); ?>#apply">Apply Now</a>
                </article>
            <?php endforeach; ?>
            <?php if ($vacancies->isEmpty()): ?>
                <p>No open internships to show.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="dashboard-panel">
        <h2>Outstanding submissions</h2>
        <?php foreach ($upcomingRequirements as $requirement): ?>
            <a class="application-card outstanding-report-card" href="<?php echo e(route('submissions.create', [$requirement->internship_placement_id, 'submission_requirement_id' => $requirement->id])); ?>">
                <strong><?php echo e($requirement->title); ?></strong>
                <time>Due <?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
            </a>
        <?php endforeach; ?>
        <?php if ($upcomingRequirements->isEmpty()): ?>
            <p>No outstanding requirements.</p>
        <?php endif; ?>
    </section>
</div>
<?php $__view->stop(); ?>
