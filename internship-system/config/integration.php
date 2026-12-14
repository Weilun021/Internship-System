<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

return [
    'base_url' => env('INTEGRATION_BASE_URL', 'http://127.0.0.1:8002'),
    'consumers' => [
        'accounts' => ['token' => env('INTEGRATION_ACCOUNTS_TOKEN'), 'scopes' => ['placements:read']],
        'applications' => ['token' => env('INTEGRATION_APPLICATIONS_TOKEN'), 'scopes' => ['opportunities:read', 'accounts:read', 'progress:read']],
        'progress' => ['token' => env('INTEGRATION_PROGRESS_TOKEN'), 'scopes' => ['placements:read']],
        'assessment' => ['token' => env('INTEGRATION_ASSESSMENT_TOKEN'), 'scopes' => ['placements:read', 'progress:read']],
        'reporting' => ['token' => env('INTEGRATION_REPORTING_TOKEN'), 'scopes' => ['placements:read', 'progress:read', 'evaluations:read']],
        'companies' => ['token' => env('INTEGRATION_COMPANIES_TOKEN'), 'scopes' => ['reports:read']],
    ],
];
