<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

use Illuminate\Contracts\Support\Htmlable;

class Html implements \Stringable, Htmlable
{
    public function __construct(protected string $value) {}

    public function toHtml(): string
    {
        return (string) $this;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
