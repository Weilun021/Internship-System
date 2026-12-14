<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Http\Controllers\Assessment;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Assessment\AssessmentActionRequest;
use App\Http\Requests\Assessment\SaveRubricRequest;
use App\Http\Requests\Assessment\ReleaseResultsRequest;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentResult;
use App\Models\AssessmentScheme;
use App\Models\InternshipEvaluation;
use App\Models\InternshipPlacement;
use App\Models\TrainingSession;
use App\Services\Assessment\AssessmentService;
use App\Services\Assessment\RubricEditor;
use App\Services\Internship\RecordAccess;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

class AssessmentController extends Controller
{
    public function schemes(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        $cohort = TrainingSession::find($request->integer('session'));

        return view('assessment.schemes.index', [
            'schemes' => AssessmentScheme::with('session')->withCount('criteria')->withSum('criteria', 'maximum_score')
                ->where('point_based', true)->where('status', '!=', 'removed')
                ->when($cohort, fn ($query) => $query->where('training_session_id', $cohort->id))
                ->latest('id')->paginate(10)->withQueryString(),
            'cohort' => $cohort,
        ]);
    }

    public function rubric(Request $request, ?AssessmentScheme $scheme = null)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        abort_if($scheme && ! $scheme->point_based, 404);

        return view('assessment.schemes.rubric', [
            'scheme' => $scheme?->load(['criteria', 'session']),
            'sessions' => TrainingSession::whereNotIn('status', ['archived', 'deleted'])->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function saveRubric(SaveRubricRequest $request, RubricEditor $editor, ?AssessmentScheme $scheme = null)
    {
        $saved = $editor->save($request->user(), $request->validated(), $scheme);

        return redirect()->route('schemes.rubric', $saved)
            ->with('status', $saved->status === 'published' ? 'Rubric published.' : 'Draft saved.');
    }

    public function newRubricVersion(Request $request, AssessmentScheme $scheme, RubricEditor $editor)
    {
        $draft = $editor->newVersion($request->user(), $scheme);

        return redirect()->route('schemes.rubric', $draft)->with('status', 'New draft created.');
    }

    public function removeRubric(AssessmentActionRequest $request, AssessmentScheme $scheme, RubricEditor $editor)
    {
        $editor->remove($request->user(), $scheme);

        return redirect()->route('schemes.index', ['session' => $scheme->training_session_id])->with('status', 'Rubric removed.');
    }

    public function createScheme(AssessmentActionRequest $request)
    {
        $data = $request->validated();
        WorkflowRules::writable(TrainingSession::findOrFail($data['training_session_id']));
        AssessmentScheme::create($data + ['supervisor_only' => true]);

        return back()->with('status', 'Draft assessment scheme created.');
    }

    public function criterion(AssessmentActionRequest $request, AssessmentScheme $scheme, AssessmentService $service)
    {
        $service->criterion($request->user(), $scheme, $request->validated());

        return back()->with('status', 'Criterion added.');
    }

    public function removeCriterion(AssessmentActionRequest $request, AssessmentScheme $scheme, AssessmentCriterion $criterion)
    {
        DB::transaction(function () use ($scheme, $criterion): void {
            $scheme = AssessmentScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            abort_unless($criterion->assessment_scheme_id === $scheme->id, 404);
            WorkflowRules::writable($scheme->session);
            WorkflowRules::check($scheme->status === 'draft', 'Published schemes cannot be edited.');
            WorkflowRules::check(! $scheme->point_based, 'Use the rubric editor to update the criteria.');
            $criterion->delete();
        });

        return back()->with('status', 'Draft criterion removed.');
    }

    public function publish(AssessmentActionRequest $request, AssessmentScheme $scheme, AssessmentService $service)
    {
        $service->publish($request->user(), $scheme);

        return back()->with('status', 'Assessment scheme published.');
    }

    public function index(Request $request, RecordAccess $access)
    {
        abort_unless($request->user()->role === UserRole::Supervisor, 403);
        $cohortIds = $access->placements($request->user())->select('training_session_id');

        return view('assessment.evaluations.index', ['cohorts' => TrainingSession::whereIn('id', $cohortIds)
            ->withCount([
                'placements as ready_students' => fn ($query) => $query->where('supervisor_id', $request->user()->id)->awaitingEvaluation(),
                'placements as submitted_students' => fn ($query) => $query->where('supervisor_id', $request->user()->id)
                    ->whereHas('evaluations', fn ($evaluation) => $evaluation->where('reviewer_type', 'academic')->where('status', 'submitted')),
            ])
            ->orderBy('name')->paginate(20)]);
    }

    public function cohort(Request $request, TrainingSession $cohort, RecordAccess $access, AssessmentService $service)
    {
        abort_unless($request->user()->role === UserRole::Supervisor, 403);
        $assigned = $access->placements($request->user())->where('training_session_id', $cohort->id);
        abort_unless((clone $assigned)->exists(), 404);
        $eligible = (clone $assigned)->withApprovedReports();
        $filters = $request->validate(['placement' => ['nullable', 'integer', 'min:1']]);
        $placement = filled($filters['placement'] ?? null) ? (clone $eligible)->findOrFail($filters['placement']) : null;
        $evaluation = null;
        $scheme = null;
        if ($placement) {
            $evaluation = $placement->evaluations()->where('reviewer_type', 'academic')->first();
            if ($evaluation) {
                Gate::authorize('view', $evaluation);
                $scheme = $evaluation->scheme;
            } else {
                $scheme = $service->currentScheme($cohort->id);
                if ($scheme) {
                    $evaluation = new InternshipEvaluation(['internship_placement_id' => $placement->id,
                        'assessment_scheme_id' => $scheme->id, 'reviewer_id' => $request->user()->id,
                        'reviewer_type' => 'academic', 'status' => 'draft']);
                    $evaluation->setRelation('placement', $placement)->setRelation('scheme', $scheme);
                }
            }
        }

        return view('assessment.evaluations.cohort', ['cohort' => $cohort, 'placement' => $placement, 'evaluation' => $evaluation,
            'criteria' => $scheme?->criteria()->where('reviewer_type', 'academic')->get() ?? collect(),
            'placements' => $eligible->orderBy('student_id')->get(),
            'canScore' => $placement && $placement->lifecycle_status === 'active'
                && ! $placement->result()->exists()
                && ! in_array($cohort->status, ['archived', 'deleted'], true)]);
    }

    public function assess(AssessmentActionRequest $request, InternshipPlacement $placement, AssessmentService $service)
    {
        $service->assess($request->user(), $placement, $request->validated());

        return redirect()->route('evaluations.cohort', [$placement->training_session_id, 'placement' => $placement->id])
            ->with('status', $request->validated('intent') === 'submit' ? 'Evaluation submitted.' : 'Draft saved.');
    }

    public function show(InternshipEvaluation $evaluation)
    {
        Gate::authorize('view', $evaluation);

        return view('assessment.evaluations.show', ['evaluation' => $evaluation,
            'canScore' => $evaluation->placement->lifecycle_status === 'active'
                && ! $evaluation->placement->result()->exists()
                && InternshipPlacement::whereKey($evaluation->internship_placement_id)->withApprovedReports()->exists()
                && ! in_array($evaluation->placement->session?->status, ['archived', 'deleted'], true),
            'criteria' => $evaluation->scheme->criteria()->where('reviewer_type', $evaluation->reviewer_type)->get()]);
    }

    public function create(Request $request, RecordAccess $access)
    {
        abort_unless($request->user()->role === UserRole::Supervisor, 403);
        $filters = $request->validate(['placement' => ['nullable', 'integer', 'min:1']]);
        $placement = filled($filters['placement'] ?? null)
            ? $access->placements($request->user())->findOrFail($filters['placement']) : null;

        return $placement ? redirect()->route('evaluations.cohort', [$placement->training_session_id, 'placement' => $placement->id])
            : redirect()->route('evaluations.index');
    }

    public function request(AssessmentActionRequest $request, InternshipPlacement $placement, AssessmentService $service)
    {
        $service->request($request->user(), $placement, $request->validated());

        return redirect()->route('evaluations.index')->with('status', 'Supervisor evaluation created.');
    }

    public function save(AssessmentActionRequest $request, InternshipEvaluation $evaluation, AssessmentService $service)
    {
        $service->score($request->user(), $evaluation, $request->validated());

        return back()->with('status', 'Assessment saved.');
    }

    public function reopen(AssessmentActionRequest $request, InternshipEvaluation $evaluation, AssessmentService $service)
    {
        return $this->editEvaluation($request, $evaluation, $service);
    }

    public function editEvaluation(AssessmentActionRequest $request, InternshipEvaluation $evaluation, AssessmentService $service)
    {
        $service->editSubmitted($request->user(), $evaluation);

        return redirect()->route('evaluations.cohort', [$evaluation->placement->training_session_id,
            'placement' => $evaluation->internship_placement_id])->with('status', 'Evaluation ready to edit. Submit it again before finalising.');
    }

    public function finalise(AssessmentActionRequest $request, InternshipPlacement $placement, AssessmentService $service)
    {
        $service->finalise($request->user(), $placement);

        return back()->with('status', 'Result finalised. It remains private until release.');
    }

    public function release(AssessmentActionRequest $request, InternshipPlacement $placement, AssessmentService $service)
    {
        $service->release($request->user(), $placement);

        return back()->with('status', 'Result released to the Student. The placement is now completed.');
    }

    public function releaseMany(ReleaseResultsRequest $request, AssessmentService $service)
    {
        $count = $service->releaseMany($request->user(), $request->validated('placements'));

        return redirect()->route('results.index')->with('status', $count > 0
            ? trans_choice(':count result released and placement completed.|:count results released and placements completed.', $count)
            : 'The selected results have already been released.');
    }

    public function result(Request $request, InternshipPlacement $placement)
    {
        Gate::authorize('viewProgress', $placement);
        $result = AssessmentResult::where('internship_placement_id', $placement->id)->first();
        if ($request->user()->role === UserRole::Student) {
            abort_unless($result?->released_at, 404);
        }

        return view('assessment.results.show', ['placement' => $placement, 'result' => $result,
            'evaluations' => $result?->released_at || $request->user()->role !== UserRole::Student
                ? $placement->evaluations()->where('reviewer_type', 'academic')->where('status', 'submitted')->with('scheme.criteria')->get() : collect()]);
    }

    public function results(Request $request, RecordAccess $access)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        $results = AssessmentResult::whereIn('internship_placement_id',
            $access->placements($request->user())->select('internship_placements.id'))
            ->with(['placement.student', 'placement.company', 'placement.session', 'placement.supervisor'])
            ->orderByRaw('released_at IS NOT NULL')->latest('id')->paginate(20);
        $releasableIds = $results->getCollection()->filter(fn ($result) => ! $result->released_at
            && $result->placement->lifecycle_status === 'active'
            && ! in_array($result->placement->session?->status, ['archived', 'deleted'], true))
            ->pluck('internship_placement_id')->all();

        return view('assessment.results.management', compact('results', 'releasableIds'));
    }
}
