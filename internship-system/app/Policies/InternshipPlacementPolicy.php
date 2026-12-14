<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InternshipPlacement;
use App\Models\User;

class InternshipPlacementPolicy
{
    public function view(User $user, InternshipPlacement $placement): bool
    {
        return $user->role === UserRole::Admin
            || ($user->role === UserRole::Student && $placement->student_id === $user->id)
            || ($user->role === UserRole::Supervisor && $placement->supervisor_id === $user->id)
            || ($user->role === UserRole::Company && $placement->company->user_id === $user->id);
    }

    public function manage(User $user, InternshipPlacement $placement): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function startAll(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function releaseResult(User $user, InternshipPlacement $placement): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function viewProgress(User $user, InternshipPlacement $placement): bool
    {
        return $user->role !== UserRole::Company && $this->view($user, $placement);
    }

    public function setRequirements(User $user, InternshipPlacement $placement): bool
    {
        return $user->role === UserRole::Supervisor && $placement->supervisor_id === $user->id;
    }
}
