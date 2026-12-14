<!-- Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. -->
<div class="statistics-grid dashboard-activity-summary">
    <?php foreach ($activityCounts as $statistic): ?>
        <a class="statistic-card activity-card" href="<?php echo e(route($statistic['route'])); ?>">
            <div>
                <h2>
                    <?php echo e($statistic['label']); ?>
                </h2>
                <strong>
                    <?php echo e($statistic['value']); ?>
                </strong>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<div class="dashboard-columns<?php echo auth()->user()->role === \App\Enums\UserRole::Supervisor ? ' supervisor-dashboard-rows' : ''; ?>">
    <?php echo $__viewRenderer->partial('dashboards.recent-applications', [], get_defined_vars()); ?>
    <?php if (auth()->user()->role !== \App\Enums\UserRole::Company): ?>
        <section class="dashboard-panel">
            <h2>
                Outstanding submissions
            </h2>
            <?php $empty1 = true; foreach ($upcomingRequirements as $requirement): $empty1 = false; ?>
                <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
                    <?php $followUp = $reportFollowUps[$requirement->id] ?? []; ?>
                    <article class="outstanding-submission-row">
                    <a class="outstanding-row-link"
                        href="<?php echo e($requirement->submission && $requirement->submission->status !== 'draft'
                            ? route('submissions.show', $requirement->submission)
                            : route('logbooks.show', $requirement->internship_placement_id)); ?>"
                        aria-label="<?php echo e($requirement->title.' — '.$requirement->placement->student->name); ?>">
                        <span class="outstanding-row-heading">
                            <strong><?php echo e($requirement->title); ?></strong>
                            <?php echo $__viewRenderer->component('status-chip', ['status' => ! $requirement->submission || $requirement->submission->status === 'draft'
                                ? 'not_submitted' : $requirement->submission->status], ''); ?>
                        </span>
                        <span class="outstanding-row-student"><?php echo e($requirement->placement->student->name); ?></span>
                        <time datetime="<?php echo e($requirement->due_at->toIso8601String()); ?>">Due <?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
                    </a>
                    <?php if (($followUp['canAlert'] ?? false) || ($followUp['canMessage'] ?? false)): ?>
                        <div class="outstanding-follow-up-actions">
                            <?php if ($followUp['canAlert']): ?>
                                <form method="post" action="<?php echo e(route('report-messages.alert', $requirement)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button class="button button-compact" type="submit" <?php echo $followUp['alertSentToday'] ? 'disabled' : ''; ?>><?php echo $followUp['alertSentToday'] ? 'Alert sent today' : 'Send alert'; ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ($followUp['canMessage']): ?>
                                <a class="button button-secondary button-compact" href="<?php echo e(route('report-messages.show', $requirement)); ?>">Message student</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    </article>
                <?php else: ?>
                <article class="outstanding-report-card">
                    <div class="outstanding-report-heading">
                        <h3><?php echo e($requirement->title); ?></h3>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $requirement->submission?->status ?? ($requirement->due_at->isPast() ? 'missing' : 'not_submitted')], ''); ?>
                    </div>
                    <p><?php echo e($requirement->placement->student->name); ?></p>
                    <div class="page-actions">
                        <time datetime="<?php echo e($requirement->due_at->toIso8601String()); ?>">Due <?php echo e($requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a')); ?></time>
                        <?php if ($requirement->submission && $requirement->submission->status !== 'draft'): ?>
                            <a class="button button-secondary" href="<?php echo e(route('submissions.show', $requirement->submission)); ?>">View report</a>
                        <?php elseif (auth()->user()->role === \App\Enums\UserRole::Student): ?>
                            <a class="button button-secondary" href="<?php echo e(route('submissions.create', [$requirement->internship_placement_id, 'submission_requirement_id' => $requirement->id])); ?>">Open assignment</a>
                        <?php else: ?>
                            <a class="button button-secondary" href="<?php echo e(route('logbooks.index', ['placement' => $requirement->internship_placement_id])); ?>">View reports</a>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endif; ?>
            <?php endforeach; if ($empty1): ?>
                <p>
                    No outstanding requirements.
                </p>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="dashboard-panel">
            <h2>
                Company tools
            </h2>
            <div class="stack">
                <a class="button button-secondary" href="<?php echo e(route('companies.index')); ?>">
                    Business profile and verification
                </a>
                <a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">
                    Manage opportunities
                </a>
                <a class="button button-secondary" href="<?php echo e(route('placements.index')); ?>">
                    Interns and workplace records
                </a>
            </div>
        </section>
    <?php endif; ?>
</div>

