<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Models\User;

final class PolicyGate
{
    public function __construct(private ?User $actor) {}

    public function allows(string $ability, mixed $arguments): bool
    {
        $arguments = is_array($arguments) ? $arguments : [$arguments];
        $target = $arguments[0] ?? null;
        $model = is_object($target) ? $target::class : $target;
        $short = is_string($model) ? substr($model, strrpos($model, '\\') + 1) : '';
        $policy = 'App\\Policies\\'.$short.'Policy';
        if (! $this->actor || ! class_exists($policy) || ! method_exists($policy, $ability)) {
            return false;
        }
        if (is_string($target)) {
            array_shift($arguments);
        }

        return (bool) (new $policy)->{$ability}($this->actor, ...$arguments);
    }

    public function authorize(string $ability, mixed $arguments): void
    {
        abort_unless($this->allows($ability, $arguments), 403);
    }
}
