<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Validation;

final class Rule
{
    public array $constraints = [];

    public mixed $ignored = null;

    public function __construct(public readonly string $kind, public mixed $value = null, public ?string $column = null) {}

    public static function in(array $values): self
    {
        return new self('in', $values);
    }

    public static function enum(string $enum): self
    {
        return new self('enum', $enum);
    }

    public static function exists(string $table, string $column = 'id'): self
    {
        return new self('exists', $table, $column);
    }

    public static function unique(string $table, ?string $column = null): self
    {
        return new self('unique', $table, $column);
    }

    public static function requiredIf(bool|callable $condition): string
    {
        return (is_callable($condition) ? $condition() : $condition) ? 'required' : 'nullable';
    }

    public static function when(bool $condition, mixed $rule): mixed
    {
        return $condition ? $rule : 'nullable';
    }

    public function ignore(mixed $model): self
    {
        $this->ignored = is_object($model) ? $model->getKey() : $model;

        return $this;
    }

    public function where(mixed ...$arguments): self
    {
        $this->constraints[] = $arguments;

        return $this;
    }
}
