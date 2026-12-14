<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'My resumes'); ?>
<?php $__view->section('content'); ?>
    <div class="workflow-page resume-page">
        <h1>My resumes</h1>
        <section class="dashboard-panel" aria-label="Upload resumes">
            <?php echo $__viewRenderer->partial('internship.resumes.upload', [], get_defined_vars()); ?>
        </section>
        <section class="dashboard-panel" aria-labelledby="saved-resumes">
            <h2 id="saved-resumes">Saved versions</h2>
            <?php echo $__viewRenderer->partial('internship.resumes.list', ['selectable' => false], get_defined_vars()); ?>
            <?php echo $__viewRenderer->component('page-links', ['records' => $resumes], ''); ?>
        </section>
    </div>
<?php $__view->stop(); ?>
