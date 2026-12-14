<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Models\AssessmentResult;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\ReportAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;

class ReportAssignmentService
{
    public function eligible(User $actor, int $cohort): Builder
    {
        abort_unless($actor->role === UserRole::Supervisor, 403);

        return InternshipPlacement::where('supervisor_id', $actor->id)->where('training_session_id', $cohort)
            ->whereIn('lifecycle_status', ['confirmed', 'active'])
            ->whereHas('session', fn ($query) => $query->whereNotIn('status', ['archived', 'deleted']))
            ->whereDoesntHave('requirements', fn ($query) => $query->where('kind', 'report'))
            ->whereDoesntHave('result');
    }

    public function create(User $actor, array $data): ReportAssignment
    {
        if (array_key_exists('items', $data)) {
            return (new StructuredReportAssignmentService)->create($actor, $data);
        }
        abort_unless($actor->role === UserRole::Supervisor, 403);
        $values = $this->values($data);

        return DB::transaction(function () use ($actor, $data, $values) {
            $cohort = TrainingSession::whereKey($data['training_session_id'])->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($cohort);
            $query = $this->eligible($actor, $cohort->id)->orderBy('id');
            $ids = array_values(array_unique(array_map('intval', $data['placement_ids'] ?? [])));
            if ($data['audience'] === 'selected') {
                WorkflowRules::check(count($ids) > 0, 'Select at least one assigned student.', 'placement_ids');
                $query->whereIn('id', $ids);
            }
            $placements = $query->limit(501)->lockForUpdate()->get();
            WorkflowRules::check($placements->isNotEmpty() && $placements->count() <= 500,
                'Choose between 1 and 500 eligible students.', 'placement_ids');
            WorkflowRules::check($data['audience'] !== 'selected' || $placements->count() === count($ids),
                'The student selection changed or already has report assignments. Refresh the page.', 'placement_ids');
            $assignment = ReportAssignment::create($values + ['supervisor_id' => $actor->id, 'training_session_id' => $cohort->id, 'revision' => 1]);
            foreach ($placements as $placement) {
                $this->assertWritable($actor, $placement);
                // Recheck existing assignments after locking each placement.
                WorkflowRules::check(! $placement->requirements()->where('kind', 'report')->exists(),
                    'A selected student already has report assignments. Refresh the page.', 'placement_ids');
                $placement->requirements()->create($values + ['kind' => 'report', 'report_category' => 'combined',
                    'created_by' => $actor->id, 'report_assignment_id' => $assignment->id]);
                app(UserAlertService::class)->send([$placement->student_id], 'Academic work assigned', 'schedules.show', $placement->id, $actor);
            }

            return $assignment;
        });
    }

    public function update(User $actor, ReportAssignment $assignment, array $data): void
    {
        if ($assignment->report_items !== null) {
            (new StructuredReportAssignmentService)->update($actor, $assignment, $data);
            return;
        }
        abort_unless($actor->role === UserRole::Supervisor && $assignment->supervisor_id === $actor->id, 403);
        $values = $this->values($data, $assignment);
        DB::transaction(function () use ($actor, $assignment, $data, $values): void {
            $assignment = ReportAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($assignment->revision === (int) $data['revision'], 'This assignment changed. Refresh before editing.', 'revision');
            $requirements = $assignment->requirements()->orderBy('internship_placement_id')->get();
            foreach ($requirements as $requirement) {
                $placement = InternshipPlacement::whereKey($requirement->internship_placement_id)->lockForUpdate()->firstOrFail();
                $this->assertWritable($actor, $placement);
            }
            $before = $assignment->only(['title', 'description', 'due_at', 'revision']);
            $assignment->fill($values);
            if (! $assignment->isDirty()) {
                return;
            }
            $assignment->revision++;
            $assignment->save();
            foreach ($requirements as $requirement) {
                $requirement->update($values);
                app(UserAlertService::class)->send([$requirement->placement->student_id], 'Report assignment updated', 'schedules.show', $requirement->internship_placement_id, $actor);
            }
            RecordChange::create(['actor_id' => $actor->id, 'record_type' => 'report_assignment', 'record_id' => $assignment->id,
                'before_values' => $before, 'after_values' => $assignment->only(['title', 'description', 'due_at', 'revision']),
                'reason' => 'Published assignment updated']);
        });
    }

    private function assertWritable(User $actor, InternshipPlacement $placement): void
    {
        Gate::forUser($actor)->authorize('setRequirements', $placement);
        WorkflowRules::writable($placement->session);
        WorkflowRules::check(in_array($placement->lifecycle_status, ['confirmed', 'active'], true), 'This placement is closed.');
        WorkflowRules::check(! AssessmentResult::where('internship_placement_id', $placement->id)->exists(),
            'An affected assessment is already finalised. Its assignment cannot be changed.');
    }

    private function values(array $data, ?ReportAssignment $existing = null): array
    {
        $checked = validator($data, ['title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'], 'due_at' => ['required', 'date_format:Y-m-d']])->validate();
        $due = CarbonImmutable::createFromFormat('!Y-m-d', $checked['due_at'], 'Asia/Kuala_Lumpur')->endOfDay()->utc();
        $unchanged = $existing && $existing->due_at->timezone('Asia/Kuala_Lumpur')->format('Y-m-d') === $checked['due_at'];
        WorkflowRules::check($unchanged || ! $due->isPast(), 'Choose today or a future deadline in Malaysia time.', 'due_at');

        return ['title' => $checked['title'], 'description' => $checked['description'], 'due_at' => $due];
    }
}
