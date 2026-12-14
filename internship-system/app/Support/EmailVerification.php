<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

final class EmailVerification
{
    public static function required(): bool
    {
        // Verification can be disabled only in local and testing environments.
        return ! app()->environment(['local', 'testing'])
            || (bool) config('auth.email_verification_required', true);
    }
}
