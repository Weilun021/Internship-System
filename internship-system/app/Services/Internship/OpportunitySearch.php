<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipOpportunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class OpportunitySearch
{
    public function forUser(User $user, array $filters): Builder
    {
        abort_unless(in_array($user->role, [UserRole::Student, UserRole::Company, UserRole::Admin], true), 403);
        $query = InternshipOpportunity::with('company.contact')->whereHas('company', fn ($company) => $company->whereNotNull('user_id'));
        if ($user->role === UserRole::Company) {
            $query->whereHas('company', fn ($company) => $company->where('user_id', $user->id));
            $availability = $filters['availability'] ?? 'all';
            if ($availability === 'open') {
                $query->available();
            } elseif ($availability === 'closed') {
                $query->where('status', 'closed');
            }
        } else {
            $query->available();
        }
        $query->when($filters['q'] ?? null, function ($query, $term) use ($user): void {
            $query->where(function ($search) use ($term, $user): void {
                $term = '%'.addcslashes($term, '%_\\').'%';
                $search->where('title', 'like', $term);
                if ($user->role !== UserRole::Company) {
                    $search->orWhere('location', 'like', $term)
                        ->orWhereHas('company', fn ($company) => $company->where('name', 'like', $term));
                }
            });
        });
        $query->when($filters['location'] ?? null, fn ($query, $location) => $query->where('location', 'like', '%'.$location.'%'));

        return $query;
    }
}
