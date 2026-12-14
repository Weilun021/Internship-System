<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Controllers\Admin;

use App\Core\Gate;
use App\Enums\AccountStatus;
use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Auth\AccountManagementService;
use App\Services\Integration\ModuleClient;
use App\Validation\Rule;
use App\Validation\ValidationException;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manageSupervisors', User::class);
        $filters = $request->session()->get('account_filters', []);
        if ($request->filled('group')) {
            $group = $request->validate(['group' => ['required', Rule::in(['student', 'company'])]]);
            $filters = ['role' => $group['group']];
        }
        if (! in_array($filters['role'] ?? null, ['student', 'company'], true)) {
            unset($filters['role']);
        }
        $accounts = User::query()->whereIn('role', [UserRole::Student, UserRole::Company])->select(['id', 'name', 'email', 'role', 'status'])
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where(function ($query) use ($q): void {
                $query->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%');
            }))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.accounts.index', ['accounts' => $accounts, 'roles' => [UserRole::Student, UserRole::Company],
            'statuses' => AccountStatus::cases(), 'filters' => $filters]);
    }

    public function search(Request $request)
    {
        Gate::authorize('manageSupervisors', User::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'role' => ['nullable', Rule::in(['student', 'company'])],
            'status' => ['nullable', Rule::enum(AccountStatus::class)],
        ]);
        // Keep personal search terms out of URLs and access logs.
        $request->session()->put('account_filters', $filters);

        return redirect()->route('admin.accounts.index');
    }

    public function active(Request $request)
    {
        Gate::authorize('manageSupervisors', User::class);

        return view('admin.accounts.active', [
            'accounts' => User::where('status', AccountStatus::Active)->orderBy('name')->paginate(20),
        ]);
    }

    public function show(User $account, ModuleClient $client)
    {
        abort_if($account->role === UserRole::Admin, 403);
        Gate::authorize('manageSupervisors', User::class);
        if ($account->role === UserRole::Supervisor) {
            return redirect()->route('admin.supervisors.show', $account);
        }

        try {
            $placementSummary = $client->get('/api/v1/accounts/'.$account->id.'/placement-summary', auth()->user(), 'accounts');
        } catch (ValidationException) {
            $placementSummary = null;
        }

        return view('admin.accounts.show', [
            'placementSummary' => $placementSummary,
            'account' => $account,
            'roles' => collect([UserRole::Student, UserRole::Company])
                ->mapWithKeys(fn ($role) => [$role->value => $role->label()])->all(),
            'statuses' => collect(AccountStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all(),
            'hasAcademicDetails' => $account->role !== UserRole::Company,
            'faculties' => collect(Faculty::cases())->mapWithKeys(fn ($faculty) => [$faculty->value => $faculty->label()])->all(),
            'branches' => collect(Branch::cases())->mapWithKeys(fn ($branch) => [$branch->value => $branch->label()])->all(),
            'cohorts' => TrainingSession::where('status', 'open')->when($account->training_session_id,
                fn ($query) => $query->orWhere('id', $account->training_session_id))->orderBy('starts_on')->pluck('name', 'id'),
        ]);
    }

    public function update(UpdateAccountRequest $request, User $account, AccountManagementService $service)
    {
        $service->update($request->user(), $account, $request->validated());

        return redirect()->route('admin.accounts.show', $account)->with('status', 'Account changes saved.');
    }
}
