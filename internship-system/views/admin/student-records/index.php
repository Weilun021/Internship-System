<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Student enrollment'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page">
        <h1>
            Student enrollment
        </h1>
        <details class="dashboard-panel">
            <summary>
                Create student account
            </summary>
            <form method="post" action="<?php echo e(route('student-records.store')); ?>" class="stack">
                <?php echo csrf_field(); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'name', 'label' => 'Full name', 'required' => true, 'maxlength' => '120'], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'email', 'label' => 'Student email', 'type' => 'email', 'required' => true], ''); ?>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'student_id', 'label' => 'Student ID (7 digits)', 'required' => true, 'maxlength' => '7'], ''); ?>
                <?php echo $__viewRenderer->component('password-field', ['id' => 'password', 'label' => 'Initial password', 'strength' => true], ''); ?>
                <?php echo $__viewRenderer->component('password-field', ['id' => 'password_confirmation', 'label' => 'Confirm password'], ''); ?>
                <button class="button">
                    Create student
                </button>
            </form>
        </details>
        <section class="dashboard-panel">
            <h2>
                Import students
            </h2>
            <p>
                Use the <code>name</code>, <code>email</code> and <code>student_id</code> columns. Keep Student IDs as text.
            </p>
            <p>
                After import, students choose <strong>Forgot password?</strong> on the sign-in page and enter their university email.
                They use the emailed code to set a password, then sign in and complete their phone number, faculty, branch and cohort.
                Configure SMTP before importing real accounts.
            </p>
            <form
                method="post"
                enctype="multipart/form-data"
                action="<?php echo e(route('student-records.preview')); ?>"
                class="stack"
            >
                <?php echo csrf_field(); ?>
                <label for="student-csv">
                    CSV file (up to 200 students, 512 KB)
                    <?php echo $__viewRenderer->component('required-mark', [], ''); ?>
                </label>
                <input type="file" id="student-csv" name="document" accept=".csv,text/csv" required>
                <button class="button button-secondary">
                    Preview import
                </button>
            </form>
            <?php if ($preview): ?>
                <div class="table-scroll">
                    <table class="workflow-table">
                        <thead>
                            <tr>
                                <th>
                                    Name
                                </th>
                                <th>
                                    Email
                                </th>
                                <th>
                                    Student ID
                                </th>
                                <th>
                                    Faculty
                                </th>
                                <th>
                                    Branch
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($preview as $row): ?>
                                <tr>
                                    <td>
                                        <?php echo e($row['name']); ?>
                                    </td>
                                    <td>
                                        <?php echo e($row['email']); ?>
                                    </td>
                                    <td>
                                        <?php echo e($row['student_id']); ?>
                                    </td>
                                    <td>
                                        <?php echo e($row['faculty'] ?? 'Student completes'); ?>
                                    </td>
                                    <td>
                                        <?php echo e($row['branch'] ?? 'Student completes'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p>
                    The import creates new accounts only.
                </p>
                <form method="post" action="<?php echo e(route('student-records.import')); ?>">
                    <?php echo csrf_field(); ?>
                    <button class="button">
                        Import <?php echo e(count($preview)); ?> students
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </div>
<?php $__view->stop(); ?>
