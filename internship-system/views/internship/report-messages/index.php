<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Report messages'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page report-conversation">
    <h1>Report messages</h1>
    <section class="dashboard-panel report-conversation-history" aria-label="Report conversations">
        <?php foreach ($conversations as $conversation): ?>
            <article class="report-conversation-message report-conversation-list-item">
                <div>
                    <h2><?php echo e($conversation->title); ?></h2>
                    <p class="report-conversation-participant"><?php echo e(auth()->user()->role === \App\Enums\UserRole::Student
                        ? $conversation->placement->supervisor->name : $conversation->placement->student->name); ?></p>
                    <p class="report-conversation-preview"><?php echo e(\Illuminate\Support\Str::limit($conversation->latestMessage->body, 160)); ?></p>
                    <time datetime="<?php echo e($conversation->latestMessage->created_at->toIso8601String()); ?>"><?php echo e($conversation->latestMessage->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
                </div>
                <a class="button button-compact" href="<?php echo e(route('report-messages.show', $conversation)); ?>">Open conversation<span class="visually-hidden">: <?php echo e($conversation->title); ?></span></a>
            </article>
        <?php endforeach; ?>
        <?php if ($conversations->isEmpty()): ?><p class="muted-text">No report messages yet.</p><?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $conversations], ''); ?>
    </section>
</div>
<?php $__view->stop(); ?>
