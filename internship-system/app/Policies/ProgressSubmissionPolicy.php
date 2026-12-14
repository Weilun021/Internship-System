<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ProgressSubmission;
use App\Models\User;

class ProgressSubmissionPolicy
{
    public function view(User $user, ProgressSubmission $submission): bool
    {
        return $user->can('viewProgress', $submission->placement);
    }

    public function update(User $user, ProgressSubmission $submission): bool
    {
        return $submission->kind === 'report' && $user->role === UserRole::Student
            && $submission->placement->student_id === $user->id;
    }

    public function review(User $user, ProgressSubmission $submission): bool
    {
        return $user->role === UserRole::Supervisor && $submission->placement->supervisor_id === $user->id;
    }
}
