<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */ $__view->extend('layouts.workspace'); ?>
<?php $__view->section('title', 'Student resources'); ?>
<?php $__view->push('scripts'); ?>
    <script src="<?php echo e(asset('js/resource-attachments.js')); ?>" defer></script>
<?php $__view->stop(); ?>
<?php $__view->section('content'); ?>
    <?php
        $categories = \App\Models\StudentResource::CATEGORIES;
        $faculties = collect(\App\Enums\Faculty::cases())->mapWithKeys(fn ($faculty) => [$faculty->value => $faculty->label()])->all();
    ?>
    <div class="workflow-page">
        <h1>Student resources</h1>
        <details class="dashboard-panel" <?php if ($errors->any()): ?> open <?php endif; ?>>
            <summary>Create resource</summary>
            <form method="post" action="<?php echo e(route('templates.store')); ?>" enctype="multipart/form-data" class="stack">
                <?php echo csrf_field(); ?>
                <div class="form-grid">
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'title', 'label' => 'Title', 'required' => true, 'maxlength' => '160'], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'category', 'label' => 'Category', 'required' => true, 'bounded' => true, 'options' => ['' => 'Select category'] + $categories], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'training_session_id', 'label' => 'Cohort', 'options' => ['' => 'All cohorts'] + $sessions->all()], ''); ?>
                    <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty audience', 'options' => ['' => 'All faculties'] + $faculties], ''); ?>
                </div>
                <?php echo $__viewRenderer->component('form-field', ['name' => 'description', 'label' => 'Instructions (optional)', 'type' => 'textarea', 'maxlength' => '2000'], ''); ?>
                <div class="workflow-field resource-upload-field" data-resource-attachments>
                    <label for="resource-documents">Attachments <?php echo $__viewRenderer->component('required-mark', [], ''); ?></label>
                    <input
                        id="resource-documents"
                        type="file"
                        name="documents[]"
                        accept=".pdf,.docx"
                        multiple
                        required
                        aria-describedby="attachment-limit"
                    >
                    <p id="attachment-limit" class="helper">Up to 3 PDF or DOCX files. 10 MB per file.</p>
                    <ul class="resource-upload-list" aria-label="Selected attachments" data-resource-file-list hidden></ul>
                    <p class="helper" role="status" data-resource-file-count></p>
                    <p class="helper resource-upload-error" role="alert" data-resource-file-error></p>
                    <template data-resource-file-row>
                        <li>
                            <span data-resource-file-name></span>
                            <button class="button button-secondary resource-remove-file" type="button">
                                <span aria-hidden="true">×</span>
                            </button>
                        </li>
                    </template>
                </div>
                <button class="button">Upload resource</button>
            </form>
        </details>

        <form method="get" class="dashboard-panel search-grid resource-filters">
            <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Search resources or files', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'category', 'label' => 'Category', 'value' => $filters['category'] ?? '', 'bounded' => true, 'options' => ['' => 'All categories'] + $categories], ''); ?>
            <?php echo $__viewRenderer->component('form-field', ['name' => 'faculty', 'label' => 'Faculty', 'value' => $filters['faculty'] ?? '', 'options' => ['' => 'All faculties'] + $faculties], ''); ?>
            <div class="action-row search-actions">
                <?php if (array_filter($filters)): ?>
                    <a class="button button-secondary" href="<?php echo e(route('templates.index')); ?>">Clear</a>
                <?php endif; ?>
                <button class="button">Search</button>
            </div>
        </form>
        <?php echo $__viewRenderer->partial('internship.resources.list', ['managed' => true], get_defined_vars()); ?>
        <?php echo $__viewRenderer->component('page-links', ['records' => $resources], ''); ?>
    </div>
<?php $__view->stop(); ?>
