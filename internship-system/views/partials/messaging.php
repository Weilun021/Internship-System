<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<aside class="messaging-panel" data-messaging data-list-url="<?php echo e(route('messaging.index')); ?>" hidden aria-label="Application messaging">
    <header class="messaging-header">
        <button type="button" class="messaging-toggle" aria-expanded="false" aria-controls="messaging-content">
            <?php echo $__viewRenderer->component('user-avatar', ['user' => auth()->user()], ''); ?>
            <strong>Messaging</strong>
            <span class="notification-count messaging-unread-count" data-message-count aria-live="polite" aria-atomic="true" <?php if (! $unreadMessageCount): ?>hidden<?php endif; ?>><?php echo e($unreadMessageCount); ?><span class="visually-hidden"> unread messages</span></span>
        </button>
        <div class="messaging-header-actions">
            <button type="button" data-message-collapse aria-expanded="false" aria-controls="messaging-content" aria-label="Expand messaging"><span data-messaging-chevron aria-hidden="true">⌃</span></button>
        </div>
    </header>
    <div id="messaging-content" class="messaging-content" hidden>
        <div class="messaging-list-view">
            <form class="messaging-search" role="search">
                <label for="messaging-search">Search messages</label>
                <div class="messaging-search-field">
                    <button type="submit" aria-label="Search messages" title="Search messages"><?php echo $__viewRenderer->component('icon', ['name' => 'search'], ''); ?></button>
                    <input id="messaging-search" type="search" name="q" maxlength="120" placeholder="Search messages">
                </div>
            </form>
            <div class="messaging-conversations" data-conversations></div>
            <button type="button" class="button button-secondary button-compact" data-more-conversations hidden>More conversations</button>
        </div>
        <section class="messaging-thread" hidden aria-label="Selected conversation">
            <header class="messaging-thread-header">
                <button type="button" class="button button-secondary button-compact" data-message-back aria-label="Back to conversations">←</button>
                <div><strong data-thread-title></strong><small data-thread-position></small></div>
                <a data-thread-application>Application</a>
            </header>
            <div class="messaging-log" role="log" aria-label="Messages" aria-relevant="additions" tabindex="0">
                <button type="button" class="button button-secondary button-compact" data-older-messages hidden>Earlier messages</button>
                <div data-thread-messages></div>
            </div>
            <form class="messaging-compose">
                <?php echo csrf_field(); ?>
                <label for="messaging-body" class="visually-hidden">Message</label>
                <div class="messaging-compose-row">
                    <textarea id="messaging-body" name="body" rows="1" maxlength="4000" placeholder="Write a message…" required></textarea>
                    <button class="button button-compact" type="submit">Send message</button>
                </div>
            </form>
        </section>
        <p class="messaging-feedback" role="status" aria-live="polite" hidden></p>
    </div>
</aside>
<script src="<?php echo e(asset('js/messaging.js').'?v='.filemtime(public_path('js/messaging.js'))); ?>" defer></script>
