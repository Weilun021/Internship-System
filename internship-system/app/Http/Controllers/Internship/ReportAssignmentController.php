<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\ReportAssignmentRequest;
use App\Models\InternshipPlacement;
use App\Models\ReportAssignment;
use App\Models\TrainingSession;
use App\Services\Internship\ReportAssignmentService;

class ReportAssignmentController extends Controller
{
    public function create(Request $request, ReportAssignmentService $service)
    {
        abort_unless($request->user()->role === UserRole::Supervisor, 403);
        $cohorts = TrainingSession::whereIn('id', InternshipPlacement::where('supervisor_id', $request->user()->id)
            ->whereIn('lifecycle_status', ['confirmed', 'active'])->select('training_session_id'))
            ->whereNotIn('status', ['archived', 'deleted'])->orderBy('name')->get();
        $selectedCohort = $request->expectsJson() ? $request->query('cohort') : old('training_session_id', $request->query('cohort'));
        $cohort = $cohorts->firstWhere('id', (int) $selectedCohort) ?? $cohorts->first();
        $placements = $cohort ? $service->eligible($request->user(), $cohort->id)
            ->with(['student', 'company'])->orderBy('id')->limit(500)->get() : collect();
        if ($request->expectsJson()) {
            abort_unless($cohort && $cohort->id === (int) $request->query('cohort'), 404);

            return response()->json(['cohortId' => $cohort->id, 'students' => $placements->map(fn ($placement) => [
                'id' => $placement->id, 'label' => $placement->student->name.' · '.$placement->company->name,
            ])->values()->all()], 200, ['Cache-Control' => 'no-store, private']);
        }

        return view('internship.academic-work.assignment-edit', [
            'assignment' => new ReportAssignment(['title' => 'Progress and final reports']), 'cohorts' => $cohorts,
            'cohort' => $cohort, 'placements' => $placements,
        ]);
    }

    public function store(ReportAssignmentRequest $request, ReportAssignmentService $service)
    {
        $assignment = $service->create($request->user(), $request->validated());

        return redirect()->route('report-assignments.show', $assignment)->with('status', 'Assignment published.');
    }

    public function show(Request $request, ReportAssignment $assignment)
    {
        $this->authorizeOwner($request, $assignment);

        return view('internship.academic-work.assignment-show', ['assignment' => $assignment,
            'placements' => InternshipPlacement::whereIn('id', $assignment->requirements()->select('internship_placement_id'))
                ->where('supervisor_id', $request->user()->id)->with(['student', 'company'])
                ->orderBy('student_id')->paginate(20)]);
    }

    public function edit(Request $request, ReportAssignment $assignment)
    {
        $this->authorizeOwner($request, $assignment);

        return view('internship.academic-work.assignment-edit', ['assignment' => $assignment,
            'cohorts' => collect(), 'cohort' => null, 'placements' => collect()]);
    }

    public function update(ReportAssignmentRequest $request, ReportAssignment $assignment, ReportAssignmentService $service)
    {
        $service->update($request->user(), $assignment, $request->validated());

        return redirect()->route('report-assignments.show', $assignment)->with('status', 'Assignment updated.');
    }

    private function authorizeOwner(Request $request, ReportAssignment $assignment): void
    {
        abort_unless($request->user()->role === UserRole::Supervisor && $assignment->supervisor_id === $request->user()->id, 403);
    }
}
