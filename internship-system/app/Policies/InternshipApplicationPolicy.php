<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\User;

class InternshipApplicationPolicy
{
    public function view(User $user, InternshipApplication $application): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::Supervisor && $application->supervisor_id === $user->id && ! $application->hasMissedCohort())
            || ($user->role === UserRole::Student && $application->student_id === $user->id)
            || ($user->role === UserRole::Company && $application->opportunity->company->user_id === $user->id);
    }

    public function studentDecision(User $user, InternshipApplication $application): bool
    {
        return $user->role === UserRole::Student && $application->student_id === $user->id;
    }

    public function companyResponse(User $user, InternshipApplication $application): bool
    {
        return $user->role === UserRole::Company && $application->opportunity->company->user_id === $user->id;
    }

    public function review(User $user, InternshipApplication $application): bool
    {
        return $user->role === UserRole::Supervisor && $application->supervisor_id === $user->id && ! $application->hasMissedCohort();
    }

    public function confirm(User $user, InternshipApplication $application): bool
    {
        return $user->role === UserRole::Admin;
    }
}
