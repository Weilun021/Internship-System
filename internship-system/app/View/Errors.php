<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class Errors
{
    public function __construct(private array $messages = []) {}

    public function any(): bool
    {
        return $this->messages !== [];
    }

    public function has(string $key): bool
    {
        return isset($this->messages[$key]);
    }

    public function first(?string $key = null): string
    {
        return (string) ($key ? ($this->messages[$key] ?? '') : ($this->all()[0] ?? ''));
    }

    public function all(): array
    {
        $result = [];
        array_walk_recursive($this->messages, function ($message) use (&$result) {
            $result[] = (string) $message;
        });

        return $result;
    }
}
