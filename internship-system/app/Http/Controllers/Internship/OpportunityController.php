<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\OpportunityFilterRequest;
use App\Http\Requests\Internship\ReviewOpportunityRequest;
use App\Http\Requests\Internship\StoreOpportunityRequest;
use App\Http\Requests\Internship\UpdateOpportunityRequest;
use App\Models\InternshipOpportunity;
use App\Models\StudentResume;
use App\Services\Internship\OpportunitySearch;
use App\Services\Internship\OpportunityService;
use Illuminate\Database\Capsule\Manager;

class OpportunityController extends Controller
{
    public function index(OpportunityFilterRequest $request, OpportunitySearch $search)
    {
        $actor = $request->user();
        $perPage = 15;
        $opportunities = $search->forUser($actor, $request->validated())
            ->latest()->paginate($perPage)->withQueryString();

        return view('internship.opportunities.index', [
            'opportunities' => $opportunities,
            'filters' => $request->validated(),
            'availableIds' => InternshipOpportunity::available()->whereIn('id', $opportunities->modelKeys())->pluck('id')->all(),
            'appliedIds' => $actor->role === UserRole::Student ? $actor->applications()->whereIn('internship_opportunity_id', $opportunities->modelKeys())
                ->pluck('id', 'internship_opportunity_id')->all() : [],
            'savedIds' => $actor->role === UserRole::Student ? $actor->savedOpportunities()
                ->whereIn('internship_opportunity_id', $opportunities->modelKeys())->pluck('id', 'internship_opportunity_id')->all() : [],
        ]);
    }

    public function reviewQueue(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        return redirect()->route('opportunities.index');
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Company, 403);

        return view('internship.opportunities.create', ['companyName' => $request->user()->company?->name]);
    }

    public function store(StoreOpportunityRequest $request, OpportunityService $service)
    {
        $opportunity = $service->create($request->user(), $request->validated());

        return redirect()->route('opportunities.show', $opportunity)->with('status', $opportunity->status === 'needs_review'
            ? 'Opportunity saved. Waiting for Company verification.' : 'Opportunity created.');
    }

    public function edit(Request $request, InternshipOpportunity $opportunity)
    {
        abort_unless($request->user()->role === UserRole::Company && $opportunity->company->user_id === $request->user()->id, 403);

        return view('internship.opportunities.edit', ['opportunity' => $opportunity]);
    }

    public function companyPhoto(Request $request, InternshipOpportunity $opportunity, \App\Services\Auth\ProfilePhotoService $photos)
    {
        $actor = $request->user();
        abort_unless($actor->role === UserRole::Admin
            || ($actor->role === UserRole::Company && $opportunity->company->user_id === $actor->id)
            || ($actor->role === UserRole::Student && (InternshipOpportunity::readable()->whereKey($opportunity->id)->exists()
                || $actor->applications()->where('internship_opportunity_id', $opportunity->id)->exists())), 403);
        $contact = $opportunity->company->contact;
        $path = $contact ? $photos->pathFor($contact) : null;
        abort_unless($path, 404);
        $disk = \App\Core\Storage::disk('local');
        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, null, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function show(Request $request, InternshipOpportunity $opportunity)
    {
        $opportunity->load('company.contact');
        $actor = $request->user();
        $applicationId = $actor->role === UserRole::Student
            ? $actor->applications()->where('internship_opportunity_id', $opportunity->id)->value('id') : null;
        abort_unless($actor->role === UserRole::Admin
            || ($actor->role === UserRole::Company && $opportunity->company->user_id === $actor->id)
            || ($actor->role === UserRole::Student && InternshipOpportunity::readable()->whereKey($opportunity->id)->exists()), 403);

        return view('internship.opportunities.show', [
            'opportunity' => $opportunity,
            'resumes' => StudentResume::where('user_id', $actor->id)->latest()->get(),
            'acceptingApplications' => $opportunity->eligible()
                && ($actor->role !== UserRole::Student || $actor->cohort?->acceptsApplications()),
            'alreadyApplied' => $applicationId !== null,
            'applicationId' => $applicationId,
            'invited' => $actor->role === UserRole::Student && Manager::table('talent_invitations')
                ->where('internship_opportunity_id', $opportunity->id)->where('student_id', $actor->id)->exists(),
            'saved' => $actor->role === UserRole::Student ? $actor->savedOpportunities()->where('internship_opportunity_id', $opportunity->id)->first() : null,

        ]);
    }

    public function review(ReviewOpportunityRequest $request, InternshipOpportunity $opportunity, OpportunityService $service)
    {
        $service->review($request->user(), $opportunity, $request->validated());

        return redirect()->route('opportunities.show', $opportunity)->with('status', 'Opportunity closed.');
    }

    public function update(UpdateOpportunityRequest $request, InternshipOpportunity $opportunity, OpportunityService $service)
    {
        $service->update($request->user(), $opportunity, $request->validated());

        return redirect()->route('opportunities.show', $opportunity)->with('status', $request->validated('action') === 'close'
            ? 'Opportunity closed. New applications are stopped; existing applications, interviews and offers remain available.'
            : 'Opportunity updated.');
    }
}
