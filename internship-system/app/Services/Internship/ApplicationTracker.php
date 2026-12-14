<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Models\User;

class ApplicationTracker
{
    public function rejected(User $student, array $filters)
    {
        return app(RecordAccess::class)->filteredApplications($student, array_intersect_key($filters, ['q' => true]))
            ->where('company_response', 'rejected')->latest('id')->paginate(12, ['*'], 'rejected_page')->withQueryString();
    }

    public function lanes(User $student, array $filters): array
    {
        $base = app(RecordAccess::class)->filteredApplications($student, $filters)->where('company_response', '!=', 'rejected');
        $open = (clone $base)->whereNull('withdrawn_at')->whereIn('company_response', ['pending', 'shortlisted']);
        $interview = fn ($query) => $query->whereIn('status', ['scheduled', 'completed']);
        $saved = $student->savedOpportunities()->with('opportunity.company')
            ->whereHas('opportunity', fn ($query) => $query->readable()
                ->whereDoesntHave('applications', fn ($q) => $q->where('student_id', $student->id))
                ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($search) => $search->where('title', 'like', '%'.$term.'%')
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', '%'.$term.'%')))));
        $queries = ['Saved' => $saved, 'Applications' => (clone $open)->whereDoesntHave('latestInterview', $interview),
            'Interviewing' => $open->whereHas('latestInterview', $interview),
            'Decisions' => $base->where(fn ($q) => $q->whereNotNull('withdrawn_at')->orWhereNotIn('company_response', ['pending', 'shortlisted']))];
        $lanes = [];
        foreach ($queries as $label => $query) {
            $lanes[$label] = $query->latest('id')->paginate(8, ['*'], strtolower($label).'_page')->withQueryString();
        }

        return $lanes;
    }
}
