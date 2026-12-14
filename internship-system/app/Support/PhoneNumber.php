<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Support;

final class PhoneNumber
{
    public const HTML_PATTERN = '0[0-9]{9,10}';
    public const PATTERN = '/\A'.self::HTML_PATTERN.'\z/';
    public const RULE = 'regex:'.self::PATTERN;
    public const ERROR = 'Enter a phone number starting with 0 and containing 10 or 11 digits only.';

    public static function valid(mixed $value): bool
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1;
    }
}
