<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Validation;

final class PasswordRule
{
    public function __construct(public int $minimum) {}

    public static function min(int $minimum): self
    {
        return new self($minimum);
    }

    public function mixedCase(): self
    {
        return $this;
    }

    public function numbers(): self
    {
        return $this;
    }

    public function symbols(): self
    {
        return $this;
    }

    public function valid(mixed $value): bool
    {
        return is_string($value) && mb_strlen($value) >= $this->minimum && strlen($value) <= 72
            && preg_match('/[a-z]/', $value) && preg_match('/[A-Z]/', $value)
            && preg_match('/[0-9]/', $value) && preg_match('/[\p{P}\p{S}]/u', $value);
    }
}
