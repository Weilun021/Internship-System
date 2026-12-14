<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Http\Request;
use App\Services\Internship\CohortEligibilityService;
use Closure;
use Symfony\Component\HttpFoundation\Response;

final class EnforceCohortCutoff
{
    public function handle(Request $request, Closure $next): Response
    {
        $service = app(CohortEligibilityService::class);
        $service->refreshDueStudents();
        if ($request->user()->role === UserRole::Student) {
            $request->user()->refresh();
            $request->attributes->set('missed_cohort', $service->noticeFor($request->user()));
        }

        return $next($request);
    }
}
