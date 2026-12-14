<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

final class RouteGroup
{
    public function __construct(public string $path = '', public string $namePrefix = '', public array $middlewares = []) {}

    public function prefix(string $prefix): self
    {
        $this->path .= '/'.trim($prefix, '/');

        return $this;
    }

    public function name(string $name): self
    {
        $this->namePrefix .= $name;

        return $this;
    }

    public function middleware(string|array $middleware): self
    {
        $this->middlewares = array_merge($this->middlewares, (array) $middleware);

        return $this;
    }

    public function group(callable $callback): void
    {
        Router::push($this);
        try {
            $callback();
        } finally {
            Router::pop();
        }
    }
}
