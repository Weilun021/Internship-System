<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Middleware;

use App\Core\Auth;
use App\Enums\AccountStatus;
use App\Http\Request;
use Closure;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && $request->user()->status !== AccountStatus::Active) {
            $request->user()->sessions()->delete();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Your account is unavailable. Contact your admin.']);
        }

        return $next($request);
    }
}
