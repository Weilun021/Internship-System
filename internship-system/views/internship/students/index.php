<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Students and supervisors'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>Supervisor assignments</h1>
        <?php if (auth()->user()->role === \App\Enums\UserRole::Student): ?>
            <div class="assignment-cards">
                <?php $empty1 = true; foreach ($assignments as $assignment): $empty1 = false; ?>
                    <?php $supervisor = $assignment->supervisor; ?>
                    <article class="dashboard-panel assigned-supervisor">
                        <header>
                            <h2><?php echo e($supervisor->name); ?></h2>
                            <span class="assigned-cohort"><?php echo e($assignment->session->name); ?></span>
                        </header>
                        <dl>
                            <div>
                                <dt>Faculty</dt>
                                <dd><?php echo e($supervisor->faculty?->label() ?? 'Not provided'); ?></dd>
                            </div>
                            <div>
                                <dt>Branch</dt>
                                <dd><?php echo e($supervisor->branch?->label() ?? 'Not provided'); ?></dd>
                            </div>
                            <?php if (! ($supervisor->trashed())): ?>
                                <div>
                                    <dt>Email</dt>
                                    <dd><?php echo e($supervisor->email); ?></dd>
                                </div>
                                <div>
                                    <dt>Phone</dt>
                                    <dd>
                                        <?php if ($supervisor->phone_number): ?>
                                            <?php echo e($supervisor->phone_number); ?>
                                        <?php else: ?>
                                            Not provided
                                        <?php endif; ?>
                                    </dd>
                                </div>
                            <?php endif; ?>
                        </dl>
                    </article>
                <?php endforeach; if ($empty1): ?>
                    <p class="dashboard-panel muted-text">No supervisor assigned yet.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-scroll dashboard-panel">
                <table class="workflow-table">
                    <thead>
                        <tr>
                            <th>
                                Student
                            </th>
                            <th>
                                Session
                            </th>
                            <th>
                                Supervisor
                            </th>
                            <th>
                                Contact
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $empty2 = true; foreach ($assignments as $assignment): $empty2 = false; ?>
                            <tr>
                                <td>
                                    <?php echo e($assignment->student->name); ?>
                                    <br>
                                    <?php echo e($assignment->student->student_id ?? 'Not provided'); ?>
                                </td>
                                <td>
                                    <?php echo e($assignment->session->name); ?>
                                </td>
                                <td>
                                    <?php echo e($assignment->supervisor->name); ?>
                                </td>
                                <td>
                                    <?php echo e($assignment->student->email); ?>
                                    <br>
                                    <?php echo e($assignment->student->phone_number); ?>
                                </td>
                            </tr>
                        <?php endforeach; if ($empty2): ?>
                            <tr>
                                <td colspan="4">
                                    No assignments yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $assignments], ''); ?>
    </div>
<?php $__view->stop(); ?>
