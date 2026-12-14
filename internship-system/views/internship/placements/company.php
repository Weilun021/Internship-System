<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Intern details'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1><?php echo e($placement->student->name); ?></h1>
        <section class="dashboard-panel">
            <h2><?php echo e($placement->company->name); ?></h2>
            <dl class="profile-summary">
                <div>
                    <dt>Training period</dt>
                    <dd><?php echo e($placement->training_period); ?></dd>
                </div>
                <div>
                    <dt>Start date</dt>
                    <dd><?php echo e($placement->starts_on->format('d M Y')); ?></dd>
                </div>
                <div>
                    <dt>End date</dt>
                    <dd><?php echo e($placement->ends_on->format('d M Y')); ?></dd>
                </div>
                <div>
                    <dt>Academic supervisor</dt>
                    <dd><?php echo e($placement->supervisor->name); ?></dd>
                </div>
                <div>
                    <dt>Placement status</dt>
                    <dd><?php echo e(ucfirst($placement->lifecycle_status)); ?></dd>
                </div>
            </dl>
        </section>
    </div>
<?php $__view->stop(); ?>
