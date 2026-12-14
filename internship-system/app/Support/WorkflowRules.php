<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\InternshipPlacement;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Validation\ValidationException;
use Illuminate\Database\Capsule\Manager as DB;

class WorkflowRules
{
    public static function check(bool $condition, string $message, string $field = 'workflow'): void
    {
        if (! $condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    public static function writable(?TrainingSession $session): void
    {
        if ($session && DB::transactionLevel() > 0) {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
        }
        self::check($session === null || ! in_array($session->status, ['archived', 'deleted'], true),
            $session?->status === 'deleted' ? 'This internship cohort has been deleted. Its historical records remain available.' : 'This internship session is archived.');
    }

    public static function studentReady(User $student): void
    {
        if ($student->training_session_id === null && \App\Models\StudentCohortExpiry::where('student_id', $student->id)->exists()) {
            self::check(false, 'You missed the cohort placement deadline. Choose a future open cohort in Edit profile before applying or submitting placement documents.', 'profile');
        }
        self::check($student->role === UserRole::Student && $student->faculty !== null
            && $student->branch !== null && $student->training_session_id !== null && PhoneNumber::valid($student->phone_number),
            'Complete your phone number, faculty, branch and cohort in Edit profile first.', 'profile');
        self::check(CandidateProfile::complete($student), 'Complete your required qualifications, skills, CGPA and availability dates before applying.', 'profile');
    }

    public static function matchingFaculty(User $student, User $supervisor): void
    {
        self::check($student->faculty !== null && $student->faculty === $supervisor->faculty,
            'Student and Supervisor must have the same faculty.', 'supervisor_id');
    }

    public static function matchingBranch(User $student, User $supervisor): void
    {
        self::check($student->branch !== null && $student->branch === $supervisor->branch,
            'Student and Supervisor must have the same branch.', 'supervisor_id');
    }

    public static function preserveAcademicAssignments(User $account): void
    {
        $changedFields = array_intersect(['faculty', 'branch'], array_keys($account->getDirty()));
        if ($changedFields === []) {
            return;
        }

        $assignedIds = $account->role === UserRole::Supervisor
            ? $account->supervisorAssignments()->select('student_id')
            : SupervisorAssignment::where('student_id', $account->id)->select('supervisor_id');
        $assignedUsers = User::withTrashed()->whereIn('id', $assignedIds)->orderBy('id')
            ->lockForUpdate()->get(['faculty', 'branch']);

        foreach ($changedFields as $field) {
            $hasMismatch = $assignedUsers->contains(
                fn (User $assigned) => $account->{$field} === null || $account->{$field} !== $assigned->{$field}
            );
            self::check(! $hasMismatch, "Resolve assignments with a different {$field} before saving.", $field);
        }
    }

    public static function active(InternshipPlacement $placement): void
    {
        self::writable($placement->session);
        self::check($placement->lifecycle_status === 'active', 'This action requires an active, confirmed placement.');
    }

    public static function eligible(User $user, UserRole $role): bool
    {
        return $user->role === $role && $user->status === AccountStatus::Active
            && ! $user->trashed();
    }
}
