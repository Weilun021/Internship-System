<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Http\Request;
use App\Support\CandidateProfile;
use Closure;
use Symfony\Component\HttpFoundation\Response;

final class EnsureStudentProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $canBrowse = $request->attributes->get('missed_cohort') !== null && $request->isMethod('GET')
            && $request->routeIs('opportunities.index', 'opportunities.show', 'opportunities.company-photo');
        if ($request->user()->role === UserRole::Student && ! CandidateProfile::complete($request->user())
            && ! $canBrowse
            && ! $request->routeIs('profile.form', 'profile.edit', 'profile.update', 'profile.photo.*',
                'profile.support', 'support.*', 'password.edit', 'password.update', 'password.change.*', 'logout')) {
            return redirect()->route('profile.form');
        }

        return $next($request);
    }
}
