<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Auth;
use App\Core\Router;
use App\Core\Session;
use App\Http\HttpException;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Response;
use App\Http\ResponseFactory;
use App\Validation\Validator;
use App\View\View;
use Carbon\Carbon;

function app(?string $class = null): mixed
{
    $application = $GLOBALS['internshipNativeApplication'];

    return $class === null ? $application : $application->make($class);
}

function config(string|array|null $key = null, mixed $default = null): mixed
{
    if (is_array($key)) {
        foreach ($key as $name => $value) {
            app()->configure($name, $value);
        }

        return null;
    }

    return app()->config($key, $default);
}

function base_path(string $path = ''): string
{
    return app()->root.($path === '' ? '' : '/'.$path);
}

function storage_path(string $path = ''): string
{
    return base_path('storage'.($path === '' ? '' : '/'.$path));
}

function public_path(string $path = ''): string
{
    return base_path('public'.($path === '' ? '' : '/'.$path));
}

function request(?string $key = null, mixed $default = null): mixed
{
    $request = app(Request::class);

    return $key === null ? $request : $request->input($key, $default);
}

function session(string|array|null $key = null, mixed $default = null): mixed
{
    $session = app(Session::class);
    if (is_array($key)) {
        foreach ($key as $name => $value) {
            $session->put($name, $value);
        }

        return null;
    }

    return $key === null ? $session : $session->get($key, $default);
}

function auth(): Auth
{
    return app(Auth::class);
}

function route(string $name, mixed $parameters = [], bool $absolute = true): string
{
    return Router::url($name, $parameters, $absolute);
}

function asset(string $path): string
{
    return request()->getSchemeAndHttpHost().'/'.ltrim($path, '/');
}

function url(string $path = ''): string
{
    return request()->getSchemeAndHttpHost().'/'.ltrim($path, '/');
}

function view(string $name, array $data = []): View
{
    return new View($name, $data);
}

function redirect(?string $target = null): RedirectResponse
{
    return new RedirectResponse($target ?? '/');
}

function back(): RedirectResponse
{
    $previous = session()->get('previous_url', '/');

    return redirect(is_string($previous) && str_starts_with($previous, '/') && ! str_starts_with($previous, '//') ? $previous : '/');
}

function response(?string $content = null, int $status = 200, array $headers = []): mixed
{
    return $content === null ? new ResponseFactory : new Response($content, $status, $headers);
}

function abort(int $status, string $message = ''): never
{
    throw new HttpException($status, $message);
}

function abort_if(mixed $condition, int $status, string $message = ''): void
{
    if ($condition) {
        abort($status, $message);
    }
}

function abort_unless(mixed $condition, int $status, string $message = ''): void
{
    abort_if(! $condition, $status, $message);
}

function now(?string $timezone = null): Carbon
{
    return Carbon::now($timezone ?? 'UTC');
}

function today(?string $timezone = null): Carbon
{
    return now($timezone)->startOfDay();
}

function old(string $key, mixed $default = null): mixed
{
    return session()->get('_old.'.$key, $default);
}

function csrf_token(): string
{
    return session()->token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="'.e(csrf_token()).'">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="'.e($method).'">';
}

function event(object $event): void
{
    // Domain observers are managed explicitly in App\Patterns.
}

function trans_choice(string $text, int $count): string
{
    $forms = explode('|', $text);

    return str_replace(':count', (string) $count, $forms[$count === 1 ? 0 : min(1, count($forms) - 1)]);
}

function validator(array $data, array $rules, array $messages = []): Validator
{
    return Validator::make($data, $rules, $messages);
}
