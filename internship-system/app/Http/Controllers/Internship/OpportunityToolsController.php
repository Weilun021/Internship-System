<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;
use App\Services\Internship\OpportunityRecommendations;
use App\Support\WorkflowRules;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OpportunityToolsController extends Controller
{
    private function student(Request $request): void
    {
        abort_unless($request->user()->role === UserRole::Student, 403);
    }

    public function recommended(Request $request, OpportunityRecommendations $recommendations)
    {
        $this->student($request);

        return view('internship.opportunities.recommended', ['matches' => $recommendations->forStudent($request->user())]);
    }

    public function select(Request $request)
    {
        $this->student($request);
        $data = $request->validate(['type' => ['required', 'in:vacancy,offer'], 'id' => ['required', 'integer', 'min:1'], 'remove' => ['nullable', 'boolean']]);
        $selected = $this->normaliseSelection($request, $request->session()->get('comparison', []));
        $record = $this->record($request, $data);
        $item = $this->item($record);
        $key = $item['type'].':'.$item['id'];
        if ($request->boolean('remove')) {
            unset($selected[$key]);
        } else {
            WorkflowRules::check(isset($selected[$key]) || count($selected) < 3, 'Compare up to three items. Remove one first.');
            $selected[$key] = $item;
        }
        $request->session()->put('comparison', $selected);

        return back()->with('status', $request->boolean('remove') ? 'Removed from comparison.' : 'Added to comparison.');
    }

    private function record(Request $request, array $item)
    {
        if ($item['type'] === 'vacancy') {
            $offer = InternshipApplication::with('opportunity.company')->where('student_id', $request->user()->id)
                ->where('internship_opportunity_id', $item['id'])->where('offer_source', '!=', 'external')
                ->where('company_response', 'accepted')->first();
            if ($offer) {
                return $offer;
            }
        }

        return $item['type'] === 'vacancy'
            ? InternshipOpportunity::readable()->with('company')->findOrFail($item['id'])
            : InternshipApplication::with('opportunity.company')->where('student_id', $request->user()->id)
                ->where('offer_source', '!=', 'external')->where('company_response', 'accepted')->findOrFail($item['id']);
    }

    private function item(InternshipApplication|InternshipOpportunity $record): array
    {
        return ['type' => $record instanceof InternshipApplication ? 'offer' : 'vacancy', 'id' => $record->id];
    }

    private function normaliseSelection(Request $request, array $selection): array
    {
        $valid = [];
        foreach (array_slice($selection, 0, 3) as $item) {
            try {
                $record = $this->record($request, $item);
            } catch (ModelNotFoundException) {
                continue;
            }
            $item = $this->item($record);
            $valid[$item['type'].':'.$item['id']] = $item;
        }

        return $valid;
    }

    public function setSelection(Request $request)
    {
        $this->student($request);
        $request->validate(['action' => ['nullable', 'in:compare,clear']]);
        if ($request->input('action') === 'clear') {
            $request->session()->forget('comparison');

            return redirect()->route('opportunities.compare')->with('status', 'Comparison selections cleared.');
        }
        $data = $request->validate([
            'choices' => ['required', 'array', 'list', 'max:3'],
            'choices.*' => ['nullable', 'string', 'regex:/\A(vacancy|offer):[1-9][0-9]*\z/'],
        ]);
        $selected = [];
        $seen = [];
        foreach ($data['choices'] as $choice) {
            if ($choice === null) {
                continue;
            }
            WorkflowRules::check(! isset($seen[$choice]), 'Choose different items for comparison.', 'choices');
            $seen[$choice] = true;
            [$type, $id] = explode(':', $choice);
            $item = ['type' => $type, 'id' => (int) $id];
            $item = $this->item($this->record($request, $item));
            $selected[$item['type'].':'.$item['id']] = $item;
        }
        $request->session()->put('comparison', $selected);

        return redirect()->route('opportunities.compare');
    }

    public function compare(Request $request)
    {
        $this->student($request);
        $items = collect();
        $valid = [];
        foreach ($this->normaliseSelection($request, $request->session()->get('comparison', [])) as $key => $item) {
            try {
                $record = $this->record($request, $item);
            } catch (ModelNotFoundException) {
                continue;
            }
            $offer = $item['type'] === 'offer' ? $record : null;
            $vacancy = $offer ? $offer->opportunity : $record;
            if ($offer) {
                $vacancy = clone $vacancy;
                $vacancy->fill(collect(\App\Support\OpportunitySnapshot::forApplication($offer))->only([
                    'title', 'location', 'description', 'requirements', 'required_skills', 'duration', 'working_arrangement', 'starts_on', 'closing_date',
                ])->all());
            }
            $summary = $offer?->offer_summary ?? [];
            $items->push(['key' => $key, 'type' => $item['type'], 'id' => $record->id, 'vacancy' => $vacancy, 'offer' => $offer,
                'allowance' => $offer ? (isset($summary['monthly_allowance']) ? 'RM '.number_format($summary['monthly_allowance'], 2) : 'See offer letter')
                    : ($vacancy->allowance !== null ? 'RM '.number_format($vacancy->allowance, 2) : 'Not specified')]);
            $valid[$key] = $item;
        }
        $request->session()->put('comparison', $valid);

        $choices = [];
        foreach (InternshipOpportunity::readable()->with('company')
            ->whereDoesntHave('applications', fn ($applications) => $applications->where('student_id', $request->user()->id)
                ->where('offer_source', '!=', 'external')->where('company_response', 'accepted'))
            ->latest('id')->limit(200)->get() as $vacancy) {
            $choices['vacancy:'.$vacancy->id] = 'Vacancy · '.$vacancy->title.' — '.$vacancy->company->name;
        }
        foreach (InternshipApplication::with('opportunity.company')->where('student_id', $request->user()->id)
            ->where('offer_source', '!=', 'external')->where('company_response', 'accepted')->latest('id')->limit(200)->get() as $offer) {
            $choices['offer:'.$offer->id] = 'Offer · '.$offer->opportunity->title.' — '.$offer->opportunity->company->name;
        }
        foreach ($items as $item) {
            $choices[$item['key']] = ($item['offer'] ? 'Offer' : 'Vacancy').' · '.$item['vacancy']->title.' — '.$item['vacancy']->company->name;
        }

        return view('internship.opportunities.compare', compact('items', 'choices'));
    }
}
