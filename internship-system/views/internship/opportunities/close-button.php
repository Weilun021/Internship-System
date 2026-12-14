<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ if ($opportunity->status !== 'closed'): ?>
    <form method="post" action="<?php echo e(route('opportunities.update', $opportunity)); ?>"
        data-confirm-action="Close opportunity" data-confirm-dismiss="Keep open"
        data-confirm-message="Stop accepting new applications for this opportunity? Existing applications, interviews and offers will remain available.">
        <?php echo csrf_field(); ?><?php echo method_field('PATCH'); ?>
        <input type="hidden" name="action" value="close">
        <button class="button button-secondary button-compact" type="submit">Close opportunity</button>
    </form>
<?php endif; ?>
