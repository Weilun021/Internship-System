<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

use Closure;

final class PersonName
{
    public static function withoutNumbers(): Closure
    {
        return static function ($field, $value, $fail): void {
            if (is_string($value) && preg_match('/\p{N}/u', $value)) {
                $fail('Enter your full name without numbers.');
            }
        };
    }
}
