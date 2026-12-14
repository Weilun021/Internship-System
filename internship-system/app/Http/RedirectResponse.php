<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

class RedirectResponse extends \Symfony\Component\HttpFoundation\RedirectResponse
{
    public function with(string|array $key, mixed $value = null): static
    {
        foreach (is_array($key) ? $key : [$key => $value] as $name => $item) {
            session()->flash($name, $item);
        }

        return $this;
    }

    public function withErrors(array $errors): static
    {
        return $this->with('_errors', $errors);
    }

    public function withInput(?array $input = null): static
    {
        $input ??= request()->except(['password', 'password_confirmation', 'current_password', 'code', 'token', '_token']);

        $safe = function (array $values) use (&$safe): array {
            $result = [];
            foreach ($values as $key => $value) {
                if (is_array($value)) {
                    $result[$key] = $safe($value);
                } elseif (is_scalar($value) || $value === null) {
                    $result[$key] = $value;
                }
            }

            return $result;
        };

        return $this->with('_old', $safe($input));
    }

    public function route(string $name, mixed $parameters = []): static
    {
        $this->setTargetUrl(route($name, $parameters));

        return $this;
    }

    public function intended(string $default): static
    {
        $target = session()->pull('intended', $default);
        $this->setTargetUrl(is_string($target) && str_starts_with($target, '/') && ! str_starts_with($target, '//') ? $target : $default);

        return $this;
    }
}
