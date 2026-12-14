<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Review vacancies'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php echo $__viewRenderer->component('back-link', ['href' => route('opportunities.index')], ''); ?>
        <h1>Review vacancies</h1>
        <div class="dashboard-panel table-scroll">
            <table>
                <thead>
                    <tr><th scope="col">Position</th><th scope="col">Company</th><th scope="col">Closing date</th></tr>
                </thead>
                <tbody>
                    <?php $empty1 = true; foreach ($opportunities as $opportunity): $empty1 = false; ?>
                        <tr>
                            <td><a href="<?php echo e(route('opportunities.show', $opportunity)); ?>"><?php echo e($opportunity->title); ?></a></td>
                            <td><?php echo e($opportunity->company->name); ?></td>
                            <td><?php echo e($opportunity->closing_date?->format('d M Y') ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; if ($empty1): ?>
                        <tr><td colspan="3">No vacancies awaiting review.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <?php echo $__viewRenderer->component('page-links', ['records' => $opportunities], ''); ?>
        </div>
    </div>
<?php $__view->stop(); ?>
