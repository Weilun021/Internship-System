<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Http\Controllers\Controller;
use App\Http\Requests\Internship\RecruitmentToolsRequest;
use App\Models\InternshipApplication;
use App\Services\Internship\RecruitmentToolsService;

class RecruitmentToolsController extends Controller
{
    public function note(RecruitmentToolsRequest $request, InternshipApplication $application, RecruitmentToolsService $service)
    {
        $service->note($request->user(), $application, $request->validated());

        return back()->with('status', 'Private note saved.');
    }

    public function extend(RecruitmentToolsRequest $request, InternshipApplication $application, RecruitmentToolsService $service)
    {
        $service->extend($request->user(), $application, $request->validated());

        return back()->with('status', 'Offer deadline extended.');
    }
}
