<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Messages'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <div class="page-actions"><h1>Messages</h1>
        <?php if ($thread): ?><a class="button button-secondary" href="<?php echo e(route('messaging.inbox')); ?>">All conversations</a><?php endif; ?>
    </div>
    <?php if (! $thread): ?>
        <form class="dashboard-panel action-row" method="get">
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Search conversations', 'value' => $filters['q'] ?? ''], ''); ?>
            <button class="button">Search</button>
        </form>
        <section class="dashboard-panel">
            <?php foreach ($conversations as $conversation): ?>
                <a class="native-conversation" href="<?php echo e(route('messaging.page', $conversation['id'])); ?>">
                    <strong><?php echo e($conversation['label']); ?></strong><span><?php echo e($conversation['position']); ?></span>
                    <?php if ($conversation['unreadCount']): ?><span class="notification-count"><?php echo e($conversation['unreadCount']); ?> unread</span><?php endif; ?>
                    <small><?php echo e($conversation['preview']); ?></small>
                </a>
            <?php endforeach; ?>
            <?php if (! $conversations): ?><p><?php echo filled($filters['q'] ?? null) ? 'No conversations match your search.' : 'No conversations yet. Open an application to start a message.'; ?></p><?php endif; ?>
            <?php if ($hasMore): ?><a class="button button-secondary" href="<?php echo e(route('messaging.inbox', ['page' => (int) request()->query('page', 1) + 1, 'q' => $filters['q'] ?? ''])); ?>">More conversations</a><?php endif; ?>
        </section>
    <?php else: ?>
        <section class="dashboard-panel">
            <div class="page-actions"><h2><?php echo e($application->opportunity->title); ?></h2><a href="<?php echo e(route('applications.show', $application)); ?>">View application</a></div>
            <?php if ($thread['readThrough']): ?>
                <form method="post" action="<?php echo e(route('messaging.read-page', $application)); ?>">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="through" value="<?php echo e($thread['readThrough']); ?>">
                    <button class="button button-secondary">Mark messages read</button>
                </form>
            <?php endif; ?>
            <?php if ($thread['hasOlder']): ?><a href="<?php echo e(route('messaging.page', [$application, 'before' => $thread['messages'][0]['id']])); ?>">Earlier messages</a><?php endif; ?>
            <?php foreach ($thread['messages'] as $message): ?>
                <article class="application-chat-message">
                    <span class="chat-avatar" aria-hidden="true"><?php echo e($message['sender']['initial']); ?><?php if ($message['sender']['photo']): ?><img src="<?php echo e($message['sender']['photo']); ?>" alt=""><?php endif; ?></span>
                    <div><strong><?php echo e($message['sender']['name']); ?></strong><small><?php echo e(\Carbon\Carbon::parse($message['sentAt'])->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></small><p class="preserve-lines"><?php echo e($message['body']); ?></p></div>
                </article>
            <?php endforeach; ?>
            <?php if (request()->query('before')): ?><a href="<?php echo e(route('messaging.page', $application)); ?>">Latest messages</a><?php endif; ?>
            <?php if ($thread['canSend']): ?>
                <form method="post" action="<?php echo e(route('applications.recruitment', [$application, 'message'])); ?>" class="stack">
                    <?php echo csrf_field(); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'body', 'label' => 'Message', 'type' => 'textarea', 'maxlength' => '4000', 'required' => true], ''); ?>
                    <button class="button">Send message</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
