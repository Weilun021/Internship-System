<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\SaveSearchRequest;
use App\Models\InternshipOpportunity;
use App\Models\SavedOpportunity;
use App\Models\SavedSearch;
use App\Services\Internship\SavedItemsService;

class SavedItemsController extends Controller
{
    public function jobs(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);
        $saved = $request->user()->savedOpportunities()->with('opportunity.company.contact')
            ->whereHas('opportunity', fn ($opportunity) => $opportunity->readable()
                ->whereDoesntHave('applications', fn ($applications) => $applications->where('student_id', $request->user()->id)))->latest()->paginate(15);

        return view('internship.saved.jobs', ['savedJobs' => $saved,
            'availableIds' => InternshipOpportunity::available()->whereIn('id', $saved->getCollection()->pluck('internship_opportunity_id'))->pluck('id')->all()]);
    }

    public function storeJob(Request $request, InternshipOpportunity $opportunity, SavedItemsService $service)
    {
        $service->saveOpportunity($request->user(), $opportunity);

        return back()->with('status', 'Internship saved.');
    }

    public function destroyJob(Request $request, SavedOpportunity $savedOpportunity)
    {
        abort_unless($request->user()->role === UserRole::Student && $savedOpportunity->user_id === $request->user()->id, 403);
        $savedOpportunity->delete();

        return back()->with('status', 'Saved internship removed.');
    }

    public function searches(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Student, 403);

        return view('internship.saved.searches', ['savedSearches' => $request->user()->savedSearches()->latest()->paginate(15)]);
    }

    public function storeSearch(SaveSearchRequest $request, SavedItemsService $service)
    {
        $service->saveSearch($request->user(), $request->validated());

        return redirect()->route('saved-searches.index')->with('status', 'Search saved.');
    }

    public function destroySearch(Request $request, SavedSearch $savedSearch)
    {
        abort_unless($request->user()->role === UserRole::Student && $savedSearch->user_id === $request->user()->id, 403);
        $savedSearch->delete();

        return back()->with('status', 'Saved search removed.');
    }
}
