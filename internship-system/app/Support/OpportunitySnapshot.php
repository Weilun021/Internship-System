<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Support;

use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;

final class OpportunitySnapshot
{
    public static function details(InternshipOpportunity $opportunity): array
    {
        return $opportunity->only(['title', 'location', 'description', 'requirements', 'required_skills', 'duration',
            'application_question', 'working_arrangement', 'working_hours', 'allowance']) + [
                'company_name' => $opportunity->company->name,
                'company_description' => $opportunity->company->description,
                'company_address' => $opportunity->company->address,
                'company_industry' => $opportunity->company->industry,
                'company_website' => $opportunity->company->website,
                'starts_on' => $opportunity->starts_on?->toDateString(),
                'closing_date' => $opportunity->closing_date?->toDateString(),
            ];
    }

    public static function capture(InternshipOpportunity $opportunity, string $source): array
    {
        return self::details($opportunity) + ['captured_at' => now()->toIso8601String(), 'source' => $source];
    }

    public static function forApplication(InternshipApplication $application): array
    {
        $details = $application->candidate_snapshot['opportunity'] ?? self::details($application->opportunity);
        foreach (['description', 'address', 'industry', 'website'] as $field) {
            if (! array_key_exists('company_'.$field, $details)) {
                $details['company_'.$field] = $application->opportunity->company->{$field};
            }
        }

        return $details;
    }

    public static function version(InternshipOpportunity $opportunity): string
    {
        return hash('sha256', json_encode(self::details($opportunity), JSON_THROW_ON_ERROR));
    }
}
