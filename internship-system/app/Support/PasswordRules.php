<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

use App\Validation\PasswordRule as Password;
use Closure;

class PasswordRules
{
    public static function confirmed(): array
    {
        return [
            'required',
            'string',
            'confirmed',
            Password::min(8)->mixedCase()->numbers()->symbols(),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && ! preg_match('/[\p{P}\p{S}]/u', $value)) {
                    $fail('The password must include a special character, such as !, @, or #.');
                }

                // bcrypt limits passwords to 72 bytes, including multibyte characters.
                if (is_string($value) && strlen($value) > 72) {
                    $fail('This password is too long. Please choose a shorter passphrase.');
                }
            },
        ];
    }
}
