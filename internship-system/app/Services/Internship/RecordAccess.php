<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\InternshipPlacement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class RecordAccess
{
    public function applications(User $user): Builder
    {
        $query = InternshipApplication::query()->with(['student', 'opportunity.company', 'placement', 'latestInterview']);

        return match ($user->role) {
            UserRole::Admin => $query,
            UserRole::Student => $query->where('student_id', $user->id),
            UserRole::Company => $query->whereHas('opportunity.company', fn ($q) => $q->where('user_id', $user->id)),
            UserRole::Supervisor => $query->where('supervisor_id', $user->id)->withoutMissedCohorts(),
        };
    }

    public function filteredApplications(User $user, array $filters): Builder
    {
        $query = $this->applications($user);
        foreach (['response' => 'company_response', 'offer' => 'student_decision', 'approval' => 'academic_decision'] as $field => $column) {
            if ($user->role === UserRole::Company && $field === 'approval') {
                continue;
            }
            $query->when($filters[$field] ?? null, fn ($rows, $value) => $rows->where($column, $value));
        }
        if (filled($filters['placement'] ?? null)) {
            $filters['placement'] === 'confirmed' ? $query->has('placement') : $query->doesntHave('placement');
        }

        return $query->when($filters['q'] ?? null, function ($rows, $value) use ($user): void {
            $term = '%'.addcslashes($value, '%_\\').'%';
            $rows->where(fn ($search) => $search
                ->whereHas('opportunity', fn ($opportunities) => $opportunities->where('title', 'like', $term))
                ->when($user->role !== UserRole::Company, fn ($search) => $search->orWhereHas('opportunity.company', fn ($companies) => $companies->where('name', 'like', $term)))
                ->orWhereHas('student', fn ($students) => $students->where('name', 'like', $term)->orWhere('student_id', 'like', $term)));
        })->when($filters['from'] ?? null, fn ($rows, $date) => $rows->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($rows, $date) => $rows->whereDate('created_at', '<=', $date));
    }

    public function placementRequests(User $user, array $filters = []): Builder
    {
        abort_if($user->role === UserRole::Company, 403);

        return $this->filteredApplications($user, array_intersect_key($filters, ['q' => true, 'approval' => true]))
            ->withoutMissedCohorts()
            ->without('latestInterview')->with(['session', 'supervisor'])
            ->whereNotNull('request_submitted_at')->whereNull('withdrawn_at')
            ->whereIn('company_response', ['accepted', 'external_offer'])->where('student_decision', 'accepted')
            ->whereDoesntHave('placement');
    }

    public function placementConfirmations(User $user, array $filters = []): Builder
    {
        abort_unless($user->role === UserRole::Admin, 403);

        return $this->placementRequests($user, array_intersect_key($filters, ['q' => true]))
            ->where('academic_decision', 'approved');
    }

    public function placements(User $user): Builder
    {
        $query = InternshipPlacement::query()->with(['student:id,name', 'company:id,name,user_id', 'supervisor:id,name']);

        return match ($user->role) {
            UserRole::Admin => $query,
            UserRole::Student => $query->where('student_id', $user->id),
            UserRole::Supervisor => $query->where('supervisor_id', $user->id),
            UserRole::Company => $query->whereHas('company', fn ($q) => $q->where('user_id', $user->id)),
        };
    }
}
