<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<section class="dashboard-panel supervisor-notification-filters">
    <form method="get" action="<?php echo e(route('notices.index')); ?>" class="stack">
        <?php if ($notificationTab === 'read'): ?><input type="hidden" name="tab" value="read"><?php endif; ?>
        <div class="notification-search-row">
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Search notifications', 'value' => $notificationFilters['q'] ?? '', 'maxlength' => 200], ''); ?>
            <div class="row-actions"><a class="button button-secondary" href="<?php echo e(route('notices.index', $notificationTab === 'read' ? ['tab' => 'read'] : [])); ?>">Clear</a><button class="button" type="submit">Search</button></div>
        </div>
    </form>
</section>
