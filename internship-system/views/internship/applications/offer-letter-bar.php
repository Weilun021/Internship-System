<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<section class="document-entry offer-letter-bar" aria-label="Offer letter">
    <strong>Offer letter</strong>
    <div class="offer-letter-actions">
        <?php echo $__viewRenderer->component('document-actions', [
            'name' => 'offer letter',
            'download' => route('applications.letter', $application),
            'preview' => route('applications.letter', [$application, 'view' => 1]),
        ], ''); ?>
        <?php if ($application->offer_source !== 'external' && $application->company_response === 'accepted' && auth()->user()->can('studentDecision', $application)): ?>
            <div class="comparison-actions offer-comparison-actions">
                <a class="button button-secondary button-compact" href="<?php echo e(route('opportunities.compare')); ?>">Compare offers</a>
            </div>
        <?php endif; ?>
    </div>
</section>
