<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

use App\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

final class ExceptionResponse
{
    public static function status(\Throwable $error): int
    {
        return match (true) {
            $error instanceof HttpException => $error->status,
            $error instanceof ModelNotFoundException => 404,
            $error instanceof ValidationException => 422,
            default => 500,
        };
    }

    public static function make(\Throwable $error, Request $request)
    {
        $status = self::status($error);
        if (! $request->is('api/*') && $request->expectsJson() && $error instanceof ValidationException) {
            return response()->json(['message' => collect($error->errors())->flatten()->first(),
                'errors' => array_map(fn ($messages) => (array) $messages, $error->errors())], 422);
        }
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['status' => 'F', 'timeStamp' => now()->format('Y-m-d H:i:s'),
                'requestID' => Str::isUuid((string) $request->query('requestID')) ? $request->query('requestID') : null,
                'error' => ['code' => $status, 'message' => Response::$statusTexts[$status] ?? 'Request failed']], $status);
        }
        if ($error instanceof ValidationException) return back()->withErrors($error->errors())->withInput();
        $message = $status >= 500 ? 'The request could not be completed.'
            : ($error->getMessage() ?: (Response::$statusTexts[$status] ?? 'Request failed'));
        return new Response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Request failed</title><link rel="stylesheet" href="/css/app.css"><main class="auth-card"><h1>'.e($status).'</h1><p>'.e($message).'</p><a href="/dashboard">Back</a></main></html>', $status);
    }
}
