<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Gate;
use App\Core\Password;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\RecordChange;
use App\Models\SupervisorCapacity;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

class SupervisorAccountService
{
    public function create(User $admin, array $validated): User
    {
        Gate::forUser($admin)->authorize('manageSupervisors', User::class);

        return DB::transaction(function () use ($admin, $validated): User {
            $supervisor = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $supervisor->role = UserRole::Supervisor;
            $supervisor->faculty = $validated['faculty'];
            $supervisor->branch = $validated['branch'];
            $supervisor->status = AccountStatus::Active;
            $supervisor->created_by = $admin->id;
            $supervisor->save();

            return $supervisor;
        });
    }

    public function update(User $admin, User $supervisor, array $data): void
    {
        Gate::forUser($admin)->authorize('manageSupervisors', User::class);

        DB::transaction(function () use ($admin, $supervisor, $data): void {
            $supervisor = User::whereKey($supervisor->id)->lockForUpdate()->firstOrFail();
            abort_unless($supervisor->role === UserRole::Supervisor, 403);
            $before = $supervisor->only(['name', 'faculty', 'branch']);
            app(AccountManagementService::class)->update($admin, $supervisor, [
                ...collect($data)->only(['name', 'email', 'faculty', 'branch', 'status'])->all(),
                'role' => UserRole::Supervisor->value, 'status' => $data['status'] ?? $supervisor->status->value,
            ]);
            $supervisor->refresh();
            $after = $supervisor->only(['name', 'faculty', 'branch']);

            if (isset($data['training_session_id'], $data['capacity'])) {
                $session = TrainingSession::findOrFail($data['training_session_id']);
                WorkflowRules::check(! in_array($session->status, ['archived', 'deleted'], true), 'Choose a current cohort.', 'training_session_id');
                $count = $supervisor->supervisorAssignments()->where('training_session_id', $session->id)->count();
                WorkflowRules::check($data['capacity'] >= $count, "Capacity cannot be lower than the {$count} assigned students.", 'capacity');
                $capacity = $supervisor->supervisorCapacities()->firstOrNew(['training_session_id' => $session->id]);
                $before['cohort_capacity'] = $capacity->capacity ?? SupervisorCapacity::DEFAULT_CAPACITY;
                $capacity->capacity = $data['capacity'];
                $capacity->save();
                $after['cohort_capacity'] = $capacity->capacity;
                $after['training_session_id'] = $session->id;
            }

            $this->record($admin, $supervisor, $before, $after);
        }, 3);
    }

    public function setDeleted(User $admin, User $supervisor, bool $deleted): void
    {
        Gate::forUser($admin)->authorize('manageSupervisors', User::class);
        DB::transaction(function () use ($admin, $supervisor, $deleted): void {
            $account = User::withTrashed()->whereKey($supervisor->id)->lockForUpdate()->firstOrFail();
            abort_unless($account->role === UserRole::Supervisor, 403);
            if ($account->trashed() === $deleted) {
                return;
            }
            if ($deleted) {
                $account->forceFill(['remember_token' => Str::random(60)])->save();
                $account->sessions()->delete();
                $account->emailCodes()->delete();
                Password::deleteToken($account);
                $account->delete();
            } else {
                $account->restore();
            }
            $this->record($admin, $account, ['deleted' => ! $deleted], ['deleted' => $deleted]);
        }, 3);
    }

    private function record(User $admin, User $supervisor, array $before, array $after): void
    {
        RecordChange::create(['actor_id' => $admin->id, 'record_type' => 'supervisor_account',
            'record_id' => $supervisor->id, 'before_values' => $before, 'after_values' => $after]);
    }
}
