<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Gate;
use App\Core\Password;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\AccountChange;
use App\Models\Company;
use App\Models\InternshipApplication;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\WorkflowRules;
use App\Validation\ValidationException;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class AccountManagementService
{
    public function update(User $actor, User $account, array $data): void
    {
        Gate::forUser($actor)->authorize('manageSupervisors', User::class);
        abort_if($account->role === UserRole::Admin, 403);
        DB::transaction(function () use ($actor, $account, $data): void {
            $account = User::whereKey($account->id)->lockForUpdate()->firstOrFail();
            abort_if($account->role === UserRole::Admin, 403);
            $role = UserRole::from($data['role']);
            $status = AccountStatus::from($data['status']);
            WorkflowRules::check($role !== UserRole::Admin, 'Admin accounts are provisioned separately.', 'role');
            if ($role !== $account->role) {
                WorkflowRules::check(! $this->hasBusinessRecords($account),
                    'This account has internship records. Keep its role and change its status instead.', 'role');
            }

            $previousDetails = $account->only(['name', 'email', 'faculty', 'branch', 'training_session_id']);
            $previousRole = $account->role;
            $previousStatus = $account->status;
            $account->role = $role;
            $account->status = $status;

            $account->name = $data['name'] ?? $account->name;
            if (isset($data['email']) && $data['email'] !== Str::lower($account->email)) {
                WorkflowRules::check($role !== UserRole::Student || str_ends_with($data['email'], '@student.tarc.edu.my'),
                    'Use a @student.tarc.edu.my student email address.', 'email');
                Password::deleteToken($account);
                $account->email = $data['email'];
                $account->email_verified_at = null;
            }

            foreach (['faculty', 'branch'] as $field) {
                if (isset($data[$field]) && $data[$field] !== $account->{$field}?->value) {
                    WorkflowRules::check($role !== UserRole::Company,
                        'Academic details apply to Student and Supervisor accounts.', $field);
                    $account->{$field} = $data[$field];
                }
            }
            WorkflowRules::preserveAcademicAssignments($account);
            if (isset($data['training_session_id']) && (int) $data['training_session_id'] !== $account->training_session_id) {
                WorkflowRules::check($role === UserRole::Student, 'Only Student accounts have a cohort.', 'training_session_id');
                $cohort = TrainingSession::whereKey($data['training_session_id'])->lockForUpdate()->first();
                WorkflowRules::check($cohort && $cohort->status === 'open', 'Select an open cohort for this student.', 'training_session_id');
                WorkflowRules::check(! \App\Models\StudentCohortExpiry::where('student_id', $account->id)
                    ->where('training_session_id', $cohort->id)->exists(),
                    'This Student missed that cohort deadline. Select a future open cohort.', 'training_session_id');
                // Existing applications, placements and assignments keep their recorded cohorts.
                $account->training_session_id = $cohort->id;
                \App\Support\StudentInternshipPeriod::syncProfileDates($account, $cohort);
            }
            if (! $account->isDirty()) {
                return;
            }

            $changedDetails = array_intersect_key($previousDetails, $account->getDirty());
            $emailChanged = $account->isDirty('email');
            $revokeSessions = $account->isDirty(['email', 'role', 'status', 'faculty', 'branch', 'training_session_id']);
            if ($revokeSessions) {
                $account->remember_token = Str::random(60);
            }

            try {
                $account->save();
            } catch (UniqueConstraintViolationException $exception) {
                if (! $emailChanged) {
                    throw $exception;
                }

                throw ValidationException::withMessages(['email' => 'This email address is already registered.']);
            }

            if ($emailChanged) {
                $account->emailCodes()->delete();
                Password::deleteToken($account);
            }
            if ($revokeSessions) {
                $account->sessions()->delete();
            }

            if ($changedDetails !== []) {
                RecordChange::create([
                    'actor_id' => $actor->id,
                    'record_type' => 'account_details',
                    'record_id' => $account->id,
                    'before_values' => $changedDetails,
                    'after_values' => $account->only(array_keys($changedDetails)),
                    'reason' => $data['reason'] ?? null,
                ]);
            }
            if ($previousRole !== $role || $previousStatus !== $status) {
                AccountChange::create([
                    'account_id' => $account->id,
                    'actor_id' => $actor->id,
                    'previous_role' => $previousRole->value,
                    'new_role' => $role->value,
                    'previous_status' => $previousStatus->value,
                    'new_status' => $status->value,
                    'reason' => $data['reason'] ?? '',
                    'created_at' => now(),
                ]);
            }
        }, 3);
    }

    private function hasBusinessRecords(User $account): bool
    {
        return SupervisorAssignment::withoutGlobalScope('current_cohort')->where('supervisor_id', $account->id)->orWhere('student_id', $account->id)->exists()
            || Company::where('user_id', $account->id)->exists()
            || InternshipApplication::where('student_id', $account->id)->exists()
            || InternshipPlacement::where('student_id', $account->id)->orWhere('supervisor_id', $account->id)->exists();
    }
}
