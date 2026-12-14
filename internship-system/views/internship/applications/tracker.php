<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Application tracker'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <?php $tab = $tab ?? 'active'; ?>
    <h1>Application tracker</h1>
    <nav class="tracker-tabs" aria-label="Application views">
        <a href="<?php echo e(route('applications.index', array_filter(['q' => $filters['q'] ?? null]))); ?>" <?php if ($tab === 'active'): ?>aria-current="page"<?php endif; ?>>Active applications</a>
        <a href="<?php echo e(route('applications.index', array_filter(['tab' => 'rejected', 'q' => $filters['q'] ?? null]))); ?>" <?php if ($tab === 'rejected'): ?>aria-current="page"<?php endif; ?>>Rejected</a>
    </nav>
    <?php foreach ($notices as $notice): ?><p role="status"><?php echo e($notice->message); ?></p><?php endforeach; ?>
    <form method="get" class="dashboard-panel tracker-filters<?php echo $tab === 'rejected' ? ' tracker-rejected-filters' : ''; ?>">
        <?php if ($tab === 'rejected'): ?><input type="hidden" name="tab" value="rejected"><?php endif; ?>
        <div class="tracker-filter-fields">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Search position or company', 'value' => $filters['q'] ?? ''], ''); ?>
        <?php if ($tab === 'active'): ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'response', 'label' => 'Company response', 'value' => $filters['response'] ?? '', 'options' => ['' => 'All responses', 'pending' => 'Pending / under review', 'shortlisted' => 'Shortlisted', 'accepted' => 'Offer sent']], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'offer', 'label' => 'Offer decision', 'value' => $filters['offer'] ?? '', 'options' => ['' => 'All decisions', 'pending' => 'Pending', 'accepted' => 'Accepted', 'declined' => 'Declined']], ''); ?>
        <?php endif; ?>
        <div class="row-actions"><a class="button button-secondary" href="<?php echo e(route('applications.index', $tab === 'rejected' ? ['tab' => 'rejected'] : [])); ?>">Clear filters</a><button class="button">Filter applications</button></div>
        </div>
    </form>
    <?php if ($tab === 'rejected'): ?>
        <section class="dashboard-panel">
            <h2>Rejected applications</h2>
            <div class="rejected-application-grid">
                <?php foreach ($rejectedApplications as $record): ?>
                    <article class="rejected-application-card">
                        <h3><?php echo e($record->candidate_snapshot['opportunity']['title'] ?? $record->opportunity->title); ?></h3>
                        <p><?php echo e($record->candidate_snapshot['opportunity']['company_name'] ?? $record->opportunity->company->name); ?></p>
                        <div class="row-actions">
                            <?php echo $__viewRenderer->component('status-chip', ['status' => 'rejected'], ''); ?>
                            <span class="helper">Applied <?php echo e($record->created_at->format('d M Y')); ?></span>
                        </div>
                        <a class="button button-secondary button-compact" href="<?php echo e(route('applications.show', $record)); ?>">View application</a>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($rejectedApplications->isEmpty()): ?><p class="helper">No rejected applications match your search.</p><?php endif; ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $rejectedApplications], ''); ?>
        </section>
    <?php else: ?>
    <?php if ($lanes['Applications']->total() + $lanes['Interviewing']->total() + $lanes['Decisions']->total() === 0): ?>
        <p>No applications found.</p>
    <?php endif; ?>
    <div class="tracker-board">
        <?php foreach ($lanes as $label => $records): ?>
            <section class="tracker-lane">
                <header><h2><?php echo e($label); ?></h2><span><?php echo e($records->total()); ?></span></header>
                <?php $empty1 = true; foreach ($records as $record): $empty1 = false; ?>
                    <a class="tracker-card" href="<?php echo e($label === 'Saved' ? route('opportunities.show', $record->opportunity) : route('applications.show', $record)); ?>">
                        <strong><?php echo e($record->opportunity->title); ?></strong>
                        <span><?php echo e($record->opportunity->company->name); ?></span>
                        <footer><?php echo $__viewRenderer->component('status-chip', ['status' => $label === 'Saved' ? 'Saved' : $record->recruitmentStatus()], ''); ?>
                            <time><?php echo e($record->created_at->format('d M Y')); ?></time></footer>
                    </a>
                <?php endforeach; if ($empty1): ?>
                    <p class="helper">No <?php echo e(strtolower($label) === 'saved' ? 'saved jobs' : 'applications here'); ?>.</p>
                <?php endif; ?>
                <?php echo $__viewRenderer->component('page-links', ['records' => $records], ''); ?>
            </section>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
