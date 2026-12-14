<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Assessment results'); ?>
<?php $__view->push('scripts'); ?>
<script src="<?php echo e(asset('js/bulk-selection.js').'?v='.filemtime(public_path('js/bulk-selection.js'))); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <header class="assessment-results-heading">
        <h1>Assessment results</h1>
        <p class="helper">Releasing results also marks the selected placements as Completed. Students can then view their finalised marks and feedback.</p>
    </header>
    <form method="post" action="<?php echo e(route('results.release-many')); ?>" class="dashboard-panel" data-bulk-selection data-confirm-action="Release selected results" data-confirm-message="Selected Students will be able to view their finalised marks and feedback. Their placements will also be marked Completed.">
        <?php echo csrf_field(); ?>
        <div class="bulk-result-actions">
            <label class="checkbox-field"><input type="checkbox" data-bulk-all <?php if (! $releasableIds): ?>disabled<?php endif; ?>> Select all on this page</label>
            <div class="bulk-result-submit-group">
                <span class="bulk-result-count" data-bulk-count aria-live="polite"><?php echo $releasableIds ? 'Choose results to release' : 'No results awaiting release on this page.'; ?></span>
                <button class="button button-charcoal" type="submit" data-bulk-submit <?php if (! $releasableIds): ?>disabled<?php endif; ?>>Release selected results</button>
            </div>
        </div>
        <div class="table-scroll">
        <table>
            <thead><tr><th>Select</th><th>Student</th><th>Company</th><th>Cohort</th><th>Marks</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                <?php foreach ($results as $result): ?>
                    <tr>
                        <td class="bulk-result-select">
                            <?php if (in_array($result->internship_placement_id, $releasableIds, true)): ?>
                                <input type="checkbox" name="placements[]" value="<?php echo e($result->internship_placement_id); ?>" data-bulk-item aria-label="<?php echo e('Release result for '.$result->placement->student->name); ?>">
                            <?php else: ?><span class="helper">—</span><?php endif; ?>
                        </td>
                        <td><?php echo e($result->placement->student->name); ?></td>
                        <td><?php echo e($result->placement->company->name); ?></td>
                        <td><?php echo e($result->placement->session?->name ?? $result->placement->training_period); ?></td>
                        <td><?php echo e(number_format($result->score_hundredths / 100, 2)); ?> / 100</td>
                        <td><?php echo $__viewRenderer->component('status-chip', ['status' => $result->released_at ? 'released' : 'pending', 'label' => $result->released_at ? 'Released' : 'Awaiting release'], ''); ?></td>
                        <td><a class="button button-charcoal button-compact" href="<?php echo e(route('results.show', $result->placement)); ?>">View result</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($results->isEmpty()): ?><tr><td colspan="7">No finalised results yet. The assigned Supervisor must submit and finalise each evaluation first.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php echo $__viewRenderer->component('page-links', ['records' => $results], ''); ?>
    </form>
</div>
<?php $__view->stop(); ?>
