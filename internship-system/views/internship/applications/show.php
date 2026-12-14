<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Application'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <?php $advertised = \App\Support\OpportunitySnapshot::forApplication($application); ?>
        <?php echo $__viewRenderer->component('back-link', ['href' => route('applications.index')], ''); ?>
        <section class="dashboard-panel application-overview" aria-labelledby="application-title">
            <header class="application-heading">
                <div>
                    <div class="application-title-row">
                        <h1 id="application-title"><?php echo e($advertised['title']); ?></h1>
                        <?php echo $__viewRenderer->component('status-chip', ['status' => $application->recruitmentStatus()], ''); ?>
                    </div>
                    <p><?php echo e($application->student->name); ?> · <?php echo e($application->opportunity->company->name); ?></p>
                </div>
                <div class="row-actions">
                <?php if (auth()->user()->can('companyResponse', $application) && $application->recruitmentStatus() === 'Applied'): ?>
                    <form method="post" action="<?php echo e(route('applications.recruitment', [$application, 'review'])); ?>">
                        <?php echo csrf_field(); ?><button class="button button-review button-compact">Start review</button>
                    </form>
                <?php endif; ?>
                <?php if ($canMessage ?? false): ?>
                    <a class="button button-compact<?php echo auth()->user()->role === \App\Enums\UserRole::Company ? '' : ' button-secondary'; ?>" href="<?php echo e(route('messaging.page', $application)); ?>"
                        data-open-conversation data-message-id="<?php echo e($application->id); ?>"
                        data-message-endpoint="<?php echo e(route('messaging.thread', $application)); ?>"
                        data-message-label="<?php echo e(auth()->user()->role === \App\Enums\UserRole::Company ? $application->student->name : $application->opportunity->company->name.' HR'); ?>"
                        data-message-position="<?php echo e($advertised['title']); ?>"
                        data-message-url="<?php echo e(route('applications.show', $application)); ?>"><?php echo auth()->user()->role === \App\Enums\UserRole::Company ? 'Message student' : 'Message HR'; ?></a>
                <?php endif; ?>
                </div>
            </header>
            <dl class="application-status-grid<?php echo $application->company_response === 'rejected' ? ' is-terminal' : ''; ?>">
                <div>
                    <dt>Company response</dt>
                    <dd data-state="<?php echo e($application->company_response); ?>" data-tone="<?php echo e(\App\Support\StatusTone::for($application->company_response)); ?>">
                        <?php echo e($application->offer_source === 'external' ? 'External offer' : ucfirst($application->company_response)); ?>
                    </dd>
                </div>
                <?php if ($application->company_response !== 'rejected'): ?>
                <div>
                    <dt>Offer decision</dt>
                    <dd data-state="<?php echo e($application->student_decision); ?>" data-tone="<?php echo e(\App\Support\StatusTone::for($application->student_decision)); ?>"><?php echo e(ucfirst($application->student_decision)); ?></dd>
                </div>
                <?php if (auth()->user()->role !== \App\Enums\UserRole::Company): ?>
                <div>
                    <dt>Academic approval</dt>
                    <dd data-state="<?php echo e($application->academic_decision); ?>" data-tone="<?php echo e(\App\Support\StatusTone::for($application->academic_decision)); ?>"><?php echo e(ucfirst(str_replace('_', ' ', $application->academic_decision))); ?></dd>
                </div>
                <?php endif; ?>
                <div>
                    <dt>Placement</dt>
                    <dd data-state="<?php echo e($application->placement ? 'confirmed' : 'pending'); ?>" data-tone="<?php echo e(\App\Support\StatusTone::for($application->placement ? 'confirmed' : 'pending')); ?>"><?php echo e($application->placement ? 'Confirmed' : 'Not confirmed'); ?></dd>
                </div>
                <?php endif; ?>
            </dl>
            <dl class="application-details">
                <div>
                    <dt>Applied</dt>
                    <dd><?php echo e($application->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y')); ?></dd>
                </div>
                <div>
                    <dt>Location</dt>
                    <dd><?php echo e($advertised['location']); ?></dd>
                </div>
                <?php if (auth()->user()->role !== \App\Enums\UserRole::Company && $application->company_response !== 'rejected'): ?>
                <div>
                    <dt>Academic supervisor</dt>
                    <dd><?php echo e($application->supervisor?->name ?? 'Awaiting Admin assignment'); ?></dd>
                </div>
                <?php endif; ?>
                <?php if ($application->proposed_start && $application->proposed_end): ?>
                    <div>
                        <dt><?php echo $application->offer_source === 'external' ? 'Internship period' : 'Company offer period'; ?></dt>
                        <dd><?php echo e($application->proposed_start->format('d M Y')); ?> – <?php echo e($application->proposed_end->format('d M Y')); ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
            <?php foreach (\App\Support\ApplicationQuestions::responses($advertised['application_question'], $application->application_answer) as $response): ?>
                <div class="application-message"><strong><?php echo e($response['question']); ?></strong>
                    <p class="preserve-lines"><?php echo e($response['answer']); ?></p></div>
            <?php endforeach; ?>
            <?php if ($application->message): ?>
                <div class="application-message">
                    <strong>Application message</strong>
                    <p><?php echo e($application->message); ?></p>
                </div>
            <?php endif; ?>
            <?php if ($application->student_resume_id || ($application->offer_letter_path && ! auth()->user()->can('studentDecision', $application)) || $application->agreement_path || $application->placement): ?>
                <div class="action-row application-documents">
                    <?php if ($application->resume): ?>
                        <div class="document-entry">
                            <span><?php echo e($application->resume->displayName()); ?></span>
                            <?php echo $__viewRenderer->component('document-actions', ['name' => $application->resume->displayName(), 'download' => route('applications.resume', $application), 'preview' => $application->resume->isPdf() ? route('applications.resume', [$application, 'view' => 1]) : null], ''); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($application->offer_letter_path && ! auth()->user()->can('studentDecision', $application)): ?>
                        <?php echo $__viewRenderer->partial('internship.applications.offer-letter-bar', [], get_defined_vars()); ?>
                    <?php endif; ?>
                    <?php if ($application->agreement_path): ?>
                        <div class="document-entry">
                            <span>Internship agreement</span>
                            <?php echo $__viewRenderer->component('document-actions', ['name' => 'internship agreement', 'download' => route('applications.agreement', $application), 'preview' => route('applications.agreement', [$application, 'view' => 1])], ''); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($application->placement): ?>
                        <a class="button button-compact" href="<?php echo e(route('placements.show', $application->placement)); ?>">
                            View placement
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($application->academic_comment && auth()->user()->role !== \App\Enums\UserRole::Company): ?>
                <?php echo $__viewRenderer->partial('internship.placements.review-feedback', [], get_defined_vars()); ?>
            <?php endif; ?>
        </section>
        <?php echo $__viewRenderer->partial('internship.applications.recruitment', [], get_defined_vars()); ?>
        <?php echo $__viewRenderer->partial('internship.applications.tools', [], get_defined_vars()); ?>
        <?php if ($application->request_submitted_at && ! $application->placement && auth()->user()->role !== \App\Enums\UserRole::Company): ?>
            <div class="row-actions">
                <a class="button button-secondary" href="<?php echo e(route('placements.request', $application)); ?>"><?php echo auth()->user()->role === \App\Enums\UserRole::Admin ? 'View placement details' : 'View placement details in Placements &amp; progress'; ?></a>
            </div>
        <?php endif; ?>
        <?php if (\App\Core\Gate::allows('companyResponse', $application)): ?>
            <?php if (! $application->withdrawn_at && ! $application->placement && (in_array($application->company_response, ['pending', 'shortlisted']) || $application->academic_decision === 'changes_requested')): ?>
                <section class="dashboard-panel review-application">
                    <h2>Review application</h2>
                    <div class="review-application-actions">
                    <form method="post" action="<?php echo e(route('applications.response', $application)); ?>" class="action-row">
                        <?php echo csrf_field(); ?>
                        <?php if ($application->company_response === 'pending'): ?>
                            <button class="button" type="submit" name="company_response" value="shortlisted">Shortlist</button>
                        <?php endif; ?>
                        <button class="button danger-action" type="submit" name="company_response" value="rejected">Reject application</button>
                    </form>
                    <?php if ($canOffer): ?><button type="button" class="button" data-offer-toggle hidden>Send offer</button><?php endif; ?>
                    </div>
                    <?php if ($canOffer): ?>
                    <details class="offer-editor" <?php if (old('company_response') === 'accepted'): ?> open <?php endif; ?>>
                        <summary class="button">Send offer</summary>
                    <form
                        method="post"
                        enctype="multipart/form-data"
                        action="<?php echo e(route('applications.response', $application)); ?>"
                        class="stack"
                    >
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="company_response" value="accepted">
                        <input type="hidden" name="letter_method" value="upload">
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'document', 'label' => 'Signed offer letter (PDF, up to 10 MB)', 'type' => 'file', 'required' => true], ''); ?>
                        <div class="form-grid">
                            <?php echo $__viewRenderer->component('form-field', [
                                'name' => 'proposed_start',
                                'label' => 'Offer start date',
                                'value' => $application->proposed_start?->toDateString() ?? ($requiredOfferPeriod['start'] ?? ''),
                                'max' => $requiredOfferPeriod['start'] ?? null,
                                'required' => true,
                                'type' => 'date',
                                'dateRule' => 'today',
                            ], ''); ?>
                            <?php echo $__viewRenderer->component('form-field', [
                                'name' => 'proposed_end',
                                'label' => 'Offer end date',
                                'value' => $application->proposed_end?->toDateString() ?? ($requiredOfferPeriod['end'] ?? ''),
                                'min' => $requiredOfferPeriod['end'] ?? null,
                                'required' => true,
                                'type' => 'date',
                                'dateRule' => $requiredOfferPeriod ? null : 'after-date',
                                'startField' => $requiredOfferPeriod ? null : 'proposed_start',
                            ], ''); ?>
                        </div>
                        <?php if ($requiredOfferPeriod): ?>
                            <p class="helper">The offer must cover <?php echo e((new \DateTimeImmutable($requiredOfferPeriod['start']))->format('d M Y')); ?> – <?php echo e((new \DateTimeImmutable($requiredOfferPeriod['end']))->format('d M Y')); ?>. You can start earlier and end later, but cannot shorten this period.</p>
                        <?php else: ?>
                            <p class="helper">The student needs valid internship start and end dates before you can send an offer.</p>
                        <?php endif; ?>
                        <button class="button" <?php if (! $requiredOfferPeriod): ?>disabled<?php endif; ?>>
                            Send offer letter
                        </button>
                    </form>
                    </details>
                    <?php elseif (! $canShortlist && $application->company_response === 'pending'): ?><p class="helper">Complete the interview before shortlisting this candidate.</p>
                    <?php elseif ($application->company_response === 'pending'): ?><p class="helper">Shortlist the candidate before sending an offer.</p>
                    <?php else: ?><p class="helper">Complete or cancel any remaining scheduled interviews before sending an offer.</p><?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (\App\Core\Gate::allows('studentDecision', $application)): ?>
            <?php if ($application->offer_letter_path): ?>
                <?php echo $__viewRenderer->partial('internship.applications.offer-letter-bar', [], get_defined_vars()); ?>
            <?php endif; ?>
            <?php if ($application->company_response === 'accepted' && $application->student_decision === 'pending' && ! $application->offerExpired()): ?>
                <section class="dashboard-panel">
                    <h2>
                        Respond to offer
                    </h2>
                    <form method="post" action="<?php echo e(route('applications.offer', $application)); ?>" class="stack" enctype="multipart/form-data">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="offer_version" value="<?php echo e($currentOfferVersionId); ?>">
                        <p>Accepting acknowledges the offer. Attach your signed acceptance if the company requested one.</p>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'signed_acceptance', 'label' => 'Signed acceptance (optional PDF, up to 10 MB)', 'type' => 'file'], ''); ?>
                        <?php echo $__viewRenderer->component('form-field', ['name' => 'student_decision', 'label' => 'Decision', 'required' => true, 'options' => ['' => 'Select decision', 'accepted' => 'Accept offer', 'declined' => 'Decline offer']], ''); ?>
                        <button class="button">
                            Confirm decision
                        </button>
                    </form>
                </section>
            <?php endif; ?>
            <?php if (! $application->request_submitted_at && ! $application->placement && ($application->company_response === 'accepted' || $application->offer_source === 'external') && $application->student_decision === 'accepted' && in_array($application->academic_decision, ['pending', 'changes_requested'])): ?>
                <section class="dashboard-panel">
                    <h2>Placement submission</h2>
                    <a class="button" href="<?php echo e(route('placement-submissions.edit', $application)); ?>">Complete placement details</a>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <?php echo $__viewRenderer->partial('internship.placements.review-actions', [], get_defined_vars()); ?>
    </div>
<?php $__view->stop(); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/application-review.js').'?v='.filemtime(public_path('js/application-review.js'))); ?>" defer></script>
<?php $__view->stop(); ?>

