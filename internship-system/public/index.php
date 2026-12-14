<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\NavigationHistory;
use App\Core\Router;
use App\Core\Session;
use App\Core\SafeErrorLog;
use App\Http\ExceptionResponse;

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
require_once dirname(__DIR__).'/app/Core/SafeErrorLog.php';
$root = dirname(__DIR__);
ini_set('log_errors', '0');
set_error_handler(function (int $severity, string $message, string $file, int $line) use ($root): bool {
    if (error_reporting() & $severity) SafeErrorLog::warning($severity, $file, $line, $root);
    return true;
});
$emergencyMemory = str_repeat(' ', 65536);
register_shutdown_function(function () use ($root, &$emergencyMemory): void {
    $emergencyMemory = null;
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        SafeErrorLog::fatal($error, $root);
        if (! headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store, private');
            header('X-Content-Type-Options: nosniff');
            echo 'The request could not be completed.';
        }
    }
});

try {
    $application = require dirname(__DIR__).'/bootstrap/app.php';
} catch (Throwable $error) {
    SafeErrorLog::record($error, $root, 'bootstrap');
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    echo 'The portal is temporarily unavailable.';
    exit;
}
$request = request();
$api = $request->is('api/*');

try {
    if (! $api) {
        app(Session::class)->start();
    }
    $response = (new Router)->dispatch($request);
} catch (Throwable $error) {
    if (ExceptionResponse::status($error) >= 500) SafeErrorLog::record($error, $root);
    $response = ExceptionResponse::make($error, $request);
}
try {
    $response->headers->set('Cache-Control', 'no-store, private');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Referrer-Policy', 'same-origin');
    $response->prepare($request);
    if (! $api) NavigationHistory::remember($request, $response);
    if (! $api && session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $response->send();
} catch (Throwable $error) {
    SafeErrorLog::record($error, $root, 'response');
    if (! headers_sent()) {
        $fallback = ExceptionResponse::make(new RuntimeException('Response unavailable.'), $request);
        $fallback->headers->set('Cache-Control', 'no-store, private');
        $fallback->headers->set('X-Content-Type-Options', 'nosniff');
        $fallback->send();
    }
}
