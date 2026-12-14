<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\SupervisorAssignment;
use App\Models\SupervisorCapacity;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

class SessionManagementService
{
    public function create(User $admin, array $data): TrainingSession
    {
        abort_unless($admin->role === UserRole::Admin, 403);

        return DB::transaction(function () use ($data): TrainingSession {
            $data = \App\Validation\Validator::make($data,
                \App\Http\Requests\Internship\SessionActionRequest::creationRules(), [
                    'starts_on.after' => 'Choose a cohort start date after today in Malaysia time.',
                    'name.unique' => 'This cohort name is already in use.',
                ])->validate();
            unset($data['application_deadline']);
            return TrainingSession::create($data);
        });
    }

    public function assign(User $admin, TrainingSession $session, array $data): SupervisorAssignment
    {
        return $this->assignMany($admin, $session, $data)[0];
    }

    public function assignMany(User $admin, TrainingSession $session, array $data): array
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        $ids = array_map('intval', $data['student_ids'] ?? [$data['student_id']]);
        foreach (User::whereKey($ids)->get() as $student) {
            app(CohortEligibilityService::class)->refreshStudent($student);
        }

        return DB::transaction(function () use ($admin, $session, $data, $ids): array {
            $students = User::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($session);
            $supervisor = User::whereKey($data['supervisor_id'])->lockForUpdate()->first();
            WorkflowRules::check($supervisor && WorkflowRules::eligible($supervisor, UserRole::Supervisor),
                'Choose an active Supervisor.', 'supervisor_id');
            WorkflowRules::check($students->count() === count($ids), 'Select eligible Students.', 'student_id');
            foreach ($students as $student) {
                WorkflowRules::check(WorkflowRules::eligible($student, UserRole::Student), 'Choose active Students.', 'student_id');
                WorkflowRules::matchingFaculty($student, $supervisor);
                WorkflowRules::matchingBranch($student, $supervisor);
                WorkflowRules::check((int) $student->training_session_id === $session->id, 'Select Students from this cohort.', 'student_id');
            }

            $assigned = $supervisor->supervisorAssignments()->where('training_session_id', $session->id);
            $newCount = count($ids) - (clone $assigned)->whereIn('student_id', $ids)->count();
            $capacity = $supervisor->supervisorCapacities()->where('training_session_id', $session->id)->value('capacity')
                ?? SupervisorCapacity::DEFAULT_CAPACITY;
            WorkflowRules::check($newCount === 0 || $assigned->count() + $newCount <= $capacity,
                "This selection exceeds the Supervisor's limit of {$capacity} Students for this cohort.", 'supervisor_id');

            $assignments = [];
            foreach ($students as $student) {
                $assignments[] = $this->applyAssignment($admin, $session, $student, $supervisor, $data['reason'] ?? null);
            }

            return $assignments;
        }, 3);
    }

    private function applyAssignment(User $admin, TrainingSession $session, User $student, User $supervisor, ?string $reason): SupervisorAssignment
    {
        $assignment = SupervisorAssignment::firstOrNew(['training_session_id' => $session->id, 'student_id' => $student->id]);
        if ($assignment->exists && $assignment->supervisor_id === $supervisor->id) {
            return $assignment;
        }
        $previous = $assignment->only(['supervisor_id', 'assigned_by']);
        $changed = $assignment->exists && $assignment->supervisor_id !== $supervisor->id;
        WorkflowRules::check(! $changed || filled($reason), 'Give a reason for changing the assigned Supervisor.', 'reason');
        $assignment->fill(['supervisor_id' => $supervisor->id, 'assigned_by' => $admin->id, 'reason' => $reason])->save();
        RecordChange::create(['actor_id' => $admin->id, 'record_type' => 'supervisor_assignment',
            'record_id' => $assignment->id, 'before_values' => $previous,
            'after_values' => $assignment->only(['supervisor_id', 'assigned_by']), 'reason' => $reason]);
        if ($changed) {
            InternshipApplication::where('training_session_id', $session->id)->where('student_id', $student->id)
                ->whereDoesntHave('placement')->update(['supervisor_id' => $supervisor->id,
                    'academic_decision' => 'pending', 'academic_reviewed_by' => null, 'academic_reviewed_at' => null]);
        } else {
            InternshipApplication::where('training_session_id', $session->id)->where('student_id', $student->id)
                ->whereNull('supervisor_id')->update(['supervisor_id' => $supervisor->id]);
        }
        foreach (InternshipPlacement::where('training_session_id', $session->id)->where('student_id', $student->id)
            ->whereNotIn('lifecycle_status', ['completed', 'terminated'])->lockForUpdate()->get() as $placement) {
            if ($placement->supervisor_id !== $supervisor->id) {
                WorkflowRules::check(! $placement->evaluations()->where('status', 'submitted')->exists(),
                    'Finalised evaluator assignments require an assessment correction before reassignment.');
                $placement->update(['supervisor_id' => $supervisor->id]);
                $placement->evaluations()->where('reviewer_type', 'academic')->update(['reviewer_id' => $supervisor->id]);
                WorkflowEvent::create(['actor_id' => $admin->id, 'internship_placement_id' => $placement->id,
                    'action' => 'supervisor_reassigned', 'created_at' => now()]);
            }
        }
        app(UserAlertService::class)->send([$student->id], 'Supervisor assignment updated', 'students.index');
        app(UserAlertService::class)->send([$supervisor->id], 'Supervisor assignment updated', 'students.index', $student->id, $admin);

        return $assignment;
    }

    public function archive(User $admin, TrainingSession $session): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $session): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($session->status !== 'deleted', 'Restore this cohort before archiving it.');
            WorkflowRules::check(! $session->placements()->whereNotIn('lifecycle_status', ['completed', 'terminated'])->exists(),
                'Complete active placements before archiving this session.');
            $this->recordStatus($admin, $session, 'archived', now(), 'Cohort archived');
        });
    }

    public function unarchive(User $admin, TrainingSession $session): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $session): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($session->status === 'archived', 'Only an archived cohort can be unarchived.');
            $this->recordStatus($admin, $session, 'open', null, 'Cohort unarchived');
        });
    }

    public function remove(User $admin, TrainingSession $session): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $session): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($session->status !== 'deleted', 'This cohort is already deleted.');
            WorkflowRules::check(! $session->placements()->whereNotIn('lifecycle_status', ['completed', 'terminated'])->exists(),
                'Complete active placements before deleting this cohort.');
            $this->recordStatus($admin, $session, 'deleted', $session->archived_at ?? now(), 'Cohort soft deleted');
        });
    }

    public function restore(User $admin, TrainingSession $session): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $session): void {
            $session = TrainingSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($session->status === 'deleted', 'Only a deleted cohort can be restored.');
            $deletion = RecordChange::where('record_type', 'training_session')->where('record_id', $session->id)
                ->where('reason', 'Cohort soft deleted')->latest('id')->first();
            $status = $deletion?->before_values['status'] ?? 'archived';
            $status = in_array($status, ['open', 'archived'], true) ? $status : 'archived';
            $this->recordStatus($admin, $session, $status, $status === 'archived' ? $session->archived_at : null, 'Cohort restored');
        });
    }

    private function recordStatus(User $admin, TrainingSession $session, string $status, mixed $archivedAt, string $reason): void
    {
        $before = $session->only(['status', 'archived_at']);
        $session->update(['status' => $status, 'archived_at' => $archivedAt]);
        RecordChange::create(['actor_id' => $admin->id, 'record_type' => 'training_session', 'record_id' => $session->id,
            'before_values' => $before, 'after_values' => $session->only(['status', 'archived_at']), 'reason' => $reason]);
    }
}
