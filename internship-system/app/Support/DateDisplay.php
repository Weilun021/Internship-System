<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

final class DateDisplay
{
    public static function value(mixed $value): mixed
    {
        if (! is_string($value) || ! preg_match('/\A([0-9]{4}-[0-9]{2}-[0-9]{2})([ T][0-9]{2}:[0-9]{2}(?::[0-9]{2})?)?\z/', $value, $match)) {
            return $value;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $match[1]);
        if (! $date || $date->format('Y-m-d') !== $match[1]) {
            return $value;
        }

        return $date->format('d/m/Y').(isset($match[2]) ? ' '.substr($match[2], 1) : '');
    }
}
