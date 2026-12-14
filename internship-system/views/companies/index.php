<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Companies'); ?>
<?php
    $isAdmin = auth()->user()->role === \App\Enums\UserRole::Admin;
    $editing = ! $isAdmin && (! $company || request()->query('edit') === '1' || $errors->any());
?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            <?php echo e($isAdmin ? 'Company verification' : 'Company profile'); ?>
        </h1>
        <?php if (! ($isAdmin)): ?>
            <?php if ($summary): ?>
                <section class="dashboard-panel summary-grid">
                    <p>
                        Open opportunities
                        <strong>
                            <?php echo e($summary['openVacancies']); ?>
                        </strong>
                    </p>
                    <p>
                        Interns
                        <strong>
                            <?php echo e($summary['interns']); ?>
                        </strong>
                    </p>
                </section>
            <?php endif; ?>
            <?php if ($editing): ?>
            <section class="dashboard-panel company-edit-panel">
                <div class="page-actions">
                    <h2>Company information</h2>
                    <?php if ($company): ?><?php echo $__viewRenderer->component('status-chip', ['status' => $company->verification_status], ''); ?><?php endif; ?>
                </div>
                <p class="helper">Changes require Admin verification again. Vacancies stay hidden until approval. Existing applications, interviews, offers and placements remain available.</p>
                <form method="post" action="<?php echo e(route('companies.save')); ?>" enctype="multipart/form-data" class="stack company-profile-form">
                    <?php echo csrf_field(); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Company name', 'value' => $company?->name, 'required' => true], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'address', 'label' => 'Business address', 'value' => $company?->address, 'required' => true], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'website', 'label' => 'Company website', 'type' => 'url', 'value' => $company?->website, 'required' => true], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Company description', 'type' => 'textarea', 'value' => $company?->description, 'required' => true], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'industry', 'label' => 'Industry (optional)', 'value' => $company?->industry], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'registration_number', 'label' => 'Registration number (12 digits)', 'value' => $company?->registration_number, 'required' => true, 'maxlength' => '12', 'minlength' => '12', 'pattern' => '[0-9]{12}', 'inputmode' => 'numeric'], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'document', 'label' => 'Registration document (PDF, up to 10 MB)', 'type' => 'file', 'required' => ! $hasRegistrationDocument, 'conditionalRequired' => true], ''); ?>
                    <?php if ($hasRegistrationDocument): ?>
                        <p class="helper">Your registration PDF is saved. Choose another file only to replace it.</p>
                    <?php endif; ?>
                    <div class="row-actions">
                    <?php if ($company): ?><a class="button button-secondary" href="<?php echo e(route('companies.index')); ?>">Cancel</a><?php endif; ?>
                    <button class="button">
                        <?php echo $company?->verification_status === 'approved' ? 'Resubmit for verification' : 'Submit for verification'; ?>
                    </button>
                    </div>
                </form>
            </section>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (! $editing): ?>
        <?php $empty1 = true; foreach ($companies as $record): $empty1 = false; ?>
            <details class="dashboard-panel company-request" <?php if (! $isAdmin): ?>open<?php endif; ?>>
                <summary class="company-request-summary">
                    <strong class="company-request-name"><?php echo e($record->name); ?></strong>
                    <span class="status-chip company-verification-status" data-status="<?php echo e($record->verification_status); ?>" data-tone="<?php echo e(\App\Support\StatusTone::for($record->verification_status)); ?>">
                        <?php echo e(ucfirst(str_replace('_', ' ', $record->verification_status))); ?>
                    </span>
                    <span class="disclosure-chevron" aria-hidden="true"></span>
                </summary>

                <div class="company-request-content">
                    <section class="company-request-details" aria-labelledby="company-details-<?php echo e($record->id); ?>">
                        <h2 id="company-details-<?php echo e($record->id); ?>">Business details</h2>
                        <dl class="company-request-facts">
                            <div>
                                <dt>Registration number</dt>
                                <dd  class="<?php echo e(\App\View\Attributes::classes(['company-request-missing' => blank($record->registration_number)])); ?>">
                                    <?php echo e($record->registration_number ?: 'Not provided'); ?>
                                </dd>
                            </div>
                            <div>
                                <dt>Industry</dt>
                                <dd  class="<?php echo e(\App\View\Attributes::classes(['company-request-missing' => blank($record->industry)])); ?>">
                                    <?php echo e($record->industry ?: 'Not provided'); ?>
                                </dd>
                            </div>
                            <div>
                                <dt>Business address</dt>
                                <dd  class="<?php echo e(\App\View\Attributes::classes(['preserve-lines', 'company-request-missing' => blank($record->address)])); ?>"><?php echo e($record->address ?: 'Not provided'); ?></dd>
                            </div>
                            <div>
                                <dt>Contact email</dt>
                                <dd  class="<?php echo e(\App\View\Attributes::classes(['company-request-missing' => blank($record->contact?->email)])); ?>">
                                    <?php echo e($record->contact?->email ?: 'Not provided'); ?>
                                </dd>
                            </div>
                            <?php foreach (['HR representative' => $record->contact?->name, 'HR phone' => $record->contact?->phone_number, 'Website' => $record->website, 'Company description' => $record->description] as $label => $value): ?>
                                <div><dt><?php echo e($label); ?></dt><dd><?php echo e($value ?: 'Not provided'); ?></dd></div>
                            <?php endforeach; ?>
                        </dl>

                        <div class="company-request-document">
                            <div>
                                <strong>Registration PDF</strong>
                                <?php if (! ($record->registration_document_path)): ?>
                                    <p class="company-request-missing">Not provided</p>
                                <?php endif; ?>
                            </div>
                            <?php if ($record->registration_document_path): ?>
                                <?php echo $__viewRenderer->component('document-actions', ['name' => 'registration document', 'download' => route('companies.document', $record), 'preview' => route('companies.document', [$record, 'view' => 1]), 'showDownloadLabel' => true], ''); ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <?php if ($record->verification_comment): ?>
                        <section class="company-request-comment">
                            <h2>Latest review comment</h2>
                            <p class="preserve-lines"><?php echo e($record->verification_comment); ?></p>
                        </section>
                    <?php endif; ?>

                    <?php if (! $isAdmin): ?>
                        <div class="row-actions company-information-actions"><a class="button" href="<?php echo e(route('companies.index', ['edit' => 1])); ?>">Edit company information</a></div>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <form method="post" action="<?php echo e(route('companies.review', $record)); ?>" class="stack company-review-form">
                            <?php echo csrf_field(); ?>
                            <h2>Verification decision</h2>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'verification_status', 'label' => 'Decision', 'required' => true, 'options' => ['' => 'Select decision', 'approved' => 'Approve', 'changes_requested' => 'Request changes', 'rejected' => 'Reject']], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', ['name' => 'verification_comment', 'label' => 'Comment (required for changes or rejection)', 'type' => 'textarea', 'maxlength' => '4000'], ''); ?>
                            <button class="button" type="submit">Save decision</button>
                        </form>
                    <?php endif; ?>
                </div>
            </details>
        <?php endforeach; if ($empty1): ?>
            <p class="empty-state">
                No company details submitted.
            </p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $companies], ''); ?>
        <?php endif; ?>
    </div>
<?php $__view->stop(); ?>

