<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Models\User;

final class Gate
{
    public static function forUser(User $user): PolicyGate
    {
        return new PolicyGate($user);
    }

    public static function authorize(string $ability, mixed $arguments): void
    {
        (new PolicyGate(auth()->user()))->authorize($ability, $arguments);
    }

    public static function allows(string $ability, mixed $arguments): bool
    {
        return (new PolicyGate(auth()->user()))->allows($ability, $arguments);
    }
}
