<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Admin;

use App\Core\Gate;
use App\Enums\CodeDelivery;
use App\Enums\EmailCodePurpose;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\RedirectResponse;
use App\Http\Request;
use App\Http\Requests\Admin\StoreSupervisorRequest;
use App\Http\Requests\Admin\UpdateSupervisorRequest;
use App\Models\SupervisorCapacity;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Auth\EmailCodeService;
use App\Services\Auth\SupervisorAccountService;
use App\Support\EmailVerification;
use App\View\View;

class SupervisorController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('manageSupervisors', User::class);

        return view('admin.supervisors.index', [
            'supervisors' => User::where('role', UserRole::Supervisor)->when($request->boolean('deleted'), fn ($query) => $query->onlyTrashed())
                ->latest('id')->paginate(15)->withQueryString(),
            'deleted' => $request->boolean('deleted'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manageSupervisors', User::class);

        return view('admin.supervisors.create');
    }

    public function store(StoreSupervisorRequest $request, SupervisorAccountService $accounts, EmailCodeService $codes): RedirectResponse
    {
        $supervisor = $accounts->create($request->user(), $request->validated());
        if (! EmailVerification::required()) {
            return redirect()->route('admin.supervisors.index')
                ->with('status', 'Supervisor created. They can now sign in.');
        }

        $delivery = $codes->send($supervisor, EmailCodePurpose::VerifyEmail);

        return redirect()->route('admin.supervisors.index')->with('status', $delivery === CodeDelivery::Failed
            ? 'Supervisor created. Email delivery is unavailable; the supervisor can request verification later.'
            : 'Supervisor created. Email verification is required before sign-in.');
    }

    public function show(User $supervisor): View
    {
        Gate::authorize('manageSupervisors', User::class);
        abort_unless($supervisor->role === UserRole::Supervisor, 404);
        $sessions = TrainingSession::where('status', '!=', 'archived')->latest()->pluck('name', 'id');

        $overrides = $supervisor->supervisorCapacities()->with('session')->get()->keyBy('training_session_id');
        $capacities = $sessions
            ->union($overrides->map(fn (SupervisorCapacity $override) => $override->session->name))
            ->map(fn (string $cohort, int $sessionId) => [
                'cohort' => $cohort,
                'limit' => $overrides->get($sessionId)?->capacity ?? SupervisorCapacity::DEFAULT_CAPACITY,
            ]);

        return view('admin.supervisors.show', [
            'supervisor' => $supervisor,
            'sessions' => $sessions,
            'capacities' => $capacities,
            'assignments' => $supervisor->supervisorAssignments()->with(['student', 'session'])->latest('id')->paginate(20),
        ]);
    }

    public function update(UpdateSupervisorRequest $request, User $supervisor, SupervisorAccountService $accounts): RedirectResponse
    {
        $accounts->update($request->user(), $supervisor, $request->validated());

        return back()->with('status', 'Supervisor updated.');
    }

    public function confirmDelete(User $supervisor): View
    {
        Gate::authorize('manageSupervisors', User::class);
        abort_unless($supervisor->role === UserRole::Supervisor, 404);

        return view('admin.supervisors.delete', compact('supervisor'));
    }

    public function destroy(Request $request, User $supervisor, SupervisorAccountService $accounts): RedirectResponse
    {
        $request->validate(['confirm_delete' => ['accepted']]);
        $accounts->setDeleted($request->user(), $supervisor, true);

        return redirect()->route('admin.supervisors.index')->with('status', 'Supervisor deleted. You can restore the account from Deleted supervisors.');
    }

    public function restore(Request $request, User $supervisor, SupervisorAccountService $accounts): RedirectResponse
    {
        $accounts->setDeleted($request->user(), $supervisor, false);

        return redirect()->route('admin.supervisors.show', $supervisor)->with('status', 'Supervisor restored.');
    }
}
