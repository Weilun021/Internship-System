<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Http\FormRequest;
use App\Http\Middleware\AuthenticateModuleService;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureVerifiedEmail;
use App\Http\Request;
use App\Http\Response;
use App\View\View;
use Illuminate\Database\Eloquent\Model;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class Router
{
    private static array $routes = [];

    private static array $groups = [];

    public static function push(RouteGroup $group): void
    {
        self::$groups[] = $group;
    }

    public static function pop(): void
    {
        array_pop(self::$groups);
    }

    public static function middleware(string|array $middleware): RouteGroup
    {
        return (new RouteGroup)->middleware($middleware);
    }

    public static function prefix(string $prefix): RouteGroup
    {
        return (new RouteGroup)->prefix($prefix);
    }

    public static function name(string $name): RouteGroup
    {
        return (new RouteGroup)->name($name);
    }

    public static function get(string $path, mixed $handler): RouteDefinition
    {
        return self::add(['GET', 'HEAD'], $path, $handler);
    }

    public static function post(string $path, mixed $handler): RouteDefinition
    {
        return self::add(['POST'], $path, $handler);
    }

    public static function patch(string $path, mixed $handler): RouteDefinition
    {
        return self::add(['PATCH'], $path, $handler);
    }

    public static function put(string $path, mixed $handler): RouteDefinition
    {
        return self::add(['PUT'], $path, $handler);
    }

    public static function delete(string $path, mixed $handler): RouteDefinition
    {
        return self::add(['DELETE'], $path, $handler);
    }

    public static function redirect(string $path, string $target): RouteDefinition
    {
        return self::get($path, fn () => redirect($target));
    }

    public static function all(): array
    {
        return self::$routes;
    }

    private static function add(array $methods, string $path, mixed $handler): RouteDefinition
    {
        $prefix = implode('', array_map(fn ($g) => $g->path, self::$groups));
        $names = implode('', array_map(fn ($g) => $g->namePrefix, self::$groups));
        $middleware = array_merge([], ...array_map(fn ($g) => $g->middlewares, self::$groups));
        $route = new RouteDefinition($methods, '/'.trim(trim($prefix, '/').'/'.ltrim($path, '/'), '/'), $handler, $middleware, $names);
        self::$routes[] = $route;

        return $route;
    }

    public static function url(string $name, mixed $parameters, bool $absolute = true): string
    {
        $route = collect(self::$routes)->first(fn ($route) => $route->getName() === $name);
        if (! $route) {
            throw new \LogicException('Unknown route '.$name);
        }
        $parameters = is_array($parameters) ? $parameters : [$parameters];
        $path = preg_replace_callback('/{([a-zA-Z_]+)}/', function ($match) use (&$parameters) {
            $key = array_key_exists($match[1], $parameters) ? $match[1] : array_key_first($parameters);
            if ($key === null) {
                throw new \LogicException('Missing route parameter '.$match[1]);
            }
            $value = $parameters[$key];
            unset($parameters[$key]);

            return rawurlencode((string) ($value instanceof Model ? $value->getKey() : $value));
        }, $route->path);
        $query = $parameters ? '?'.http_build_query($parameters) : '';

        return ($absolute ? request()->getSchemeAndHttpHost() : '').$path.$query;
    }

    public function dispatch(Request $request): HttpResponse
    {
        $path = rawurldecode($request->getPathInfo());
        foreach (self::$routes as $route) {
            $pattern = preg_replace('/\\{([a-zA-Z_]+)\\}/', '(?P<$1>[^/]+)', $route->path);
            if (! preg_match('#^'.$pattern.'/?$#D', $path, $matches)) {
                continue;
            }
            if (! in_array($request->getMethod(), $route->methods, true)) {
                continue;
            }
            $route->parameters = array_filter($matches, fn ($key) => is_string($key), ARRAY_FILTER_USE_KEY);
            foreach ($route->constraints as $key => $allowed) {
                abort_unless(in_array($route->parameters[$key] ?? '', $allowed, true), 404);
            }
            $request->setRoute($route);
            if (! $request->is('api/*') && ! $request->isMethodSafe()) {
                $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
                abort_unless(is_string($token) && hash_equals(csrf_token(), $token), 419, 'Your form expired. Refresh the page and try again.');
            }
            foreach ($route->middleware as $middleware) {
                if ($response = $this->runMiddleware($middleware, $request)) {
                    return $response;
                }
            }
            $handler = $route->handler;
            if (is_array($handler)) {
                $controller = app($handler[0]);
                $reflection = new ReflectionMethod($controller, $handler[1]);
                $call = [$controller, $handler[1]];
            } elseif (is_string($handler) && class_exists($handler)) {
                $controller = app($handler);
                $reflection = new ReflectionMethod($controller, '__invoke');
                $call = [$controller, '__invoke'];
            } else {
                $reflection = new ReflectionFunction($handler);
                $call = $handler;
            }
            $arguments = [];
            foreach ($reflection->getParameters() as $parameter) {
                $type = $parameter->getType();
                $class = $type instanceof ReflectionNamedType && ! $type->isBuiltin() ? $type->getName() : null;
                if ($class && is_a($class, Request::class, true)) {
                    $argument = $class === Request::class ? $request : $class::fromRequest($request);
                } elseif ($class && is_subclass_of($class, Model::class)) {
                    $value = $route->parameters[$parameter->getName()] ?? null;
                    if ($value === null && $parameter->isDefaultValueAvailable()) {
                        $arguments[] = $parameter->getDefaultValue();

                        continue;
                    }
                    abort_unless(is_string($value) && ctype_digit($value), 404);
                    $query = $class::query();
                    if ($route->includeTrashed && method_exists($class, 'bootSoftDeletes')) {
                        $query->withTrashed();
                    }
                    $argument = $query->findOrFail($value);
                    $route->parameters[$parameter->getName()] = $argument;
                } elseif ($class) {
                    $argument = app($class);
                } else {
                    $argument = $route->parameters[$parameter->getName()] ?? ($parameter->isDefaultValueAvailable() ? $parameter->getDefaultValue() : null);
                    if ($type?->getName() === 'int') {
                        abort_unless(is_scalar($argument) && ctype_digit((string) $argument), 404);
                        $argument = (int) $argument;
                    }
                }
                $arguments[] = $argument;
            }
            // Bind records before checking permissions and validation rules.
            foreach ($arguments as $argument) {
                if ($argument instanceof FormRequest) {
                    $argument->setRoute($route);
                    $argument->resolve();
                }
            }
            $result = $call(...$arguments);
            if ($result instanceof View) {
                return new Response($result->render());
            }
            if ($result instanceof HttpResponse) {
                return $result;
            }

            return new Response((string) $result);
        }
        abort(404);
    }

    private function runMiddleware(string $middleware, Request $request): ?HttpResponse
    {
        [$name, $options] = array_pad(explode(':', $middleware, 2), 2, '');
        if ($name === 'guest') {
            return auth()->check() ? redirect()->route('dashboard') : null;
        }
        if ($name === 'auth') {
            if (! $request->user()) {
                if ($request->isMethod('GET')) {
                    session()->put('intended', $request->getRequestUri());
                }

                return redirect()->route('login');
            }

            return null;
        }
        if ($name === 'auth.session') {
            return null;
        }
        if ($name === 'role') {
            abort_unless(in_array($request->user()?->role->value, explode(',', $options), true), 403);

            return null;
        }
        if ($name === 'throttle') {
            $limits = ['login' => 30, 'registration' => 6, 'supervisor-creation' => 10, 'workflow-write' => 30,
                'verification-code-send' => 5, 'verification-code-check' => 20, 'reset-code-send' => 5, 'reset-code-check' => 20,
                'password-reset' => 10, 'password-change' => 6, 'profile-photo-upload' => 10];
            if ($request->isMethodSafe() && ! $request->is('api/*')) {
                return null;
            }
            $parts = explode(',', $options);
            $limit = $limits[$options] ?? (ctype_digit($parts[0]) ? (int) $parts[0] : 30);
            $key = 'route:'.$options.':'.($request->user()?->id ?? $request->ip());
            abort_unless(RateLimiter::consume($key, $limit, ((int) ($parts[1] ?? 1)) * 60), 429, 'Too many requests. Try again shortly.');

            return null;
        }
        $class = match ($name) {
            'active' => EnsureActiveAccount::class,
            'email.verified' => EnsureVerifiedEmail::class,
            'module.service' => AuthenticateModuleService::class,
            default => $name,
        };
        if (! class_exists($class)) {
            throw new \LogicException('Unknown middleware '.$name);
        }
        $response = app($class)->handle($request, fn () => new Response('', 299), ...($options !== '' ? [$options] : []));

        return $response->getStatusCode() === 299 ? null : $response;
    }
}
