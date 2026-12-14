<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Applications'); ?>
<?php $isAdmin = auth()->user()->role === \App\Enums\UserRole::Admin; $isCompany = auth()->user()->role === \App\Enums\UserRole::Company; ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Applications
        </h1>
        <?php foreach ($notices as $notice): ?>
            <p role="status">
                <?php echo e($notice->message); ?>
            </p>
        <?php endforeach; ?>
        <?php if ($isCompany): ?>
            <?php echo $__viewRenderer->partial('internship.applications.applicant-filters', [], get_defined_vars()); ?>
        <?php else: ?>
        <form method="get" class="dashboard-panel application-filters">
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => $isCompany ? 'Student or position' : 'Student, company or position', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
            <?php foreach (['response' => 'Company response', 'offer' => 'Offer decision', 'approval' => 'Academic approval'] as $key => $label): ?>
                <?php if ($isCompany && $key === 'approval') continue; ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => $key, 'label' => $label, 'value' => $filters[$key] ?? '', 'options' => ['' => 'Any'] + $options[$key]], ''); ?>
            <?php endforeach; ?>
            <div class="row-actions">
                <?php if (array_filter($filters)): ?>
                    <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">Clear</a>
                <?php endif; ?>
                <button type="submit" class="button">Filter</button>
            </div>
        </form>
        <?php endif; ?>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Company): ?>
            <section class="dashboard-panel company-applicants"><h2>Applicants · <?php echo e($applications->total()); ?></h2>
                <p class="helper">Review the resume, answers and interview before deciding.</p>
                <?php if (($filters['sort'] ?? '') === 'best_match'): ?><p class="helper applicant-match-note">Showing applicants with matching skills only. Other sorts include applicants without matches.</p><?php endif; ?>
                <div class="table-scroll" tabindex="0" role="region" aria-label="Applicants"><table class="record-table company-applicants-table">
                    <thead><tr><th>Student</th><th>Position</th><th>Qualifications</th><th>Technical skills</th><th>Skills match</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody><?php $empty1 = true; foreach ($applications as $application): $empty1 = false; ?>
                        <?php $match = $matches[$application->id]; $studentName = $application->candidate_snapshot['name'] ?? $application->student?->name ?? 'Former student'; ?>
                        <tr><td><span class="applicant-name" title="<?php echo e($studentName); ?>"><?php echo e($studentName); ?></span></td>
                            <td><?php echo e($application->opportunity->title); ?></td><td><?php echo e($application->candidate_snapshot['education'] ?? 'Not provided'); ?></td>
                            <td><?php echo e(implode(', ', \App\Support\ProfileSkills::items($application->candidate_snapshot['skills'] ?? null)) ?: 'Not provided'); ?></td>
                            <td class="applicant-match"><?php echo e(! $match['total'] ? 'Requirements not specified' : (! $match['known'] ? 'Skills not provided'
                                : trans_choice(':count matching skill|:count matching skills', count($match['matched'])))); ?></td>
                            <td><?php echo $__viewRenderer->component('status-chip', ['status' => $application->recruitmentStatus()], ''); ?></td>
                            <td><a class="button button-secondary button-compact" href="<?php echo e(route('applications.show', $application)); ?>">View application</a></td></tr>
                    <?php endforeach; if ($empty1): ?><tr><td colspan="7"><?php echo ($filters['sort'] ?? '') === 'best_match' ? 'No applicants have matching required skills for these filters. Try All stages or Newest first.' : 'No applicants found.'; ?></td></tr><?php endif; ?></tbody>
                </table></div><?php echo $__viewRenderer->component('page-links', ['records' => $applications], ''); ?>
            </section>
        <?php else: ?>
        <section class="dashboard-panel">
            <div class="table-scroll" tabindex="0" role="region" aria-label="Applications">
                <table  class="<?php echo e(\App\View\Attributes::classes(['record-table', 'admin-application-table' => $isAdmin])); ?>">
                    <thead>
                        <tr>
                            <th>
                                Position
                            </th>
                            <th>
                                Company
                            </th>
                            <th>
                                Student
                            </th>
                            <th>
                                Applied
                            </th>
                            <th>
                                Company response
                            </th>
                            <th>
                                Offer decision
                            </th>
                            <th>
                                Academic approval
                            </th>
                            <th>Placement</th>
                            <?php if ($isAdmin): ?>
                                <th scope="col" class="table-row-action">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $empty2 = true; foreach ($applications as $application): $empty2 = false; ?>
                            <tr>
                                <td>
                                    <?php if ($isAdmin): ?>
                                        <?php echo e($application->opportunity->title); ?>
                                    <?php else: ?>
                                        <a href="<?php echo e(route('applications.show', $application)); ?>">
                                            <?php echo e($application->opportunity->title); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo e($application->opportunity->company->name); ?>
                                </td>
                                <td>
                                    <?php echo e($application->student->name); ?>
                                </td>
                                <td>
                                    <?php echo e($application->created_at->format('d M Y')); ?>
                                </td>
                                <td>
                                    <?php echo $__viewRenderer->component('status-chip', ['status' => $application->company_response], ''); ?>
                                </td>
                                <td>
                                    <?php echo $__viewRenderer->component('status-chip', ['status' => $application->student_decision], ''); ?>
                                </td>
                                <td>
                                    <?php echo $__viewRenderer->component('status-chip', ['status' => $application->academic_decision], ''); ?>
                                </td>
                                <td>
                                    <?php echo e($application->placement ? 'Confirmed' : 'Not confirmed'); ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="table-row-action">
                                        <a class="button button-compact" href="<?php echo e(route('applications.show', $application)); ?>"
                                            aria-label="View application for <?php echo e($application->opportunity->title); ?>">
                                            View
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; if ($empty2): ?>
                            <tr>
                                <td colspan="<?php echo e($isAdmin ? 9 : 8); ?>">
                                    No applications found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php echo $__viewRenderer->component('page-links', ['records' => $applications], ''); ?>
        </section>
        <?php endif; ?>
    </div>
<?php $__view->stop(); ?>
