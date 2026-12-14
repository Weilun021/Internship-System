<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Edit opportunity'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Edit opportunity</h1>
    <section class="dashboard-panel">
        <form method="post" action="<?php echo e(route('opportunities.update', $opportunity)); ?>" class="stack">
            <?php echo csrf_field(); ?><?php echo method_field('PATCH'); ?>
            <input type="hidden" name="action" value="edit">
            <?php echo $__viewRenderer->partial('internship.opportunities.fields', [], get_defined_vars()); ?>
            <div class="row-actions">
                <a class="button button-secondary" href="<?php echo e(route('opportunities.show', $opportunity)); ?>">Cancel</a>
                <button class="button">Save changes</button>
            </div>
        </form>
    </section>
</div>
<?php $__view->stop(); ?>
