<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

use App\Core\RouteDefinition;
use App\Core\Session;
use App\Models\User;
use App\Validation\Validator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

class Request extends \Symfony\Component\HttpFoundation\Request
{
    private mixed $userResolver = null;

    private ?RouteDefinition $matchedRoute = null;

    public function input(?string $key = null, mixed $default = null): mixed
    {
        $normalize = function ($value, $name = '') use (&$normalize) {
            if (is_array($value)) {
                foreach ($value as $child => $item) {
                    $value[$child] = $normalize($item, (string) $child);
                }
            } elseif (is_string($value) && ! in_array($name, ['password', 'password_confirmation', 'current_password'], true)) {
                $value = trim($value);
                $value = $value === '' ? null : $value;
            }

            return $value;
        };
        $data = $normalize(array_replace_recursive($this->query->all(), $this->request->all(), $this->uploadedFiles()));
        if ($key === null) {
            return $data;
        }

        return Arr::get($data, $key, $default);
    }

    private function uploadedFiles(): array
    {
        $convert = function ($file) use (&$convert) {
            if (is_array($file)) {
                return array_map($convert, $file);
            }

            return $file instanceof \Symfony\Component\HttpFoundation\File\UploadedFile ? UploadedFile::fromSymfony($file) : $file;
        };

        return array_map($convert, $this->files->all());
    }

    public function all(): array
    {
        return $this->input();
    }

    public function except(array|string ...$keys): array
    {
        $keys = array_merge([], ...array_map(fn ($key) => (array) $key, $keys));

        return array_diff_key($this->all(), array_flip($keys));
    }

    public function only(array|string ...$keys): array
    {
        $keys = array_merge([], ...array_map(fn ($key) => (array) $key, $keys));

        return array_intersect_key($this->all(), array_flip($keys));
    }

    public function filled(string $key): bool
    {
        return filled($this->input($key));
    }

    public function has(string $key): bool
    {
        return Arr::has($this->all(), $key);
    }

    public function boolean(string $key, bool $default = false): bool
    {
        return filter_var($this->input($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public function integer(string $key, int $default = 0): int
    {
        return (int) $this->input($key, $default);
    }

    public function string(string $key, string $default = ''): Stringable
    {
        return Str::of((string) $this->input($key, $default));
    }

    public function file(string $key): mixed
    {
        return Arr::get($this->uploadedFiles(), $key);
    }

    public function hasFile(string $key): bool
    {
        return $this->file($key) !== null;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->query->all() : $this->query->get($key, $default);
    }

    public function header(string $key, mixed $default = null): mixed
    {
        return $this->headers->get($key, $default);
    }

    public function ip(): string
    {
        return $this->getClientIp() ?? '127.0.0.1';
    }

    public function bearerToken(): ?string
    {
        return preg_match('/^Bearer (.+)$/i', $this->header('Authorization', ''), $m) ? $m[1] : null;
    }

    public function session(): Session
    {
        return app(Session::class);
    }

    public function old(string $key, mixed $default = null): mixed
    {
        return old($key, $default);
    }

    public function user(): ?User
    {
        return $this->userResolver ? ($this->userResolver)() : auth()->user();
    }

    public function setUserResolver(callable $resolver): void
    {
        $this->userResolver = $resolver;
    }

    public function merge(array $data): void
    {
        $this->request->add($data);
    }

    public function mergeIfMissing(array $data): void
    {
        $this->merge(array_diff_key($data, $this->all()));
    }

    public function replace(array $data): void
    {
        $this->request->replace($data);
    }

    public function is(string $pattern): bool
    {
        return Str::is($pattern, ltrim($this->getPathInfo(), '/'));
    }

    public function url(): string
    {
        return $this->getSchemeAndHttpHost().$this->getPathInfo();
    }

    public function fullUrl(): string
    {
        return $this->getUri();
    }

    public function wantsJson(): bool
    {
        return str_contains((string) $this->header('Accept'), 'application/json');
    }

    public function expectsJson(): bool
    {
        return $this->wantsJson() || $this->isXmlHttpRequest();
    }

    public function validate(array $rules, array $messages = []): array
    {
        return Validator::make($this->all(), $rules, $messages)->validate();
    }

    public function setRoute(RouteDefinition $route): void
    {
        $this->matchedRoute = $route;
    }

    public function route(?string $key = null): mixed
    {
        return $key === null ? $this->matchedRoute : ($this->matchedRoute?->parameters[$key] ?? null);
    }

    public function routeIs(string ...$patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $this->matchedRoute?->getName() ?? '')) {
                return true;
            }
        }

        return false;
    }

    public static function fromRequest(Request $request): static
    {
        // Symfony represents an empty file picker as null.
        $files = array_filter($request->files->all(), fn ($file) => $file !== null);
        $copy = new static($request->query->all(), $request->request->all(), $request->attributes->all(), $request->cookies->all(), $files, $request->server->all(), $request->getContent());
        $copy->matchedRoute = $request->matchedRoute;
        $copy->userResolver = $request->userResolver;

        return $copy;
    }
}
