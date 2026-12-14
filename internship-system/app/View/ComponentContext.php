<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class ComponentContext
{
    public function __construct(private array $attributes) {}

    public function defaults(array $defaults, array $scope): array
    {
        $properties = [];
        $remaining = $this->attributes;
        foreach ($defaults as $name => $value) {
            if (is_int($name)) {
                $name = $value;
                $value = null;
            }
            $properties[$name] = $this->attributes[$name] ?? $value;
            unset($remaining[$name]);
        }
        $properties['attributes'] = new Attributes($remaining);

        return $properties;
    }
}
