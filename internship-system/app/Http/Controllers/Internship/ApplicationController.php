<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\ApplicationActionRequest;
use App\Http\Requests\Internship\PlacementSubmissionRequest;
use App\Http\Requests\Internship\RecruitmentActionRequest;
use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;
use App\Models\InterviewSlot;
use App\Models\SupervisionMeeting;
use App\Models\User;
use App\Services\Internship\ApplicationTracker;
use App\Services\Internship\ApplicationWorkflow;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Internship\RecordAccess;
use App\Services\Internship\RecruitmentService;
use App\Validation\Rule;
use Illuminate\Database\Capsule\Manager as DB;

class ApplicationController extends Controller
{
    public function index(Request $request, RecordAccess $access)
    {
        if ($request->user()->role === UserRole::Admin) {
            $filters = $request->validate(['q' => ['nullable', 'string', 'max:120']]);

            return view('internship.placements.confirmations', [
                'placementRequests' => $access->placementConfirmations($request->user(), $filters)
                    ->oldest('request_submitted_at')->oldest('id')->paginate(20)->appends($filters),
                'filters' => $filters,
            ]);
        }

        if ($request->user()->role === UserRole::Supervisor) {
            $reviewStatuses = ['pending' => 'Awaiting review', 'changes_requested' => 'Corrections requested',
                'approved' => 'Awaiting Admin confirmation', 'rejected' => 'Rejected'];
            $filters = $request->validate([
                'q' => ['nullable', 'string', 'max:120'],
                'approval' => ['nullable', Rule::in(array_keys($reviewStatuses))],
            ]);

            return view('internship.placements.reviews', [
                'placementRequests' => $access->placementRequests($request->user(), $filters)
                    ->latest('request_submitted_at')->latest('id')->paginate(20)->appends($filters),
                'reviewStatuses' => $reviewStatuses, 'filters' => $filters,
            ]);
        }

        $options = [
            'response' => ['pending' => 'Pending', 'shortlisted' => 'Shortlisted', 'accepted' => 'Accepted',
                'rejected' => 'Rejected', 'external_offer' => 'External offer'],
            'offer' => ['pending' => 'Pending', 'accepted' => 'Accepted', 'declined' => 'Declined'],
            'approval' => ['pending' => 'Pending', 'approved' => 'Approved', 'changes_requested' => 'Changes requested', 'rejected' => 'Rejected'],
            'placement' => ['confirmed' => 'Confirmed', 'unconfirmed' => 'Not confirmed'],
        ];
        $filterRules = [
            'q' => ['nullable', 'string', 'max:120'],
            'response' => ['nullable', Rule::in(array_keys($options['response']))],
            'offer' => ['nullable', Rule::in(array_keys($options['offer']))],
            'approval' => $request->user()->role === UserRole::Company ? ['prohibited'] : ['nullable', Rule::in(array_keys($options['approval']))],
            'placement' => ['nullable', Rule::in(array_keys($options['placement']))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ];
        if ($request->user()->role === UserRole::Student) {
            unset($filterRules['from'], $filterRules['to']);
            $filterRules['tab'] = ['nullable', Rule::in(['active', 'rejected'])];
        }
        if ($request->user()->role === UserRole::Company) {
            unset($filterRules['response'], $filterRules['offer'], $filterRules['placement'], $filterRules['from'], $filterRules['to']);
            $filterRules += array_intersect_key(\App\Services\Internship\ApplicantMatchingService::rules($request->user()),
                array_flip(['vacancy', 'stage', 'sort', 'page']));
        }
        $filters = $request->validate($filterRules);

        $notices = DB::table('internship_notices')->where('user_id', $request->user()->id)->latest()->limit(10)->get();
        if ($request->user()->role === UserRole::Student) {
            if (($filters['response'] ?? null) === 'rejected') {
                unset($filters['response']);
            }
            $tab = $filters['tab'] ?? 'active';
            if ($tab === 'rejected') {
                $filters = array_intersect_key($filters, ['q' => true, 'tab' => true]);
            }
            $tracker = app(ApplicationTracker::class);

            return view('internship.applications.tracker', [
                'lanes' => $tab === 'active' ? $tracker->lanes($request->user(), $filters) : [],
                'rejectedApplications' => $tab === 'rejected' ? $tracker->rejected($request->user(), $filters) : null,
                'tab' => $tab, 'notices' => $notices, 'filters' => $filters]);
        }
        if ($request->user()->role === UserRole::Company) {
            $data = app(\App\Services\Internship\ApplicantMatchingService::class)->page($request->user(), $filters);

            return view('internship.applications.index', $data + compact('options', 'filters', 'notices'));
        }

        return view('internship.applications.index', [
            'applications' => $access->filteredApplications($request->user(), $filters)->latest('id')->paginate(20)->appends($filters),
            'options' => $options,
            'filters' => $filters,
            'notices' => $notices,
        ]);
    }

    public function store(ApplicationActionRequest $request, InternshipOpportunity $opportunity, ApplicationWorkflow $workflow)
    {
        $application = $workflow->apply($request->user(), $opportunity, $request->validated());

        return redirect()->route('applications.show', $application)->with('status', 'Application submitted successfully. You can follow its progress here.');
    }

    public function show(InternshipApplication $application)
    {
        Gate::authorize('view', $application);
        if (auth()->user()->role === UserRole::Supervisor) {
            abort_unless($application->request_submitted_at, 404);

            return redirect()->route('placements.request', $application);
        }
        $application->load(['student', 'opportunity.company', 'placement', 'resume']);
        $interviews = SupervisionMeeting::where('internship_application_id', $application->id)
            ->orderByRaw("CASE WHEN status = 'scheduled' THEN 0 ELSE 1 END")->orderByDesc('scheduled_at')->get();
        $canShortlist = ApplicationWorkflow::canShortlist($application);
        return view('internship.applications.show', [
            'application' => $application,
            'canMessage' => $application->offer_source !== 'external'
                && (auth()->user()->can('studentDecision', $application) || auth()->user()->can('companyResponse', $application)),
            'slots' => auth()->user()->can('studentDecision', $application) || auth()->user()->can('companyResponse', $application)
                ? InterviewSlot::where('internship_application_id', $application->id)->where('status', 'offered')->where('starts_at', '>', now())->orderBy('starts_at')->get() : collect(),
            'canShortlist' => $canShortlist,
            'canOffer' => ApplicationWorkflow::canOffer($application),
            'requiredOfferPeriod' => \App\Support\StudentInternshipPeriod::forApplication($application),
            'deadlineHistory' => $application->offer_source === 'external' ? collect()
                : DB::table('offer_deadline_events')->where('internship_application_id', $application->id)->latest('id')->get(),
            'currentOfferVersionId' => $application->documents()->where('kind', 'company_offer')->max('id') ?? 0,
            'interviews' => $interviews,
            'supervisors' => auth()->user()->role === UserRole::Admin
                ? User::where('role', UserRole::Supervisor)->where('status', AccountStatus::Active)->get(['id', 'name']) : collect(),
        ]);
    }

    public function recruitment(RecruitmentActionRequest $request, InternshipApplication $application, string $action, RecruitmentService $service)
    {
        $service->act($request->user(), $application, $action, $request->validated());

        return redirect()->route('applications.show', $application)->with('status', match ($action) {
            'message' => 'Your application message has been sent.',
            'review' => 'Application marked as under review.',
            'complete' => 'Interview marked as completed.',
            default => 'The application has been updated.',
        });
    }

    public function offerVersion(Request $request, InternshipApplication $application, int $version, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);
        $record = $application->documents()->whereIn('kind', ['company_offer', 'signed_acceptance'])->findOrFail($version);

        return $documents->respond($request, $record->document_path, $application->student_id,
            $record->original_name ?: ($record->kind === 'signed_acceptance' ? 'signed-acceptance.pdf' : 'offer-letter.pdf'), route('applications.show', $application));
    }

