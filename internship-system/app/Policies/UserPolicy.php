<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function update(User $user, User $account): bool
    {
        return $user->is($account)
            && $user->status === AccountStatus::Active;
    }

    public function manageSupervisors(User $user): bool
    {
        return $user->role === UserRole::Admin
            && $user->status === AccountStatus::Active;
    }
}
