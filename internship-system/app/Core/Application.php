<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use ReflectionClass;
use ReflectionNamedType;

final class Application
{
    private array $instances = [];

    private array $configuration = [];

    public function __construct(public readonly string $root)
    {
        $this->instances[self::class] = $this;
    }

    public function make(string $class): object
    {
        if (isset($this->instances[$class])) {
            return $this->instances[$class];
        }

        $reflection = new ReflectionClass($class);
        $arguments = [];
        foreach ($reflection->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
                $arguments[] = $this->make($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new \LogicException('Cannot resolve '.$class.'::'.$parameter->getName());
            }
        }

        return new $class(...$arguments);
    }

    public function instance(string $key, object $instance): void
    {
        $this->instances[$key] = $instance;
    }

    public function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->configuration;
        }
        $value = $this->configuration;
        foreach (explode('.', $key) as $part) {
            if (! is_array($value) || ! array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    public function configure(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $target = &$this->configuration;
        foreach ($parts as $part) {
            $target = &$target[$part];
        }
        $target = $value;
    }

    public function environment(string|array ...$environments): string|bool
    {
        $environments = array_merge([], ...array_map(fn ($e) => (array) $e, $environments));
        $environment = $this->config('app.env', 'production');

        return $environments ? in_array($environment, $environments, true) : $environment;
    }

    public function runningInConsole(): bool
    {
        return PHP_SAPI === 'cli';
    }
}
