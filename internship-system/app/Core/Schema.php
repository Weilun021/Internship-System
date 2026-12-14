<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use Illuminate\Database\Capsule\Manager;

final class Schema
{
    public static function __callStatic(string $method, array $arguments): mixed
    {
        return Manager::schema()->{$method}(...$arguments);
    }
}
