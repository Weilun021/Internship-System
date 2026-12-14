<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Support requests'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <h1>Support requests</h1>
    <?php if (auth()->user()->role !== \App\Enums\UserRole::Admin): ?>
    <details class="dashboard-panel" <?php if ($errors->any()): ?> open <?php endif; ?>>
        <summary>Create a request</summary>
        <form class="stack" method="post" enctype="multipart/form-data" action="<?php echo e(route('support.store')); ?>">
            <?php echo csrf_field(); ?>
            <div class="form-grid">
                <?php echo $__viewRenderer->component('form-field', ['name' => 'category', 'label' => 'Category', 'required' => true, 'options' => ['' => 'Select category', 'Account correction' => 'Account correction', 'Application' => 'Application', 'Interview' => 'Interview', 'Documents' => 'Documents', 'Other' => 'Other']], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'subject', 'label' => 'Subject', 'required' => true, 'maxlength' => '160'], ''); ?>
            </div>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'body', 'label' => 'Details', 'type' => 'textarea', 'required' => true, 'maxlength' => '4000'], ''); ?>
            <p class="helper">For account corrections, include the field to change and its correct value. Admin reviews the request before changing your account.</p>
            <?php echo $__viewRenderer->component('attachment-picker', [], ''); ?>
            <button class="button">Send request</button>
        </form>
    </details>
    <?php endif; ?>
    <form class="dashboard-panel action-row support-filters" method="get">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Status', 'value' => $filters['status'] ?? '', 'options' => ['' => 'All statuses', 'pending' => 'Pending', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'rejected' => 'Rejected']], ''); ?>
        <button class="button">Filter</button>
        <a class="button button-secondary" href="<?php echo e(route('support.index')); ?>">Clear filters</a>
    </form>
    <section class="dashboard-panel">
        <?php $empty1 = true; foreach ($tickets as $ticket): $empty1 = false; ?>
            <article class="support-list-row">
                <div><strong class="record-title"><?php echo e($ticket->subject); ?></strong>
                    <p class="helper"><?php echo e($ticket->category); ?> · <?php echo e($ticket->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?><?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?> · <?php echo e($ticket->requester->name); ?><?php endif; ?></p>
                </div>
                <div class="support-request-actions">
                    <?php echo $__viewRenderer->component('status-chip', ['status' => ucfirst(str_replace('_', ' ', $ticket->status))], ''); ?>
                    <a class="button button-secondary" href="<?php echo e(route('support.show', $ticket)); ?>">View request</a>
                </div>
            </article>
        <?php endforeach; if ($empty1): ?>
            <p>No support requests.</p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $tickets], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
