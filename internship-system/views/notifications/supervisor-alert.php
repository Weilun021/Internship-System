<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<details class="supervisor-notification <?php echo ! $alert->read_at ? 'is-unread' : ''; ?>">
    <summary>
        <span class="supervisor-notification-title"><?php echo e($alert->title); ?><?php if (! $alert->read_at): ?><span class="status-chip" data-tone="warning">Unread</span><?php endif; ?></span>
        <time datetime="<?php echo e($alert->created_at->toIso8601String()); ?>"><?php echo e($alert->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
    </summary>
    <div class="supervisor-notification-body">
        <?php if ($notificationContext): ?>
            <dl class="notification-context">
                <div><dt>From</dt><dd><?php echo e($notificationContext['from']); ?></dd></div>
                <?php if ($notificationContext['title']): ?><div><dt><?php echo e($notificationContext['label'] ?? 'Title'); ?></dt><dd><?php echo e($notificationContext['title']); ?></dd></div><?php endif; ?>
                <div class="notification-next-action"><dt>Action needed</dt><dd><?php echo e($notificationContext['action']); ?></dd></div>
            </dl>
        <?php else: ?>
            <p>This record is no longer available to you.</p>
        <?php endif; ?>
        <?php if ($notificationContext): ?>
        <form method="post" action="<?php echo e(route('notices.read', $alert)); ?>">
            <?php echo csrf_field(); ?><button class="button button-charcoal button-compact" type="submit"><?php echo e($notificationContext['button'] ?? ($alert->route_name === 'evaluations.index' ? 'Open evaluations' : 'View')); ?></button>
        </form>
        <?php endif; ?>
    </div>
</details>
