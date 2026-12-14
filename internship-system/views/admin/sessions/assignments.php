<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Supervisor assignments'); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/batch-assignments.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>Supervisor assignments</h1>
        <?php $empty1 = true; foreach ($sessions as $session): $empty1 = false; ?>
            <?php
                $cohortAssignments = $assignments->where('training_session_id', $session->id)->keyBy('student_id');
                $counts = $cohortAssignments->countBy('supervisor_id');
                $cohortStudents = $students->where('training_session_id', $session->id);
                $retry = $errors->any() && (string) $session->id === old('assignment_cohort');
                $expanded = $retry || $session->id === session('assignment_cohort');
                $selectedSupervisor = $retry ? old('supervisor_id') : null;
                $selectedStudents = $retry ? (array) old('student_ids', []) : [];
                $reason = $retry ? old('reason') : null;
            ?>
            <details class="dashboard-panel assignment-cohort" <?php if ($expanded): ?> open <?php endif; ?>>
                <summary class="assignment-cohort-title"><?php echo e($session->name); ?></summary>
                <form method="post" action="<?php echo e(route('sessions.assign', $session)); ?>" class="stack assignment-form" data-batch-assignment>
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="assignment_cohort" value="<?php echo e($session->id); ?>">
                    <div class="workflow-field">
                        <label for="supervisor-<?php echo e($session->id); ?>">Supervisor <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                        <select id="supervisor-<?php echo e($session->id); ?>" name="supervisor_id" data-batch-supervisor required>
                            <option value="">Select supervisor</option>
                            <?php foreach ($supervisors as $supervisor): ?>
                                <?php $capacity = $supervisor->supervisorCapacities->firstWhere('training_session_id', $session->id)?->capacity ?? \App\Models\SupervisorCapacity::DEFAULT_CAPACITY; ?>
                                <option
                                    value="<?php echo e($supervisor->id); ?>"
                                    data-faculty="<?php echo e($supervisor->faculty->value); ?>"
                                    data-branch="<?php echo e($supervisor->branch->value); ?>"
                                    <?php echo ((string) $supervisor->id === $selectedSupervisor) ? ' selected' : ''; ?>
                                >
                                    <?php echo e($supervisor->name); ?> · <?php echo e($supervisor->faculty->value); ?> · <?php echo e($supervisor->branch->label()); ?> · <?php echo e($counts->get($supervisor->id, 0)); ?>/<?php echo e($capacity); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <fieldset class="assignment-students">
                        <legend>Students <?php echo $__viewRenderer->component('required-mark', [], ''); ?></legend>
                        <p class="helper">Select students from the same faculty and branch.</p>
                        <div class="table-scroll" tabindex="0" role="region" aria-label="Students in <?php echo e($session->name); ?>">
                            <table class="record-table assignment-table">
                                <thead>
                                    <tr>
                                        <th scope="col" class="assignment-select">Select</th>
                                        <th scope="col">Student</th>
                                        <th scope="col">Faculty</th>
                                        <th scope="col">Branch</th>
                                        <th scope="col">Current supervisor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $empty2 = true; foreach ($cohortStudents as $student): $empty2 = false; ?>
                                        <tr
                                            data-batch-student
                                            data-faculty="<?php echo e($student->faculty?->value); ?>"
                                            data-branch="<?php echo e($student->branch?->value); ?>"
                                        >
                                            <td class="assignment-select">
                                                <label class="assignment-checkbox">
                                                    <input
                                                        type="checkbox"
                                                        name="student_ids[]"
                                                        value="<?php echo e($student->id); ?>"
                                                        aria-label="Select <?php echo e($student->name); ?>"
                                                        <?php echo (in_array((string) $student->id, $selectedStudents, true)) ? ' checked' : ''; ?>
                                                    >
                                                </label>
                                            </td>
                                            <td>
                                                <strong class="assignment-student-name"><?php echo e($student->name); ?></strong>
                                                <?php if ($student->student_id): ?>
                                                    <span class="assignment-student-id"><?php echo e($student->student_id); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo e($student->faculty?->value ?? '—'); ?></td>
                                            <td><?php echo e($student->branch?->label() ?? '—'); ?></td>
                                            <td><?php echo e($cohortAssignments->get($student->id)?->supervisor?->name ?? 'Unassigned'); ?></td>
                                        </tr>
                                    <?php endforeach; if ($empty2): ?>
                                        <tr>
                                            <td colspan="5">No active students in this cohort.</td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr data-no-matching-students hidden>
                                        <td colspan="5">No students match this supervisor’s faculty and branch.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </fieldset>
                    <div class="workflow-field">
                        <label for="assignment-reason-<?php echo e($session->id); ?>">Reason (required for reassignment)</label>
                        <textarea
                            id="assignment-reason-<?php echo e($session->id); ?>"
                            name="reason"
                            rows="3"
                            maxlength="500"
                            <?php if ($retry && $errors->has('reason')): ?> aria-invalid="true" <?php endif; ?>
                        ><?php echo e(is_string($reason) ? $reason : ''); ?></textarea>
                    </div>
                    <button class="button">Save assignments</button>
                </form>
            </details>
        <?php endforeach; if ($empty1): ?>
            <p class="empty-state">No current cohorts.</p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $sessions], ''); ?>
    </div>
<?php $__view->stop(); ?>
