<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Middleware;

use App\Http\Request;
use Closure;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupervisorProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->needsSupervisorProfile()
            && ! $request->routeIs('profile.form', 'profile.update', 'profile.photo.*', 'profile.support', 'support.*', 'password.edit', 'password.update', 'password.change.*', 'logout')) {
            return redirect()->route('profile.form');
        }

        return $next($request);
    }
}
