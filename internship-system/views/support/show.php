<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Support request'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <a class="button button-secondary" href="<?php echo e(route('support.index')); ?>">Back</a>
    <section class="dashboard-panel stack support-detail">
        <div class="page-actions"><h1><?php echo e($ticket->subject); ?></h1><?php echo $__viewRenderer->component('status-chip', ['status' => ucfirst(str_replace('_', ' ', $ticket->status))], ''); ?></div>
        <dl class="support-metadata">
            <div><dt>Category</dt><dd><?php echo e($ticket->category); ?></dd></div>
            <div><dt>Submitted</dt><dd><?php echo e($ticket->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></dd></div>
        </dl>
        <section class="support-request-description" aria-labelledby="request-details-title">
            <h2 id="request-details-title">Request details</h2>
            <p class="preserve-lines"><?php echo e($ticket->body); ?></p>
        </section>
        <?php if ($ticket->documents()): ?><h2 class="attachment-heading">Attachments</h2><?php endif; ?>
        <?php foreach ($ticket->documents() as $index => $document): ?>
                <?php echo $__viewRenderer->component('document-card', [
                    'name' => $document['name'],
                    'download' => route('support.attachment', [$ticket, 'file' => $index]),
                    'preview' => strtolower(pathinfo($document['name'], PATHINFO_EXTENSION)) === 'pdf'
                        ? route('support.attachment', [$ticket, 'file' => $index, 'view' => 1]) : null,
                ], ''); ?>
        <?php endforeach; ?>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Admin && $ticket->requester->role !== \App\Enums\UserRole::Admin): ?>
            <a class="button" href="<?php echo e(route($ticket->requester->role === \App\Enums\UserRole::Supervisor ? 'admin.supervisors.show' : 'admin.accounts.show', $ticket->requester)); ?>">Manage requester account</a>
        <?php endif; ?>
    </section>
    <section class="dashboard-panel">
        <h2>Replies and status history</h2>
        <?php $empty1 = true; foreach ($replies as $reply): $empty1 = false; ?>
            <article class="record-row support-reply"><strong><?php echo e($reply->name); ?></strong>
                <small><?php echo e(\Carbon\Carbon::parse($reply->created_at)->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></small>
                <?php echo $__viewRenderer->component('status-chip', ['status' => $reply->status], ''); ?>
                <?php if (filled($reply->body)): ?>
                    <p class="preserve-lines"><?php echo e($reply->body); ?></p>
                <?php else: ?>
                    <p>Status updated.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; if ($empty1): ?>
            <p>No replies yet.</p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $replies], ''); ?>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Admin || in_array($ticket->status, ['pending', 'in_progress'], true)): ?>
            <form class="stack" method="post" action="<?php echo e(route('support.reply', $ticket)); ?>"><?php echo csrf_field(); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'body', 'label' => 'Reply (optional)', 'type' => 'textarea', 'maxlength' => '4000'], ''); ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Admin): ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'status', 'label' => 'Status', 'value' => $ticket->status, 'required' => true, 'options' => ['pending' => 'Pending', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'rejected' => 'Rejected']], ''); ?>
                <?php endif; ?>
                <button class="button"><?php echo e(auth()->user()->role === \App\Enums\UserRole::Admin ? 'Save update' : 'Send reply'); ?></button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php $__view->stop(); ?>