    public function response(ApplicationActionRequest $request, InternshipApplication $application, ApplicationWorkflow $workflow)
    {
        $workflow->respond($request->user(), $application, $request->validated());

        return back()->with('status', match ($request->validated('company_response')) {
            'shortlisted' => 'The candidate has been shortlisted.',
            'rejected' => 'The application has been rejected.',
            default => 'The offer letter has been sent to the student.',
        });
    }

    public function offer(ApplicationActionRequest $request, InternshipApplication $application, ApplicationWorkflow $workflow)
    {
        $workflow->decideOffer($request->user(), $application, $request->validated());

        return back()->with('status', 'Offer decision recorded.');
    }

    public function review(ApplicationActionRequest $request, InternshipApplication $application, ApplicationWorkflow $workflow)
    {
        $workflow->review($request->user(), $application, $request->validated());

        return back()->with('status', 'Placement review recorded.');
    }

    public function requestPlacement(PlacementSubmissionRequest $request, InternshipApplication $application, ApplicationWorkflow $workflow)
    {
        $workflow->requestPlacement($request->user(), $application, $request->validated());

        return back()->with('status', 'Placement request submitted.');
    }

    public function agreement(Request $request, InternshipApplication $application, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);

        return $documents->respond($request, $application->agreement_path, $application->student_id,
            $application->documentName('signed_acceptance', $application->agreement_path, 'internship-agreement.pdf'), route('applications.show', $application));
    }

    public function resume(Request $request, InternshipApplication $application, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);

        $resume = $application->resume;
        abort_unless($resume, 404);

        return $documents->respond($request, $resume->document_path, $application->student_id,
            $resume->displayName(), route('applications.show', $application));
    }

    public function confirm(ApplicationActionRequest $request, InternshipApplication $application, ApplicationWorkflow $workflow)
    {
        $placement = $workflow->confirm($request->user(), $application, $request->validated());

        return redirect()->route('placements.show', $placement)->with('status', 'Placement confirmed.');
    }

    public function letter(Request $request, InternshipApplication $application, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $application);

        return $documents->respond($request, $application->offer_letter_path, $application->student_id,
            $application->documentName('company_offer', $application->offer_letter_path, 'offer-letter.pdf'), route('applications.show', $application));
    }
}
