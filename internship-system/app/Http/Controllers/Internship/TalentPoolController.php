<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Controllers\Internship;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\InternshipOpportunity;
use App\Models\User;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Notifications\UserAlertService;
use App\Support\CandidateProfile;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;

class TalentPoolController extends Controller
{
    private function candidates(Request $request): Builder
    {
        abort_unless($request->user()->role === UserRole::Company && $request->user()->company?->verification_status === 'approved', 403);

        return User::where('role', UserRole::Student)->where('status', AccountStatus::Active)
            ->whereHas('resumes', fn ($q) => $q->whereColumn('student_resumes.id', 'users.talent_resume_id'));
    }

    public function index(Request $request)
    {
        $query = $this->candidates($request);
        $filters = $request->validate([
            'positions' => ['nullable', 'string', 'max:120'], 'skills' => ['nullable', 'string', 'max:120'],
            'cgpa' => ['nullable', 'numeric', 'between:2.5,4', 'decimal:0,2'],
            'available' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'cgpa.between' => 'Enter a minimum CGPA from 2.50 to 4.00.',
            'cgpa.decimal' => 'Use no more than two decimal places for the minimum CGPA.',
        ]);
        foreach (['positions' => 'preferred_positions', 'skills' => 'skills'] as $key => $field) {
            if (filled($filters[$key] ?? null)) {
                $query->where($field, 'like', '%'.addcslashes($filters[$key], '%_\\').'%');
            }
        }
        if (filled($filters['cgpa'] ?? null)) {
            $query->where('cgpa', '>=', $filters['cgpa']);
        }
        if (filled($filters['available'] ?? null)) {
            $query->whereHas('cohort', fn ($cohort) => $cohort->whereDate('starts_on', '<=', $filters['available'])
                ->whereDate('ends_on', '>=', $filters['available']));
        }

        return view('internship.talent.index', ['students' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(), 'filters' => $filters]);
    }

    public function show(Request $request, int $student)
    {
        $student = $this->candidates($request)->findOrFail($student);
        $vacancies = InternshipOpportunity::available()->where('company_id', $request->user()->company->id)
            ->whereDoesntHave('applications', fn ($q) => $q->where('student_id', $student->id))
            ->whereNotIn('id', DB::table('talent_invitations')->where('student_id', $student->id)->select('internship_opportunity_id'))
            ->orderBy('title')->pluck('title', 'id');

        return view('internship.talent.show', ['student' => $student, 'candidate' => CandidateProfile::snapshot($student),
            'resume' => $student->resumes()->findOrFail($student->talent_resume_id), 'vacancies' => $vacancies]);
    }

    public function resume(Request $request, int $student, PrivateDocumentService $documents)
    {
        $student = $this->candidates($request)->findOrFail($student);
        $resume = $student->resumes()->findOrFail($student->talent_resume_id);

        return $documents->respond($request, $resume->document_path, $student->id, $resume->displayName(), route('talent.show', $student));
    }

    public function invite(Request $request, int $student)
    {
        $data = $request->validate(['opportunity_id' => ['required', 'integer']]);
        DB::transaction(function () use ($request, $student, $data) {
            $student = $this->candidates($request)->lockForUpdate()->findOrFail($student);
            $vacancy = InternshipOpportunity::available()->where('company_id', $request->user()->company->id)
                ->lockForUpdate()->findOrFail($data['opportunity_id']);
            WorkflowRules::check(! $vacancy->applications()->where('student_id', $student->id)->exists(), 'This student has already applied.');
            $target = ['internship_opportunity_id' => $vacancy->id, 'student_id' => $student->id];
            WorkflowRules::check(! DB::table('talent_invitations')->where($target)->exists(), 'This student has already been invited.');
            DB::table('talent_invitations')->insert($target + ['created_at' => now(), 'updated_at' => now()]);
            app(UserAlertService::class)->send([$student->id], 'Invitation to apply: '.$vacancy->title, 'opportunities.show', $vacancy->id);
        });

        return back()->with('status', 'Invitation sent.');
    }
}
