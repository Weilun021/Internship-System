<!-- Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. -->
<form method="post" action="<?php echo e(route('opportunities.compare-select')); ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="type" value="<?php echo e($type); ?>">
    <input type="hidden" name="id" value="<?php echo e($id); ?>">
    <button class="button button-secondary button-compact">Add to comparison</button>
</form>
