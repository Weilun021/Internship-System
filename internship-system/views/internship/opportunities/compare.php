<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Compare internships and offers'); ?>
<?php $__view->section('content'); ?>
<div class="workflow-page">
    <div class="page-actions"><h1>Compare internships and offers</h1><a class="button button-secondary" href="<?php echo e(route('opportunities.index')); ?>">Browse opportunities</a></div>
    <form method="post" action="<?php echo e(route('opportunities.compare-set')); ?>" class="dashboard-panel comparison-form">
        <?php echo csrf_field(); ?>
        <div class="page-actions">
            <h2>Choose up to three</h2>
            <span class="status-chip"><?php echo e($items->count()); ?> / 3 selected</span>
        </div>
        <div class="comparison-toolbar">
        <div class="comparison-fields">
            <?php for ($slot = 0; $slot < 3; $slot++): ?>
                <?php $selectedKey = old('choices.'.$slot, $items->values()->get($slot)['key'] ?? ''); ?>
                <div class="workflow-field">
                    <label for="comparison-slot-<?php echo e($slot); ?>">Selection <?php echo e($slot + 1); ?></label>
                    <select name="choices[]" id="comparison-slot-<?php echo e($slot); ?>" data-bounded-native>
                        <option value="">Select an option</option>
                        <?php foreach ($choices as $key => $label): ?>
                            <option value="<?php echo e($key); ?>" <?php echo ($selectedKey === $key) ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endfor; ?>
        </div>
        <div class="comparison-controls">
            <button class="button button-compact" name="action" value="compare">Compare selected</button>
            <button class="button button-secondary button-compact" name="action" value="clear" formnovalidate>Clear all</button>
        </div>
        </div>
    </form>
    <?php if ($items->isEmpty()): ?>
        <section class="dashboard-panel"><p>Add up to three vacancies or offers using “Add to comparison”.</p></section>
    <?php else: ?>
        <section class="dashboard-panel comparison-scroll comparison-results">
            <table class="comparison-table">
                <caption>Vacancy details are advertised terms. Check the offer letter for the final terms.</caption>
                <thead><tr><th scope="col">Details</th>
                    <?php foreach ($items as $item): ?><th scope="col"><?php echo e($item['vacancy']->title); ?><p class="helper"><?php echo e($item['offer'] ? 'Offer' : 'Vacancy'); ?></p></th><?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach (['Company', 'Allowance / month', 'Location', 'Working arrangement', 'Internship dates', 'Duration', 'Responsibilities', 'Required skills', 'Requirements', 'Deadline', 'Status'] as $label): ?>
                        <tr><th scope="row"><?php echo e($label); ?></th>
                        <?php foreach ($items as $item): ?>
                            <?php
                                $v = $item['vacancy']; $o = $item['offer'];
                                $start = $o?->proposed_start ?? $v->starts_on; $end = $o?->proposed_end;
                                $value = match ($label) {
                                    'Company' => $v->company->name, 'Allowance / month' => $item['allowance'],
                                    'Location' => $v->location, 'Working arrangement' => $v->working_arrangement,
                                    'Internship dates' => $start ? ($end ? $start->format('d M Y').' – '.$end->format('d M Y') : 'Starts '.$start->format('d M Y')) : null,
                                    'Duration' => $v->duration, 'Responsibilities' => $v->description,
                                    'Required skills' => $v->required_skills, 'Requirements' => $v->requirements,
                                    'Deadline' => $o ? $o->offer_due_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') : $v->closing_date?->format('d M Y'),
                                    'Status' => $o ? $o->recruitmentStatus() : ($v->eligible() ? 'Accepting applications' : 'Applications closed'),
                                };
                            ?>
                            <td class="preserve-lines"><?php echo e($value ?: 'Not specified'); ?></td>
                        <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr><th scope="row">Actions</th><?php foreach ($items as $item): ?><td>
                        <div class="comparison-actions">
                            <a class="button button-compact" href="<?php echo e($item['offer'] ? route('applications.show', $item['offer']) : route('opportunities.show', $item['vacancy'])); ?>">View details</a>
                            <form method="post" action="<?php echo e(route('opportunities.compare-select')); ?>"><?php echo csrf_field(); ?>
                                <input type="hidden" name="type" value="<?php echo e($item['type']); ?>"><input type="hidden" name="id" value="<?php echo e($item['id']); ?>">
                                <input type="hidden" name="remove" value="1"><button class="button button-secondary button-compact">Remove</button>
                            </form>
                        </div>
                    </td><?php endforeach; ?></tr>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</div>
<?php $__view->stop(); ?>
