<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Report messages'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page report-conversation">
    <?php echo $__viewRenderer->component('back-link', ['href' => route('report-messages.index')], ''); ?>
    <header class="report-conversation-heading">
        <h1><?php echo e($requirement->title); ?></h1>
        <div class="report-conversation-summary">
            <dl class="report-conversation-facts">
                <div>
                    <dt>Student</dt>
                    <dd><?php echo e($requirement->placement->student->name); ?></dd>
                </div>
                <div>
                    <dt>Supervisor</dt>
                    <dd><?php echo e($requirement->placement->supervisor->name); ?></dd>
                </div>
                <div>
                    <dt>Due date</dt>
                    <dd><time datetime="<?php echo e($requirement->due_at->toIso8601String()); ?>"><?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time></dd>
                </div>
            </dl>
            <a class="button button-compact" href="<?php echo e(auth()->user()->role === \App\Enums\UserRole::Student
                ? route('submissions.create', [$requirement->internship_placement_id, 'submission_requirement_id' => $requirement->id])
                : route('logbooks.show', $requirement->internship_placement_id)); ?>">View report</a>
        </div>
    </header>
    <section class="dashboard-panel report-conversation-history" aria-label="Report messages">
        <?php foreach ($messages->getCollection()->reverse() as $message): ?>
            <article class="report-conversation-message<?php echo $message->sender_id === auth()->id() ? ' is-own' : ''; ?>">
                <header><strong><?php echo e($message->sender?->name ?? 'Previous participant'); ?></strong>
                    <?php if ($message->kind === 'alert'): ?><span class="status-chip" data-tone="warning">Submission alert</span><?php endif; ?>
                    <time datetime="<?php echo e($message->created_at->toIso8601String()); ?>"><?php echo e($message->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
                </header>
                <p class="preserve-lines"><?php echo e($message->body); ?></p>
            </article>
        <?php endforeach; ?>
        <?php if ($messages->isEmpty()): ?><p>No messages yet.</p><?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $messages], ''); ?>
    </section>
    <?php if ($canSend): ?>
        <form method="post" action="<?php echo e(route('report-messages.store', $requirement)); ?>" class="dashboard-panel stack">
            <?php echo csrf_field(); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'body', 'label' => 'Message', 'type' => 'textarea', 'required' => true, 'maxlength' => 2000], ''); ?>
            <div class="row-actions"><button class="button" type="submit">Send message</button></div>
        </form>
    <?php else: ?><p class="helper">This conversation is read-only.</p><?php endif; ?>
</div>
<?php $__view->stop(); ?>
