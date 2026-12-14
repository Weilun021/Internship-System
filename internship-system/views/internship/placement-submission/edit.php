<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Placement details'); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/company-lookup.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page placement-page">
        <header class="placement-page-heading">
            <div>
                <h1>Placement details</h1>
                <?php if (! $application && ! $activePlacement): ?>
                    <p>Enter the Company details for an external internship.</p>
                <?php endif; ?>
            </div>
        </header>
        <?php if ($activePlacement): ?>
            <section class="placement-existing-notice" id="active-placement-notice" role="status">
                <div>
                    <h2>You already have an active placement</h2>
                    <p>You cannot submit another placement while it is active.</p>
                </div>
                <a class="button button-compact" href="<?php echo e(route('placements.show', $activePlacement)); ?>">View placement</a>
            </section>
        <?php endif; ?>
        <div class="placement-cohort">
            <span class="placement-cohort-icon" aria-hidden="true"><?php echo $__viewRenderer->component('icon', ['name' => 'students'], ''); ?></span>
            <dl>
                <div>
                    <dt>Cohort</dt>
                    <dd class="placement-cohort-name"><?php echo e($cohort?->name ?? 'Not set'); ?></dd>
                    <?php if (! $cohort && ! $application): ?>
                        <dd><a class="dashboard-text-link" href="<?php echo e(route('profile.form')); ?>">Select a cohort in Edit profile</a></dd>
                    <?php endif; ?>
                </div>
                <?php if ($cohort): ?>
                    <div>
                        <dt>Cohort period</dt>
                        <dd class="placement-cohort-dates">
                            <time datetime="<?php echo e($cohort->starts_on->toDateString()); ?>"><?php echo e($cohort->starts_on->format('d M Y')); ?></time>
                            <span>–</span>
                            <time datetime="<?php echo e($cohort->ends_on->toDateString()); ?>"><?php echo e($cohort->ends_on->format('d M Y')); ?></time>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>
        </div>

        <form
            method="post"
            enctype="multipart/form-data"
            class="placement-form"
            action="<?php echo e($application ? route('placement-submissions.update', $application) : route('placement-submissions.store')); ?>"
        >
            <?php echo csrf_field(); ?>
            <?php if ($application && $application->offer_source !== 'external'): ?>
                <input type="hidden" name="accepted_offer_version" value="<?php echo e($currentOfferVersion); ?>">
            <?php endif; ?>
            <fieldset class="placement-form-fields" <?php if ($activePlacement): ?>disabled aria-describedby="active-placement-notice"<?php endif; ?>>
            <legend class="visually-hidden">Placement submission</legend>
            <div class="placement-form-grid">
                <section class="dashboard-panel placement-form-panel" aria-labelledby="placement-company-heading">
                    <h2 id="placement-company-heading">Company details</h2>
                    <div class="workflow-field" data-company-lookup data-lookup-url="<?php echo e(route('companies.lookup')); ?>">
                        <label for="placement-company">Company name <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                        <input
                            id="placement-company"
                            name="company_name"
                            value="<?php echo e(old('company_name', $application?->opportunity->company->name)); ?>"
                            maxlength="160"
                            required
                            autocomplete="off"
                            aria-controls="company-suggestions"
                            aria-expanded="false"
                            aria-describedby="company-lookup-status"
                            <?php if ($errors->has('company_name')): ?> aria-invalid="true" <?php endif; ?>
                            data-company-name
                        >
                        <input
                            type="hidden"
                            name="registered_company_id"
                            value="<?php echo e(old('registered_company_id', $application?->placement_details['registered_company_id'] ?? '')); ?>"
                            data-company-id
                        >
                        <ul id="company-suggestions" class="company-suggestions" data-company-results hidden></ul>
                        <p id="company-lookup-status" class="helper" data-company-status role="status">
                            Choose an approved company from the suggestions or enter the name yourself.
                        </p>
                    </div>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'address', 'label' => 'Address', 'type' => 'textarea', 'required' => true, 'maxlength' => '500', 'value' => $application?->placement_details['address'] ?? $application?->opportunity->company->address ?? ''], ''); ?>
                    <div class="form-grid">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'position', 'label' => 'Position', 'required' => true, 'maxlength' => '160', 'value' => $application?->opportunity->title ?? ''], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'monthly_allowance', 'label' => 'Monthly allowance (RM)', 'type' => 'number', 'step' => '0.01', 'min' => '0', 'required' => true, 'value' => $application?->placement_details['monthly_allowance'] ?? $application?->opportunity->allowance ?? 0], ''); ?>
                    </div>
                    <fieldset class="placement-fieldset">
                        <legend>Company supervisor</legend>
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'company_supervisor_name', 'label' => 'Name', 'required' => true, 'maxlength' => '120', 'value' => $application?->placement_details['company_supervisor_name'] ?? ''], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'company_supervisor_email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'maxlength' => '254', 'value' => $application?->placement_details['company_supervisor_email'] ?? ''], ''); ?>
                        </div>
                    </fieldset>
                    <fieldset class="placement-fieldset">
                        <legend>Placement period</legend>
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'proposed_start', 'label' => 'Start date', 'type' => 'date', 'required' => true,
                                'value' => $placementPeriod['start'] ?? '', 'max' => $requiredPeriod['start'] ?? null], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'proposed_end', 'label' => 'End date', 'type' => 'date', 'required' => true,
                                'value' => $placementPeriod['end'] ?? '', 'min' => $requiredPeriod['end'] ?? null], ''); ?>
                        </div>
                        <p class="helper" data-placement-period-help><?php if ($requiredPeriod): ?>Required period: <?php echo e(\App\Support\DateDisplay::value($requiredPeriod['start'])); ?> – <?php echo e(\App\Support\DateDisplay::value($requiredPeriod['end'])); ?>. <?php endif; ?>You may start earlier and end later, but must cover the full required internship period.</p>
                    </fieldset>
                    <?php if (! $requiredPeriod): ?><p class="helper">The required internship dates are unavailable. Contact Admin before submitting.</p><?php endif; ?>
                </section>

                <section class="dashboard-panel placement-form-panel" aria-labelledby="placement-documents-heading">
                    <header class="placement-documents-heading">
                        <div>
                            <h2 id="placement-documents-heading">Documents</h2>
                            <p class="helper">PDF · 10 MB per file</p>
                        </div>
                        <?php if (! $activePlacement): ?>
                            <a class="placement-forms-link" href="<?php echo e(route('resources.index')); ?>">Download forms <?php echo $__viewRenderer->component('icon', ['name' => 'arrow'], ''); ?></a>
                        <?php endif; ?>
                    </header>
                    <div class="placement-upload-list">
                        <?php foreach (\App\Services\Internship\PlacementSubmissionService::DOCUMENTS as $field => $label): ?>
                            <?php $currentDocument = $application?->{$field.'_path'}; ?>
                            <div class="placement-upload">
                                <?php echo $__viewRenderer->component('form-field', ['name' => $field, 'label' => $field === 'hired_evidence' ? $label.' (optional)' : $label, 'type' => 'file', 'required' => $field !== 'hired_evidence' && ! $currentDocument], ''); ?>
                                <?php if ($currentDocument): ?>
                                    <?php echo $__viewRenderer->component('document-actions', ['name' => $label, 'download' => route('placement-submissions.document', [$application, $field, 'from' => 'edit']), 'preview' => route('placement-submissions.document', [$application, $field, 'view' => 1, 'from' => 'edit'])], ''); ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
            <div class="action-row placement-actions">
                <?php if (! $activePlacement): ?>
                <a class="button button-secondary" href="<?php echo e($application ? route($application->request_submitted_at ? 'placements.request' : 'applications.show', $application) : route('placements.index')); ?>">
                    Cancel
                </a>
                <?php endif; ?>
                <button class="button" type="submit" <?php if (! $requiredPeriod): ?>disabled<?php endif; ?>><?php echo $application?->request_submitted_at ? 'Resubmit for review' : 'Save and submit'; ?></button>
            </div>
            </fieldset>
        </form>
    </div>
<?php $__view->stop(); ?>

