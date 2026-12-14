<!-- Module owner: Leow Wei Lun. Module: M3 Applications and Placements. -->
<details class="dashboard-panel application-job-details" open>
    <summary>Job details</summary>
    <section class="application-company-details" aria-label="Company details">
        <header><p class="helper">Company information</p><h2><?php echo e($advertised['company_name'] ?? $application->opportunity->company->name); ?></h2></header>
        <dl class="application-company-facts">
            <div><dt>Industry</dt><dd><?php echo e(($advertised['company_industry'] ?? null) ?: 'Not provided'); ?></dd></div>
            <?php $companyWebsite = $advertised['company_website'] ?? null; ?>
            <div><dt>Website</dt><dd>
                <?php if ($companyWebsite && filter_var($companyWebsite, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($companyWebsite, PHP_URL_SCHEME)), ['http', 'https'], true)): ?>
                    <a href="<?php echo e($companyWebsite); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($companyWebsite); ?></a>
                <?php else: ?><?php echo e($companyWebsite ?: 'Not provided'); ?><?php endif; ?>
            </dd></div>
            <div class="application-company-address"><dt>Company address</dt><dd class="preserve-lines"><?php echo e(($advertised['company_address'] ?? null) ?: 'Not provided'); ?></dd></div>
        </dl>
    </section>
    <dl class="job-facts">
        <?php foreach (['About the company' => $advertised['company_description'] ?? null,
            'Responsibilities' => $advertised['description'] ?? null,
            'Required skills' => $advertised['required_skills'] ?? null,
            'Requirements' => $advertised['requirements'] ?? null,
            'Internship duration' => $advertised['duration'] ?? null,
            'Working arrangement' => $advertised['working_arrangement'] ?? null,
            'Internship start date' => ! empty($advertised['starts_on']) ? (new \DateTimeImmutable($advertised['starts_on']))->format('d M Y') : null,
            'Application deadline' => ! empty($advertised['closing_date']) ? (new \DateTimeImmutable($advertised['closing_date']))->format('d M Y') : null,
            'Monthly allowance' => isset($advertised['allowance']) ? 'RM '.number_format((float) $advertised['allowance'], 2) : null] as $label => $value): ?>
            <div><dt><?php echo e($label); ?></dt><dd class="preserve-lines"><?php echo e($value !== null && $value !== '' ? $value : 'Not specified'); ?></dd></div>
        <?php endforeach; ?>
    </dl>
</details>
