<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Internship result'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('placements.show', $placement)], ''); ?>
        <h1>
            <?php echo e($placement->student->name); ?> · Internship result
        </h1>
        <section class="dashboard-panel assessment-result-panel">
            <?php if ($result): ?>
                <header class="assessment-result-summary">
                    <div><span class="helper">Total marks</span><strong><?php echo e(number_format($result->score_hundredths / 100, 2)); ?>%</strong></div>
                    <?php echo $__viewRenderer->component('status-chip', ['status' => $result->released_at ? 'released' : 'pending', 'label' => $result->released_at ? 'Released' : 'Awaiting Admin release'], ''); ?>
                </header>
                <?php foreach ($evaluations as $evaluation): ?>
                        <div class="table-scroll assessment-mark-table">
                            <table>
                                <thead><tr><th>Criterion</th><th><?php echo $evaluation->scheme->scoring_method === 'rubric' ? 'Rating' : 'Marks'; ?></th><th>Comment</th></tr></thead>
                                <tbody>
                            <?php foreach ($evaluation->scheme->criteria->where('reviewer_type', 'academic') as $criterion): ?>
                                    <tr>
                                        <td><?php echo e($criterion->label); ?></td>
                                        <td class="assessment-mark-value"><?php echo e($evaluation->scores[$criterion->id] ?? 'Not scored'); ?><?php if ($evaluation->scheme->scoring_method !== 'rubric'): ?> <span>/ <?php echo e($criterion->maximum_score); ?></span><?php endif; ?></td>
                                        <td><?php if (filled($evaluation->criterion_comments[$criterion->id] ?? null)): ?><p class="preserve-lines"><?php echo e($evaluation->criterion_comments[$criterion->id]); ?></p><?php else: ?><span class="helper">No comment</span><?php endif; ?></td>
                                    </tr>
                            <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <section class="evaluation-feedback-panel">
                        <h3><?php echo e($evaluation->reviewer_type === 'academic' ? 'Supervisor' : 'Historical'); ?> feedback</h3>
                        <p class="preserve-lines"><?php echo e($evaluation->feedback); ?></p>
                    </section>
                <?php endforeach; ?>
            <?php else: ?>
                <p>
                    Result not finalised.
                </p>
            <?php endif; ?>
            <?php if (auth()->user()->role === \App\Enums\UserRole::Supervisor): ?>
                <?php if (! $result): ?>
                    <form class="assessment-result-actions" method="post" action="<?php echo e(route('results.finalise', $placement)); ?>">
                        <?php echo csrf_field(); ?>
                        <button class="button">
                            Finalise result
                        </button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if (auth()->user()->can('releaseResult', $placement) && $result && ! $result->released_at): ?>
                    <form class="assessment-result-actions" method="post" action="<?php echo e(route('results.release', $placement)); ?>">
                        <?php echo csrf_field(); ?>
                        <p class="helper">Releasing this result also marks the placement as Completed.</p>
                        <button class="button">
                            Release to student
                        </button>
                    </form>
            <?php endif; ?>
        </section>
    </div>
<?php $__view->stop(); ?>
