<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__view->yield('title', 'Dashboard'); ?> | TAR UMT</title>
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css').'?v='.filemtime(public_path('css/app.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/dashboard.css').'?v='.filemtime(public_path('css/dashboard.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/recruitment.css').'?v='.filemtime(public_path('css/recruitment.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/oversight.css').'?v='.filemtime(public_path('css/oversight.css'))); ?>">
    <script src="<?php echo e(asset('js/auth.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/form-guidance.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/date-display.js').'?v='.filemtime(public_path('js/date-display.js'))); ?>" defer></script>
    <script src="<?php echo e(asset('js/notification-counts.js').'?v='.filemtime(public_path('js/notification-counts.js'))); ?>" defer></script>
    <script src="<?php echo e(asset('js/dashboard.js')); ?>" defer></script>
    <script type="module" src="<?php echo e(asset('js/navigation.js')); ?>"></script>
    <script src="<?php echo e(asset('js/confirm-action.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/bounded-select.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/date-constraints.js')); ?>" data-server-now="<?php echo e(now()->getTimestampMs()); ?>" defer></script>
    <?php echo $__view->stack('scripts'); ?>
</head>
<body class="dashboard-body <?php echo e(auth()->user()->role->value); ?>-workspace" data-navigation-user="<?php echo e(auth()->id()); ?>">
    <?php $missedCohort = request()->attributes->get('missed_cohort') ?? ($missedCohort ?? null); ?>
    <?php $cohortRestricted = $missedCohort !== null; ?>
    <a class="skip-link" href="#main">Skip to content</a>

    <div class="dashboard-shell">
        <aside class="dashboard-sidebar" id="workspace-navigation">
            <a class="dashboard-brand" href="<?php echo e(route('dashboard')); ?>">
                <span class="brand-mark" aria-hidden="true">TU</span>
                <span>
                    TAR UMT
                    <span>Internship management</span>
                </span>
            </a>

            <nav class="dashboard-nav" aria-label="Workspace navigation">
                <?php if ($cohortRestricted): ?>
                    <a href="<?php echo e(route('opportunities.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'briefcase'], ''); ?> Opportunities</a>
                    <a href="<?php echo e(route('profile.form')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'book'], ''); ?> Choose future cohort</a>
                    <?php foreach (['Applications', 'Submit placement', 'Internship reports', 'My supervisors', 'Results'] as $label): ?>
                        <span class="nav-disabled" aria-disabled="true"><?php echo e($label); ?></span>
                    <?php endforeach; ?>
                    <a href="<?php echo e(route('support.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'mail'], ''); ?> Support requests</a>
                <?php else: ?>
                <a
                    href="<?php echo e(route('dashboard')); ?>"
                    <?php if (request()->routeIs('workspace.*', 'dashboard')): ?> aria-current="page" <?php endif; ?>
                >
                    <?php echo $__viewRenderer->component('icon', ['name' => 'dashboard'], ''); ?> Dashboard
                </a>
                <?php if (\App\Core\Gate::allows('manageSupervisors', \App\Models\User::class)): ?>
                    <a
                        href="<?php echo e(route('admin.supervisors.index')); ?>"
                        <?php if (request()->routeIs('admin.supervisors.*')): ?> aria-current="page" <?php endif; ?>
                    >
                        <?php echo $__viewRenderer->component('icon', ['name' => 'supervisor'], ''); ?> Supervisors
                    </a>
                <?php endif; ?>
                <?php if (\App\Core\Gate::allows('manageSupervisors', \App\Models\User::class)): ?>
                    <a href="<?php echo e(route('admin.accounts.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'students'], ''); ?> Users</a>
                <?php endif; ?>
                <?php if (auth()->user()->role !== \App\Enums\UserRole::Supervisor): ?>
                    <a href="<?php echo e(route('opportunities.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'briefcase'], ''); ?> Opportunities</a>
                    <a href="<?php echo e(route('applications.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> <?php echo auth()->user()->role === \App\Enums\UserRole::Admin ? 'Placement confirmations' : 'Applications'; ?></a>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
                    <a href="<?php echo e(route('students.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'students'], ''); ?> My students</a>
                    <a href="<?php echo e(route('applications.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Placement reviews</a>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Company && auth()->user()->company?->verification_status === 'approved'): ?>
                    <a href="<?php echo e(route('talent.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'students'], ''); ?> Student talent pool</a>
                <?php endif; ?>
                <a href="<?php echo e(route('placements.index')); ?>">
                    <?php echo $__viewRenderer->component('icon', ['name' => 'book'], ''); ?>
                    <?php echo e(match (auth()->user()->role) {
                        \App\Enums\UserRole::Admin => 'Placements',
                        \App\Enums\UserRole::Company => 'Interns',
                        default => 'Placements and progress',
                    }); ?>
                </a>
                <?php if (auth()->user()->role !== \App\Enums\UserRole::Company): ?>
                    <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
                        <a href="<?php echo e(route('schedules.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Report assignments</a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('logbooks.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'book'], ''); ?> Internship reports</a>
                    <?php if (in_array(auth()->user()->role, [\App\Enums\UserRole::Student, \App\Enums\UserRole::Supervisor], true)): ?>
                        <a href="<?php echo e(route('report-messages.index')); ?>" <?php if (request()->routeIs('report-messages.*')): ?>aria-current="page"<?php endif; ?>><?php echo $__viewRenderer->component('icon', ['name' => 'mail'], ''); ?> Report messages</a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                    <a href="<?php echo e(route('opportunities.recommended')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'briefcase'], ''); ?> Recommended internships</a>
                    <a href="<?php echo e(route('opportunities.compare')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Compare internships</a>
                    <a href="<?php echo e(route('placement-submissions.create')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'company'], ''); ?> Submit placement</a>
                    <a href="<?php echo e(route('resumes.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> My resumes</a>
                    <a href="<?php echo e(route('students.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'supervisor'], ''); ?> My supervisors</a>
                <?php endif; ?>
                <?php if (in_array(auth()->user()->role, [\App\Enums\UserRole::Admin, \App\Enums\UserRole::Company], true)): ?>
                    <a href="<?php echo e(route('companies.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'company'], ''); ?> <?php echo e(auth()->user()->role === \App\Enums\UserRole::Admin ? 'Companies' : 'Company profile'); ?></a>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
                    <a href="<?php echo e(route('sessions.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'book'], ''); ?> Cohorts</a>
                    <a href="<?php echo e(route('assignments.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'supervisor'], ''); ?> Supervisor assignments</a>
                    <a href="<?php echo e(route('student-records.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'students'], ''); ?> Student enrollment</a>
                    <a href="<?php echo e(route('schemes.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'assessment'], ''); ?> Assessment rubrics</a>
                    <a href="<?php echo e(route('results.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'assessment'], ''); ?> Assessment results</a>
                    <a href="<?php echo e(route('templates.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Student resources</a>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
                    <a href="<?php echo e(route('evaluations.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'assessment'], ''); ?> Evaluations</a>
                <?php endif; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                    <a href="<?php echo e(route('resources.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Resources</a>
                    <a href="<?php echo e(route('student-results.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'assessment'], ''); ?> Results</a>
                <?php elseif (auth()->user()->role !== \App\Enums\UserRole::Company): ?>
                    <a href="<?php echo e(route('reports.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'document'], ''); ?> Reports</a>
                <?php endif; ?>
                <a href="<?php echo e(route('support.index')); ?>"><?php echo $__viewRenderer->component('icon', ['name' => 'mail'], ''); ?> Support requests</a>
                <a href="<?php echo e(route('notices.index')); ?>">
                    <?php echo $__viewRenderer->component('icon', ['name' => 'bell'], ''); ?> Notifications
                    <span class="notification-count" data-notification-count <?php if (! $unreadNotificationCount): ?>hidden<?php endif; ?>><?php echo e($unreadNotificationCount); ?><span class="visually-hidden"> unread</span></span>
                </a>
                <?php endif; ?>
            </nav>
        </aside>

        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <button
                    class="navigation-toggle"
                    type="button"
                    data-navigation-toggle
                    aria-controls="workspace-navigation"
                    aria-expanded="false"
                    hidden
                >
                    <?php echo $__viewRenderer->component('icon', ['name' => 'menu'], ''); ?>
                    <span>Menu</span>
                </button>
                <span>Internship management</span>
                <?php if (! $cohortRestricted): ?>
                <a class="topbar-notifications" href="<?php echo e(route('notices.index')); ?>" data-unread-status-url="<?php echo e(route('notices.status')); ?>" <?php if (request()->routeIs('notices.index')): ?>aria-current="page"<?php endif; ?>>
                    <span class="notification-bell">
                        <?php echo $__viewRenderer->component('icon', ['name' => 'bell-filled'], ''); ?>
                        <span class="notification-count" data-notification-count <?php if (! $unreadNotificationCount): ?>hidden<?php endif; ?>><?php echo e($unreadNotificationCount); ?><span class="visually-hidden"> unread</span></span>
                    </span>
                    <span class="notification-label">Notifications</span>
                </a>
                <?php endif; ?>
                <?php echo $__viewRenderer->component('account-menu', ['user' => auth()->user()], ''); ?>
            </header>

            <main id="main" class="dashboard-content">
                <?php if ($cohortRestricted): ?>
                    <?php echo $__viewRenderer->component('cohort-expiry-notice', ['expiry' => $missedCohort], ''); ?>
                <?php endif; ?>
                <?php echo $__viewRenderer->partial('partials.messages', ['hideStatus' => request()->routeIs('password.edit') && ($awaitingCode ?? false)], get_defined_vars()); ?>
                <?php echo $__view->yield('content'); ?>
            </main>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Company
                || (auth()->user()->role === \App\Enums\UserRole::Student && \App\Support\CandidateProfile::complete(auth()->user()))): ?>
                <footer class="messaging-dock">
                    <?php echo $__viewRenderer->partial('partials.messaging', [], get_defined_vars()); ?>
                    <noscript><a href="<?php echo e(route('messaging.inbox')); ?>">Messages</a></noscript>
                </footer>
            <?php endif; ?>
        </div>
    </div>
    <?php echo $__view->stack('dialogs'); ?>
</body>
</html>
