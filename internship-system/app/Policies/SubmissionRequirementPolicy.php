<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\SubmissionRequirement;
use App\Models\User;

class SubmissionRequirementPolicy
{
    public function reportConversation(User $actor, SubmissionRequirement $requirement): bool
    {
        return $requirement->kind === 'report' && (
            ($actor->role === UserRole::Supervisor && $requirement->placement->supervisor_id === $actor->id)
            || ($actor->role === UserRole::Student && $requirement->placement->student_id === $actor->id)
        );
    }
}
