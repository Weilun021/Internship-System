<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipOpportunity;
use App\Models\User;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

class SavedItemsService
{
    public function saveOpportunity(User $student, InternshipOpportunity $opportunity): void
    {
        abort_unless($student->role === UserRole::Student, 403);
        abort_unless(InternshipOpportunity::readable()->whereKey($opportunity->id)->exists(), 403);
        $student->savedOpportunities()->firstOrCreate(['internship_opportunity_id' => $opportunity->id]);
    }

    public function saveSearch(User $student, array $data): void
    {
        abort_unless($student->role === UserRole::Student, 403);
        DB::transaction(function () use ($student, $data): void {
            $student = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($student->savedSearches()->count() < 30, 'Remove a saved search before adding another.');
            $filters = collect($data)->only(['q', 'location', 'availability'])
                ->filter(fn ($value) => $value !== null && $value !== '')->all();
            $label = trim($data['label'] ?? '') ?: Str::limit($filters['q'] ?? $filters['location'] ?? 'All internships', 80, '');
            $student->savedSearches()->create(['label' => $label, 'filters' => $filters]);
        });
    }
}
