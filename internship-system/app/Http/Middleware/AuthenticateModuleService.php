<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Http\Request;
use App\Models\User;
use Closure;
use Illuminate\Support\Str;

class AuthenticateModuleService
{
    public function handle(Request $request, Closure $next, string $scope)
    {
        $token = $request->bearerToken();
        $consumer = collect(config('integration.consumers'))->first(function ($client) use ($token): bool {
            return is_string($token) && is_string($client['token']) && strlen($client['token']) >= 32
                && hash_equals($client['token'], $token);
        });
        abort_unless($consumer, 401);
        abort_unless(in_array($scope, $consumer['scopes'], true), 403);
        $requestId = $request->query('requestID');
        abort_unless(is_string($requestId) && Str::isUuid($requestId), 422);
        $actorId = $request->header('X-Actor-ID');
        abort_unless(is_string($actorId) && ctype_digit($actorId), 403);
        $actor = User::find($actorId);
        abort_unless($actor && $actor->status === AccountStatus::Active, 403);
        $request->setUserResolver(fn () => $actor);

        return $next($request);
    }
}
