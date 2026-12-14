<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\SessionActionRequest;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Internship\SessionManagementService;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);

        return view('admin.sessions.index', [
            'sessions' => TrainingSession::where('status', $request->query('view') === 'deleted' ? '=' : '!=', 'deleted')->latest()->paginate(15)->withQueryString(),
            'showDeleted' => $request->query('view') === 'deleted',
        ]);
    }

    public function assignments(Request $request)
    {
        abort_unless($request->user()->role === UserRole::Admin, 403);
        $sessions = TrainingSession::whereNotIn('status', ['archived', 'deleted'])->latest()->paginate(15);

        return view('admin.sessions.assignments', [
            'sessions' => $sessions,
            'students' => User::where('role', UserRole::Student)->where('status', 'active')->orderBy('name')->whereIn('training_session_id', $sessions->modelKeys())->get(['id', 'name', 'student_id', 'faculty', 'branch', 'training_session_id']),
            'supervisors' => User::where('role', UserRole::Supervisor)->where('status', 'active')->orderBy('name')->whereNotNull('faculty')->whereNotNull('branch')->with(['supervisorCapacities' => fn ($query) => $query->whereIn('training_session_id', $sessions->modelKeys())])->get(['id', 'name', 'faculty', 'branch']),
            'assignments' => SupervisorAssignment::with(['student', 'supervisor'])->whereIn('training_session_id', $sessions->modelKeys())->get(),
        ]);
    }

    public function store(SessionActionRequest $request, SessionManagementService $service)
    {
        $service->create($request->user(), $request->validated());

        return back()->with('status', 'Internship session created.');
    }

    public function assign(SessionActionRequest $request, TrainingSession $session, SessionManagementService $service)
    {
        $assignments = $service->assignMany($request->user(), $session, $request->validated());

        return back()
            ->with('status', trans_choice('Supervisor assigned to :count student.|Supervisor assigned to :count students.', count($assignments)))
            ->with('assignment_cohort', $session->id);
    }

    public function archive(SessionActionRequest $request, TrainingSession $session, SessionManagementService $service)
    {
        $service->archive($request->user(), $session);

        return back()->with('status', 'Session archived.');
    }

    public function unarchive(SessionActionRequest $request, TrainingSession $session, SessionManagementService $service)
    {
        $service->unarchive($request->user(), $session);

        return back()->with('status', 'Cohort unarchived. Internship dates and placement decisions are unchanged.');
    }

    public function destroy(SessionActionRequest $request, TrainingSession $session, SessionManagementService $service)
    {
        $service->remove($request->user(), $session);

        return back()->with('status', 'Cohort moved to Deleted cohorts. All records are retained.');
    }

    public function restore(SessionActionRequest $request, TrainingSession $session, SessionManagementService $service)
    {
        $service->restore($request->user(), $session);

        return back()->with('status', 'Cohort restored to its previous status.');
    }

    public function students(Request $request)
    {
        $user = $request->user();
        if ($user->role === UserRole::Supervisor) {
            $assignments = $user->supervisorAssignments();
            if ($request->filled('student')) {
                $filters = $request->validate(['student' => ['required', 'integer', 'min:1']]);
                $assignments->where('student_id', $filters['student']);
            }
            $cohorts = TrainingSession::whereIn('id', (clone $assignments)->select('training_session_id'))
                ->orderByDesc('starts_on')->orderByDesc('id')->paginate(15);
            $studentsByCohort = $assignments->whereIn('training_session_id', $cohorts->modelKeys())
                ->with('student')->get()->sortBy('student.name', SORT_NATURAL | SORT_FLAG_CASE)
                ->groupBy('training_session_id');

            return view('internship.students.supervisor', compact('cohorts', 'studentsByCohort'));
        }

        $query = SupervisorAssignment::with(['student', 'supervisor', 'session']);
        match ($user->role) {
            UserRole::Student => $query->where('student_id', $user->id),
            UserRole::Admin => null,
            default => abort(403),
        };

        return view('internship.students.index', ['assignments' => $query->latest()->paginate(20)]);
    }
}
