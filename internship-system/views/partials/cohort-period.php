<!-- Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. -->
<div data-cohort-period>
    <div class="form-grid">
        <div class="profile-field">
            <label for="cohort-internship-start">Internship start date</label>
            <input id="cohort-internship-start" type="text" value="<?php echo e(\App\Support\DateDisplay::value($cohortPeriod['start'] ?? '')); ?>" readonly data-cohort-start>
        </div>
        <div class="profile-field">
            <label for="cohort-internship-end">Internship end date</label>
            <input id="cohort-internship-end" type="text" value="<?php echo e(\App\Support\DateDisplay::value($cohortPeriod['end'] ?? '')); ?>" readonly data-cohort-end>
        </div>
    </div>
    <p class="helper">These dates follow your cohort and are managed by Admin.</p>
</div>
