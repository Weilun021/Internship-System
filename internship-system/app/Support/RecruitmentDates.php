<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Support;

use Carbon\CarbonImmutable;
use Closure;

final class RecruitmentDates
{
    public static function today(): string
    {
        return now('Asia/Kuala_Lumpur')->toDateString();
    }

    public static function futureMinimum(): string
    {
        return now('Asia/Kuala_Lumpur')->addMinute()->format('Y-m-d\TH:i');
    }

    public static function dateAllowed(mixed $value, ?string $preserved = null, bool $futureDate = false): bool
    {
        if (blank($value)) {
            return true;
        }
        if (! is_string($value) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return false;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value
            && ($value === $preserved || ($futureDate ? $value > self::today() : $value >= self::today()));
    }

    public static function minimumDate(?string $preserved = null): string
    {
        return filled($preserved) && $preserved < self::today() ? $preserved : self::today();
    }

    public static function onOrAfterToday(string $message, ?string $preserved = null): Closure
    {
        return static function ($field, $value, $fail) use ($message, $preserved): void {
            if (is_string($value) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)
                && ! self::dateAllowed($value, $preserved)) {
                $fail($message);
            }
        };
    }

    public static function afterToday(string $message, ?string $preserved = null): Closure
    {
        return static function ($field, $value, $fail) use ($message, $preserved): void {
            if (is_string($value) && preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)
                && ! self::dateAllowed($value, $preserved, true)) {
                $fail($message);
            }
        };
    }

    public static function futureTime(string $message): Closure
    {
        return static function ($field, $value, $fail) use ($message): void {
            if (! is_string($value) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $value)) {
                return;
            }
            try {
                $time = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, 'Asia/Kuala_Lumpur');
                if ($time->format('Y-m-d\TH:i') === $value && $time->lessThanOrEqualTo(now())) {
                    $fail($message);
                }
            } catch (\Throwable) {
                // Let the date-format rule report malformed input.
            }
        };
    }
}
