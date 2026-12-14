<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Add opportunity'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page compact-page">
        <h1>
            Add opportunity
        </h1>
        <section class="dashboard-panel">
            <form method="post" action="<?php echo e(route('opportunities.store')); ?>" class="stack">
                <?php echo csrf_field(); ?>
                <div class="workflow-field">
                    <label for="company-name">Company name</label>
                    <input id="company-name" name="company_name" value="<?php echo e($companyName); ?>" readonly>
                </div>
                <?php echo $__viewRenderer->partial('internship.opportunities.fields', ['opportunity' => null], get_defined_vars()); ?>
                <div class="action-row">
                    <a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">
                        Cancel
                    </a>
                    <button class="button">
                        Create opportunity
                    </button>
                </div>
            </form>
        </section>
    </div>
<?php $__view->stop(); ?>
