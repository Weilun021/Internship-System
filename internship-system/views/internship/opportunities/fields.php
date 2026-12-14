<!-- Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. -->
<div class="form-grid">
    <?php echo $__viewRenderer->component('form-field', ['name' => 'title', 'label' => 'Position', 'value' => $opportunity?->title, 'required' => true, 'maxlength' => '160'], ''); ?>
    <?php echo $__viewRenderer->component('form-field', ['name' => 'location', 'label' => 'Location', 'value' => $opportunity?->location, 'required' => true, 'maxlength' => '160'], ''); ?>
</div>
<?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Job responsibilities', 'type' => 'textarea', 'value' => $opportunity?->description, 'required' => true, 'maxlength' => '10000'], ''); ?>
<?php echo $__viewRenderer->component('form-field', ['name' => 'requirements', 'label' => 'Qualifications and requirements', 'type' => 'textarea', 'value' => $opportunity?->requirements, 'required' => true, 'maxlength' => '5000'], ''); ?>
<div class="form-grid">
    <?php echo $__viewRenderer->component('form-field', ['name' => 'allowance', 'label' => 'Monthly allowance (RM)', 'type' => 'number', 'value' => $opportunity?->allowance, 'step' => '0.01', 'min' => '0'], ''); ?>
    <?php echo $__viewRenderer->component('form-field', [
        'name' => 'closing_date',
        'label' => 'Closing date',
        'type' => 'date',
        'dateRule' => 'future-date',
        'hint' => 'Choose tomorrow or a later date. Applications close at 11:59 pm Malaysia time.',
        'preservedDate' => $opportunity?->closing_date?->toDateString(),
        'value' => $opportunity?->closing_date?->toDateString(),
    ], ''); ?>
</div>
<div class="form-grid">
    <?php echo $__viewRenderer->component('form-field', ['name' => 'required_skills', 'label' => 'Required skills', 'value' => $opportunity?->required_skills, 'maxlength' => '2000'], ''); ?>
    <?php echo $__viewRenderer->component('form-field', ['name' => 'duration', 'label' => 'Internship duration', 'value' => $opportunity?->duration, 'maxlength' => '120'], ''); ?>
</div>
<div class="form-grid">
    <?php echo $__viewRenderer->component('form-field', ['name' => 'working_arrangement', 'label' => 'Working arrangement', 'value' => $opportunity?->working_arrangement, 'options' => ['' => 'Not specified', 'On-site' => 'On-site', 'Hybrid' => 'Hybrid', 'Remote' => 'Remote']], ''); ?>
    <?php echo $__viewRenderer->component('form-field', [
        'name' => 'starts_on',
        'label' => 'Internship start date (optional)',
        'type' => 'date',
        'dateRule' => 'today',
        'preservedDate' => $opportunity?->starts_on?->toDateString(),
        'value' => $opportunity?->starts_on?->toDateString(),
    ], ''); ?>
</div>
<?php echo $__viewRenderer->partial('internship.opportunities.questions', [], get_defined_vars()); ?>
<p class="helper">
    Applications close at 11:59 pm Malaysia time on the closing date.
</p>
