<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\View;

final class TemplateContext
{
    public ?string $parent = null;

    private array $captures = [];

    public function __construct(private Renderer $renderer) {}

    public function extend(string $name): void
    {
        $this->parent = $name;
    }

    public function section(string $name, ?string $value = null): void
    {
        if ($value !== null) {
            $this->renderer->sections[$name] = $value;
        } else {
            $this->captures[] = ['section', $name];
            ob_start();
        }
    }

    public function stop(): void
    {
        [$type, $name] = array_pop($this->captures);
        $content = ob_get_clean();
        if ($type === 'section') {
            $this->renderer->sections[$name] = $content;
        } elseif ($type === 'push') {
            $this->renderer->stacks[$name][] = $content;
        }
    }

    public function yield(string $name, string $default = ''): string
    {
        return $this->renderer->sections[$name] ?? $default;
    }

    public function push(string $name, bool $once = false, ?string $key = null): void
    {
        $identity = $key === null ? $name : $name.':'.$key;
        $discard = $once && isset($this->renderer->pushed[$identity]);
        if ($once) {
            $this->renderer->pushed[$identity] = true;
        }
        $this->captures[] = [$discard ? 'discard' : 'push', $name];
        ob_start();
    }

    public function stack(string $name): string
    {
        return implode("\n", $this->renderer->stacks[$name] ?? []);
    }
}
