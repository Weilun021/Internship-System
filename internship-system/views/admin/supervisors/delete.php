<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Delete supervisor'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page compact-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('admin.supervisors.index')], ''); ?>
        <h1>Delete supervisor?</h1>
        <form method="post" action="<?php echo e(route('admin.supervisors.destroy', $supervisor)); ?>" class="dashboard-panel stack">
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <p>Delete <strong><?php echo e($supervisor->name); ?></strong>? You can restore this account from Deleted supervisors.</p>
            <div class="row-actions">
                <a class="button button-secondary" href="<?php echo e(route('admin.supervisors.index')); ?>">Cancel</a>
                <button class="button danger-action" type="submit" name="confirm_delete" value="1">Delete supervisor</button>
            </div>
        </form>
    </div>
<?php $__view->stop(); ?>
