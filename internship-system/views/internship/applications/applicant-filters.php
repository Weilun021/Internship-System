<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<form method="get" class="dashboard-panel applicant-search">
    <div class="applicant-filter-grid">
        <?php echo $__viewRenderer->component('form-field', ['name' => 'vacancy', 'label' => 'Vacancy', 'value' => $filters['vacancy'] ?? '',
            'options' => ['' => 'All my vacancies'] + $vacancies->mapWithKeys(fn ($vacancy) => [$vacancy->id => $vacancy->title])->all()], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'q', 'label' => 'Student or position', 'value' => $filters['q'] ?? '', 'maxlength' => '120'], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'stage', 'label' => 'Recruitment stage', 'value' => $filters['stage'] ?? '',
            'options' => ['' => 'All stages'] + \App\Services\Internship\ApplicantMatchingService::STAGES], ''); ?>
        <?php echo $__viewRenderer->component('form-field', ['name' => 'sort', 'label' => 'Sort applicants', 'value' => $filters['sort'] ?? 'newest',
            'options' => ['newest' => 'Newest first', 'oldest_unreviewed' => 'Oldest unreviewed', 'best_match' => 'Best skills match']], ''); ?>
        <div class="row-actions applicant-filter-actions">
            <a class="button button-secondary" href="<?php echo e(route('applications.index')); ?>">Clear filters</a>
            <button class="button">Filter applicants</button>
        </div>
    </div>
</form>
