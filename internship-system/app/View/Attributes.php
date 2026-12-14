<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class Attributes extends Html
{
    public function __construct(private array $attributes = [])
    {
        parent::__construct('');
    }

    public function class(string|array $classes): self
    {
        $copy = clone $this;
        $copy->attributes['class'] = trim(($this->attributes['class'] ?? '').' '.self::classes($classes));

        return $copy;
    }

    public static function classes(string|array $classes): string
    {
        if (is_string($classes)) {
            return $classes;
        }
        $result = [];
        foreach ($classes as $key => $value) {
            if (is_int($key)) {
                $result[] = $value;
            } elseif ($value) {
                $result[] = $key;
            }
        }

        return implode(' ', $result);
    }

    public function __toString(): string
    {
        $html = [];
        foreach ($this->attributes as $key => $value) {
            if ($value === false || $value === null) {
                continue;
            }
            $html[] = e($key).'="'.e($value === true ? $key : $value).'"';
        }

        return implode(' ', $html);
    }
}
