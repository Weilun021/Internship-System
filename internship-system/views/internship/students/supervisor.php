<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'My students'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>My students</h1>
        <?php $empty1 = true; foreach ($cohorts as $cohort): $empty1 = false; ?>
            <?php $assignments = $studentsByCohort->get($cohort->id, collect()); ?>
            <details class="dashboard-panel assignment-cohort supervisor-cohort" <?php echo request()->filled('student') ? 'open' : ''; ?>>
                <summary class="assignment-cohort-title">
                    <span><?php echo e($cohort->name); ?></span>
                    <span class="status-chip"><?php echo e(trans_choice(':count student|:count students', $assignments->count())); ?></span>
                </summary>
                <div class="table-scroll">
                    <table class="record-table">
                        <thead>
                            <tr>
                                <th scope="col">Student</th>
                                <th scope="col">Email</th>
                                <th scope="col">Phone</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assignment): ?>
                                <tr>
                                    <th scope="row">
                                        <?php echo e($assignment->student->name); ?>
                                        <?php if ($assignment->student->student_id): ?>
                                            <small class="muted-text"><?php echo e($assignment->student->student_id); ?></small>
                                        <?php endif; ?>
                                    </th>
                                    <td>
                                        <?php echo e($assignment->student->email); ?>
                                    </td>
                                    <td>
                                        <?php if ($assignment->student->phone_number): ?>
                                            <?php echo e($assignment->student->phone_number); ?>
                                        <?php else: ?>
                                            <span class="muted-text">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endforeach; if ($empty1): ?>
            <p class="dashboard-panel muted-text">No students assigned yet.</p>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $cohorts], ''); ?>
    </div>
<?php $__view->stop(); ?>
