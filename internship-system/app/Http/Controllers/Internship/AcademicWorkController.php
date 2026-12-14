<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\AssessmentResult;
use App\Models\InternshipPlacement;
use App\Models\SubmissionTemplate;
use App\Models\SubmissionRequirement;
use App\Services\Integration\ModuleClient;
use App\Services\Internship\RecordAccess;
use App\Validation\ValidationException;

class AcademicWorkController extends Controller
{
    public function schedules(Request $request, RecordAccess $access)
    {
        if ($request->user()->role === UserRole::Student) {
            return redirect()->route('logbooks.index');
        }
        if ($request->user()->role === UserRole::Admin) {
            return redirect()->route('logbooks.index');
        }
        return $this->overview($request, $access, 'Report assignments', 'schedules.show', 'View assignments');
    }

    public function logbooks(Request $request, RecordAccess $access)
    {
        if ($request->user()->role === UserRole::Student) {
            return $this->studentReports($request, $access);
        }
        abort_if($request->user()->role === UserRole::Company, 403);
        $filters = $request->validate(['placement' => ['nullable', 'integer', 'min:1']]);
        $placements = $access->placements($request->user());
        if (filled($filters['placement'] ?? null)) {
            $placements->whereKey($filters['placement']);
            abort_unless((clone $placements)->exists(), 404);
            return $this->submissions($request, $placements->firstOrFail());
        }

        return view('internship.academic-work.staff-reports', [
            'placements' => $placements->with(['student', 'company', 'session'])
                ->orderBy('student_id')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    private function overview(Request $request, RecordAccess $access, string $title, string $detailRoute, string $actionLabel)
    {
        abort_if($request->user()->role === UserRole::Company, 403);

        return view('internship.academic-work.index', [
            'placements' => $access->placements($request->user())->latest('id')->paginate(20),
            'title' => $title, 'detailRoute' => $detailRoute, 'actionLabel' => $actionLabel,
            'assignments' => $request->user()->role === UserRole::Supervisor
                ? \App\Models\ReportAssignment::where('supervisor_id', $request->user()->id)->with('session')->withCount('requirements')
                    ->addSelect(['recipient_count' => SubmissionRequirement::selectRaw('COUNT(DISTINCT internship_placement_id)')
                        ->whereColumn('report_assignment_id', 'report_assignments.id')])
                    ->latest('id')->paginate(20, ['*'], 'assignments_page') : null,
        ]);
    }

    public function schedule(Request $request, InternshipPlacement $placement, ModuleClient $client)
    {
        Gate::authorize('viewProgress', $placement);
        if ($request->user()->role === UserRole::Admin) {
            return redirect()->route('logbooks.index', ['placement' => $placement->id]);
        }
        if ($request->user()->role === UserRole::Student) {
            return redirect()->route('logbooks.show', $placement);
        }
        $placement->load(['student', 'company', 'supervisor', 'session']);
        try {
            $summary = $client->get('/api/v1/placements/'.$placement->id.'/progress-summary', $request->user(), 'applications');
            if (($summary['placementId'] ?? null) !== $placement->id || ! validator($summary, [
                'submitted' => ['required', 'integer', 'min:0'], 'approved' => ['required', 'integer', 'min:0'],
                'missing' => ['required', 'integer', 'min:0'],
            ])->passes()) {
                $summary = null;
            }
        } catch (ValidationException) {
            $summary = null;
        }
        $canSetDeadlines = $request->user()->can('setRequirements', $placement)
            && ! in_array($placement->lifecycle_status, ['completed', 'terminated'], true)
            && ! in_array($placement->session?->status, ['archived', 'deleted'], true)
            && ! AssessmentResult::where('internship_placement_id', $placement->id)->exists();

        return view('internship.academic-work.schedule', [
            'placement' => $placement, 'progressSummary' => $summary, 'canSetDeadlines' => $canSetDeadlines,
            'requirements' => $placement->requirements()->where('kind', 'report')
                ->with(['submission' => fn ($query) => $query->withMin('versions', 'created_at'), 'template'])
                ->orderBy('due_at')->paginate(20),
            'canSubmit' => $request->user()->role === UserRole::Student && $placement->lifecycle_status === 'active'
                && ! in_array($placement->session?->status, ['archived', 'deleted'], true),
            'templates' => $canSetDeadlines
                ? SubmissionTemplate::where('training_session_id', $placement->training_session_id)->where('kind', 'report')->orderBy('title')->get()
                : collect(),
        ]);
    }

    public function submissions(Request $request, InternshipPlacement $placement)
    {
        Gate::authorize('viewProgress', $placement);
        if ($request->user()->role === UserRole::Student) {
            return $this->studentReports($request, new RecordAccess, $placement);
        }
        $placement->load(['student', 'company', 'supervisor', 'session']);

        $filters = $request->validate(['assignment' => ['nullable', 'integer', 'min:1']]);
        $requirements = $placement->requirements()->where('kind', 'report');
        $assignment = null;
        if (filled($filters['assignment'] ?? null)) {
            $assignment = \App\Models\ReportAssignment::whereKey($filters['assignment'])
                ->whereHas('requirements', fn ($query) => $query->where('internship_placement_id', $placement->id))->firstOrFail();
            $requirements->where('report_assignment_id', $assignment->id);
        }

        return view('internship.academic-work.staff-student-reports', [
            'placement' => $placement, 'assignment' => $assignment,
            'requirements' => $requirements->with(['assignment', 'template',
                'submission' => fn ($query) => $query->withMin('versions', 'created_at')])
                ->orderBy('due_at')->orderBy('id')->paginate(20)->withQueryString(),
            'historicalSubmissions' => $assignment ? collect() : $placement->submissions()->where('kind', 'report')
                ->whereNull('submission_requirement_id')->latest('id')->paginate(20, ['*'], 'history_page')->withQueryString(),
            'backUrl' => $assignment && $assignment->supervisor_id === $request->user()->id
                ? route('report-assignments.show', $assignment) : route('logbooks.index'),
        ]);
    }

    private function studentReports(Request $request, RecordAccess $access, ?InternshipPlacement $placement = null)
    {
        $messagesEnabled = app(\App\Services\Internship\ReportFollowUpService::class)->enabled();
        $placements = $access->placements($request->user())->when($placement, fn ($query) => $query->whereKey($placement->id))
            ->select('internship_placements.id');

        return view('internship.academic-work.student-reports', [
            'reportMessagesEnabled' => $messagesEnabled,
            'requirements' => SubmissionRequirement::whereIn('internship_placement_id', $placements)->where('kind', 'report')
                ->when($messagesEnabled, fn ($query) => $query->withCount('messages'))
                ->with(['placement.supervisor', 'placement.session', 'assignment', 'template',
                    'submission' => fn ($query) => $query->withMin('versions', 'created_at')])
                ->latest('id')->paginate(20),
            'historicalSubmissions' => \App\Models\ProgressSubmission::whereIn('internship_placement_id', clone $placements)
                ->where('kind', 'report')->whereNull('submission_requirement_id')->latest('id')->paginate(20, ['*'], 'history_page'),
        ]);
    }
}
