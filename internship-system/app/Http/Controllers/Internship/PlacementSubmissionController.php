<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\PlacementSubmissionRequest;
use App\Models\ApplicationDocument;
use App\Models\InternshipApplication;
use App\Services\Internship\PlacementSubmissionService;
use App\Services\Internship\PrivateDocumentService;

class PlacementSubmissionController extends Controller
{
    public function create(Request $request, ?InternshipApplication $application = null)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);
        if ($application) {
            Gate::authorize('studentDecision', $application);
            abort_if($application->hasMissedCohort(), 403);
            abort_if($application->placement()->exists(), 403);
            abort_unless(in_array($application->academic_decision, ['pending', 'changes_requested'], true), 403);
            abort_if(in_array($application->session?->status, ['archived', 'deleted'], true), 403);
        }
        $cohort = $application ? $application->session : $request->user()->cohort;

        return view('internship.placement-submission.edit', [
            'application' => $application,
            'cohort' => $cohort,
            'activePlacement' => PlacementSubmissionService::activePlacement($request->user()),
            'placementPeriod' => $application && $application->placement_details
                ? PlacementSubmissionService::requestedPeriod($application) : PlacementSubmissionService::period($request->user(), $application),
            'requiredPeriod' => \App\Support\StudentInternshipPeriod::forCohort($cohort),
            'currentOfferVersion' => $application && $application->offer_source !== 'external'
                ? $application->documents()->where('kind', 'company_offer')->max('id') ?? 0 : 0,
        ]);
    }

    public function store(PlacementSubmissionRequest $request, PlacementSubmissionService $service, ?InternshipApplication $application = null)
    {
        $application = $service->submit($request->user(), $request->validated(), $application);

        return redirect()->route('placements.request', $application)->with('status', 'Placement sent for Supervisor review.');
    }

    public function versionDocument(Request $request, InternshipApplication $application, ApplicationDocument $document, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);
        abort_if($request->user()->role === UserRole::Company, 403);
        abort_unless($document->internship_application_id === $application->id
            && array_key_exists($document->kind, PlacementSubmissionService::DOCUMENTS), 404);

        return $documents->respond($request, $document->document_path, $application->student_id,
            $document->original_name ?: $document->kind.'-version-'.$document->id.'.pdf', route('applications.show', $application));
    }

    public function document(Request $request, InternshipApplication $application, string $kind, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);
        abort_if($request->user()->role === UserRole::Company, 403);
        abort_unless(array_key_exists($kind, PlacementSubmissionService::DOCUMENTS), 404);

        $backRoute = route($application->request_submitted_at ? 'placements.request' : 'applications.show', $application);
        if ($request->query('from') === 'edit' && $request->user()->role === UserRole::Student
            && $application->student_id === $request->user()->id && ! $application->placement()->exists()
            && in_array($application->academic_decision, ['pending', 'changes_requested'], true)
            && ! in_array($application->session?->status, ['archived', 'deleted'], true)) {
            $backRoute = route('placement-submissions.edit', $application);
        }

        return $documents->respond($request, $application->{$kind.'_path'}, $application->student_id,
            $application->documentName($kind, $application->{$kind.'_path'}, $kind.'.pdf'), $backRoute);
    }
}
