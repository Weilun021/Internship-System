<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Notifications'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Notifications
        </h1>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
            <?php echo $__viewRenderer->partial('notifications.supervisor-filters', [], get_defined_vars()); ?>
        <?php endif; ?>
        <section class="dashboard-panel">
            <div class="page-actions"><h2>
                Updates
                <?php if ($unreadNotificationCount): ?><span class="notification-count"><?php echo e($unreadNotificationCount); ?> unread</span><?php endif; ?>
            </h2>
                <?php if ($notificationTab === 'unread'): ?><form method="post" action="<?php echo e(route('notices.read-all')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="button button-secondary button-compact" <?php if (! $unreadNotificationCount): ?>disabled<?php endif; ?>>Mark all as read</button>
                </form><?php endif; ?>
            </div>
            <nav class="notification-tabs" aria-label="Notification views">
                <a href="<?php echo e(route('notices.index', array_filter(['q' => $notificationFilters['q'] ?? null], fn ($value) => $value !== null && $value !== ''))); ?>" <?php if ($notificationTab === 'unread'): ?>aria-current="page"<?php endif; ?>>Unread</a>
                <a href="<?php echo e(route('notices.index', array_filter(['tab' => 'read', 'q' => $notificationFilters['q'] ?? null], fn ($value) => $value !== null && $value !== ''))); ?>" <?php if ($notificationTab === 'read'): ?>aria-current="page"<?php endif; ?>>Read</a>
            </nav>
            <div class="update-list">
                <?php $empty1 = true; foreach ($alerts as $alert): $empty1 = false; ?>
                    <?php echo $__viewRenderer->partial('notifications.supervisor-alert', ['notificationContext' => $notificationContexts[$alert->id] ?? null], get_defined_vars()); ?>
                <?php endforeach; if ($empty1): ?>
                    <p class="muted-text"><?php echo e('No '.$notificationTab.' notifications'.(filled($notificationFilters['q'] ?? null) ? ' match your search.' : '.')); ?></p>
                <?php endif; ?>
            </div>
            <?php echo $__viewRenderer->component('page-links', ['records' => $alerts], ''); ?>
        </section>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
            <details class="dashboard-panel announcement-publisher" <?php if ($errors->any()): ?> open <?php endif; ?>>
                <summary>Publish announcement</summary>
                <form method="post" action="<?php echo e(route('notices.store')); ?>" class="stack">
                    <?php echo csrf_field(); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => '160'], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'body', 'label' => 'Announcement', 'type' => 'textarea', 'required' => true, 'maxlength' => '10000'], ''); ?>
                    <div class="form-grid">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'audience', 'label' => 'Audience', 'required' => true, 'options' => \App\Models\Announcement::AUDIENCES], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'options' => ['' => 'All faculties'] + collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($item) => [$item->value => $item->label()])->all()], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'branch', 'label' => 'Branch', 'options' => ['' => 'All branches'] + collect(\App\Enums\Branch::cases())->mapWithKeys(fn ($item) => [$item->value => $item->label()])->all()], ''); ?>
                    </div>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'expires_at', 'label' => 'Expires (Malaysia time)', 'type' => 'datetime-local', 'dateRule' => 'future', 'hint' => 'Choose a future Malaysia date and time, or leave blank for no expiry.'], ''); ?>
                    <button class="button">Publish</button>
                </form>
            </details>
        <?php endif; ?>
        <section class="dashboard-panel" aria-labelledby="announcements-heading">
            <h2 id="announcements-heading">Announcements</h2>
            <div class="announcement-list">
                <?php $empty2 = true; foreach ($announcements as $announcement): $empty2 = false; ?>
                    <article class="announcement-card">
                        <div class="announcement-content">
                            <header>
                                <h3><?php echo e($announcement->title); ?></h3>
                                <time datetime="<?php echo e($announcement->created_at->toIso8601String()); ?>">
                                    <?php echo e($announcement->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?>
                                </time>
                            </header>
                            <p class="preserve-lines"><?php echo e($announcement->body); ?></p>
                        </div>
                    </article>
                <?php endforeach; if ($empty2): ?>
                    <p class="muted-text">No announcements.</p>
                <?php endif; ?>
            </div>
            <?php echo $__viewRenderer->component('page-links', ['records' => $announcements], ''); ?>
        </section>
    </div>
<?php $__view->stop(); ?>
