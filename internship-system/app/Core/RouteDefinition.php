<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

final class RouteDefinition
{
    public array $parameters = [];

    public array $constraints = [];

    public bool $includeTrashed = false;

    private ?string $name = null;

    public function __construct(public array $methods, public string $path, public mixed $handler,
        public array $middleware = [], private string $namePrefix = '') {}

    public function name(string $name): self
    {
        $this->name = $this->namePrefix.$name;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function middleware(string|array $middleware): self
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);

        return $this;
    }

    public function whereIn(string $parameter, array $values): self
    {
        $this->constraints[$parameter] = $values;

        return $this;
    }

    public function withTrashed(): self
    {
        $this->includeTrashed = true;

        return $this;
    }

    public function block(int $lock = 10, int $wait = 10): self
    {
        return $this;
    }
}
