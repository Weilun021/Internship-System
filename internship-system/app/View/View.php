<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class View implements \Stringable
{
    public function __construct(private string $name, private array $data = []) {}

    public function render(): string
    {
        return (new Renderer)->render($this->name, $this->data);
    }

    public function __toString(): string
    {
        return $this->render();
    }
}
