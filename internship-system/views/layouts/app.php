<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<!DOCTYPE html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $__view->yield('title', 'Internship workspace'); ?> | TAR UMT</title>
    <link rel="stylesheet" href="<?php echo e(asset('css/app.css').'?v='.filemtime(public_path('css/app.css'))); ?>">
    <script src="<?php echo e(asset('js/auth.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/form-guidance.js')); ?>" defer></script>
    <script src="<?php echo e(asset('js/date-display.js').'?v='.filemtime(public_path('js/date-display.js'))); ?>" defer></script>
    <script src="<?php echo e(asset('js/bounded-select.js')); ?>" defer></script>
    <?php echo $__view->stack('scripts'); ?>
</head>
<body class="<?php echo e($__view->yield('body-class', '')); ?>">
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="site-header">
        <a class="brand" href="<?php echo e(route('login')); ?>">
            <span class="brand-mark" aria-hidden="true">TU</span>
            <span>
                TAR UMT
                <span class="brand-subtitle">Internship management</span>
            </span>
        </a>

        <nav aria-label="Main navigation">
            <?php if (auth()->check()): ?>
                <a
                    href="<?php echo e(route('dashboard')); ?>"
                    <?php if (request()->routeIs('dashboard', 'workspace.*')): ?> aria-current="page" <?php endif; ?>
                >
                    Workspace
                </a>
                <a
                    href="<?php echo e(route('profile.edit')); ?>"
                    <?php if (request()->routeIs('profile.edit')): ?> aria-current="page" <?php endif; ?>
                >
                    My account
                </a>

                <?php if (\App\Core\Gate::allows('manageSupervisors', \App\Models\User::class)): ?>
                    <a
                        href="<?php echo e(route('admin.supervisors.index')); ?>"
                        <?php if (request()->routeIs('admin.supervisors.*')): ?> aria-current="page" <?php endif; ?>
                    >Supervisors</a>
                <?php endif; ?>

                <form method="post" action="<?php echo e(route('logout')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="nav-button" type="submit">Sign out</button>
                </form>
            <?php else: ?>
                <?php if (\App\Support\SupportContact::email()): ?>
                    <a href="<?php echo e(route('support.contact')); ?>">Contact support</a>
                <?php endif; ?>
                <a
                    href="<?php echo e(route('login')); ?>"
                    <?php if (request()->routeIs('login')): ?> aria-current="page" <?php endif; ?>
                >Sign in</a>
                <a
                    href="<?php echo e(route('register')); ?>"
                    <?php if (request()->routeIs('register')): ?> aria-current="page" <?php endif; ?>
                >Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main id="main">
        <?php echo $__view->yield('content'); ?>
    </main>
</body>
</html>

