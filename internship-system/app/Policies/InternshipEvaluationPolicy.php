<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\InternshipEvaluation;
use App\Models\User;

class InternshipEvaluationPolicy
{
    public function view(User $user, InternshipEvaluation $evaluation): bool
    {
        return $user->role === UserRole::Supervisor && $evaluation->reviewer_type === 'academic'
            && $evaluation->reviewer_id === $user->id && $evaluation->placement->supervisor_id === $user->id;
    }

    public function score(User $user, InternshipEvaluation $evaluation): bool
    {
        return $user->role === UserRole::Supervisor && $evaluation->reviewer_type === 'academic'
            && $evaluation->reviewer_id === $user->id
            && $this->view($user, $evaluation)
            && ! $evaluation->placement->result()->exists();
    }
}
