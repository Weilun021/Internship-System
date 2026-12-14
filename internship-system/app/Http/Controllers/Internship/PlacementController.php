<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\PlacementActionRequest;
use App\Http\Requests\Internship\StoreRequirementRequest;
use App\Models\AssessmentResult;
use App\Models\InternshipPlacement;
use App\Models\InternshipApplication;
use App\Services\Internship\PlacementWorkflow;
use App\Services\Internship\RecordAccess;
use App\Services\Internship\PlacementSubmissionService;

class PlacementController extends Controller
{
    public function index(Request $request, RecordAccess $access)
    {
        $requests = $request->user()->role === UserRole::Student
            ? $access->placementRequests($request->user())
                ->latest('request_submitted_at')->paginate(10, ['*'], 'requests_page') : null;

        return view('internship.placements.index', ['placements' => $access->placements($request->user())->latest()->paginate(20),
            'placementRequests' => $requests,
            'requestPeriods' => $requests?->getCollection()->mapWithKeys(fn ($application) => [$application->id => PlacementSubmissionService::requestedPeriod($application)])->all() ?? []]);
    }

    public function requestDetails(Request $request, InternshipApplication $application)
    {
        abort_if($request->user()->role === UserRole::Company, 403);
        Gate::authorize('view', $application);
        abort_unless($application->request_submitted_at, 404);
        $application->load(['student', 'opportunity.company', 'session', 'supervisor', 'placement']);
        if ($application->placement) {
            return redirect()->route('placements.show', $application->placement);
        }

        return view('internship.placements.request', [
            'application' => $application,
            'fromReviews' => $request->user()->role === UserRole::Supervisor && $request->query('from') === 'reviews',
            'fromConfirmations' => $request->user()->role === UserRole::Admin,
            'requestedPeriod' => PlacementSubmissionService::requestedPeriod($application),
            'canUpdate' => $request->user()->role === UserRole::Student && $application->student_id === $request->user()->id
                && $application->student_decision === 'accepted'
                && in_array($application->academic_decision, ['pending', 'changes_requested'], true)
                && ! in_array($application->session?->status, ['archived', 'deleted'], true),
        ]);
    }

    public function show(Request $request, InternshipPlacement $placement)
    {
        Gate::authorize('view', $placement);
        if ($request->user()->role === UserRole::Company) {
            $placement->load(['student:id,name', 'supervisor:id,name', 'company:id,name,user_id']);

            return view('internship.placements.company', ['placement' => $placement]);
        }
        $placement->load(['student', 'supervisor', 'company', 'application.opportunity.company', 'application.session']);

        return view('internship.placements.show', [
            'placement' => $placement,
            'releasedResult' => AssessmentResult::where('internship_placement_id', $placement->id)->whereNotNull('released_at')->exists(),
            'application' => $placement->application,
            'requestedPeriod' => $placement->application ? PlacementSubmissionService::requestedPeriod($placement->application) : null,
        ]);
    }

    public function startAll(Request $request, PlacementWorkflow $workflow)
    {
        $started = $workflow->startAllEligible($request->user());

        return redirect()->route('placements.index')->with('status', $started > 0
            ? trans_choice(':count placement started.|:count placements started.', $started)
            : 'No eligible confirmed placements to start.');
    }

    public function transition(PlacementActionRequest $request, InternshipPlacement $placement, PlacementWorkflow $workflow)
    {
        $workflow->transition($request->user(), $placement, $request->validated());

        return back()->with('status', 'Placement updated.');
    }

    public function requirement(StoreRequirementRequest $request, InternshipPlacement $placement, PlacementWorkflow $workflow)
    {
        $workflow->requirement($request->user(), $placement, $request->validated());

        return redirect()->route('schedules.show', $placement)->with('status', 'Submission deadline set.');
    }
}
