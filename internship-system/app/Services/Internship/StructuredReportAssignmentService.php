<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\ReportAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use App\Validation\Rule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class StructuredReportAssignmentService
{
    public const MAX_PROGRESS_REPORTS = 20;

    public function create(User $supervisor, array $data): ReportAssignment
    {
        abort_unless($supervisor->role === UserRole::Supervisor, 403);
        $values = $this->values($data);
        return DB::transaction(function () use ($supervisor, $data, $values) {
            $cohort = TrainingSession::whereKey($data['training_session_id'])->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($cohort);
            $query = (new ReportAssignmentService)->eligible($supervisor, $cohort->id)->orderBy('id');
            $ids = array_values(array_unique(array_map('intval', $data['placement_ids'] ?? [])));
            WorkflowRules::check(in_array($data['audience'] ?? '', ['all', 'selected'], true), 'Choose the assignment audience.', 'audience');
            if ($data['audience'] === 'selected') {
                WorkflowRules::check($ids !== [], 'Select at least one assigned student.', 'placement_ids');
                $query->whereIn('id', $ids);
            }
            $placements = $query->limit(501)->lockForUpdate()->get();
            WorkflowRules::check($placements->isNotEmpty() && $placements->count() <= 500
                && ($data['audience'] !== 'selected' || $placements->count() === count($ids)),
                'Refresh the eligible student selection before publishing.', 'placement_ids');
            $assignment = ReportAssignment::create($values + ['supervisor_id' => $supervisor->id,
                'training_session_id' => $cohort->id, 'revision' => 1]);
            foreach ($placements as $placement) {
                $this->writable($supervisor, $placement);
                WorkflowRules::check(! $placement->requirements()->where('kind', 'report')->exists(),
                    'A selected student already has report assignments.', 'placement_ids');
                $this->synchronise($assignment, $placement);
                app(UserAlertService::class)->send([$placement->student_id], 'Academic work assigned', 'schedules.show', $placement->id, $supervisor);
            }
            return $assignment;
        }, 3);
    }

    public function update(User $supervisor, ReportAssignment $assignment, array $data): void
    {
        abort_unless($supervisor->role === UserRole::Supervisor && $assignment->supervisor_id === $supervisor->id, 403);
        DB::transaction(function () use ($supervisor, $assignment, $data): void {
            $assignment = ReportAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($assignment->revision === (int) ($data['revision'] ?? 0), 'This assignment changed. Refresh before editing.', 'revision');
            $values = $this->values($data, $assignment);
            $placements = InternshipPlacement::whereIn('id', $assignment->requirements()->select('internship_placement_id'))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($placements as $placement) $this->writable($supervisor, $placement);
            $before = $assignment->only(['title', 'report_items', 'due_at', 'revision']);
            $assignment->fill($values);
            if (! $assignment->isDirty()) return;
            $assignment->revision++;
            $assignment->save();
            foreach ($placements as $placement) {
                $this->synchronise($assignment, $placement);
                app(UserAlertService::class)->send([$placement->student_id], 'Report assignment updated', 'schedules.show', $placement->id, $supervisor);
            }
            RecordChange::create(['actor_id' => $supervisor->id, 'record_type' => 'report_assignment', 'record_id' => $assignment->id,
                'before_values' => $before, 'after_values' => $assignment->only(['title', 'report_items', 'due_at', 'revision']),
                'reason' => 'Published report sections updated']);
        }, 3);
    }

    private function values(array $data, ?ReportAssignment $existing = null): array
    {
        $checked = validator($data, ['title' => ['required', 'string', 'max:160'],
            'items' => ['required', 'array', 'min:2', 'max:21'], 'items.*.key' => ['nullable', 'string', 'max:32'],
            'items.*.report_category' => ['required', Rule::in(['interim', 'final'])],
            'items.*.subtitle' => ['required', 'string', 'max:160'],
            'items.*.instructions' => ['required', 'string', 'max:10000'],
            'items.*.due_at' => ['required', 'date_format:Y-m-d']])->validate();
        $rows = array_values($checked['items']);
        WorkflowRules::check(count(array_filter($rows, fn ($row) => $row['report_category'] === 'final')) === 1,
            'Include exactly one Final report.', 'items');
        WorkflowRules::check(count($rows) - 1 <= self::MAX_PROGRESS_REPORTS, 'Use up to 20 Progress reports.', 'items');
        $previous = collect($existing?->report_items ?? [])->keyBy('key');
        $seen = [];
        $items = [];
        $latest = null;
        foreach ($rows as $index => $row) {
            $key = $row['key'] ?? '';
            WorkflowRules::check($key === '' || $previous->has($key), 'Use report sections from this assignment.', 'items.'.$index.'.key');
            $old = $key !== '' ? $previous->get($key) : null;
            WorkflowRules::check(! $old || $old['report_category'] === $row['report_category'], 'A published report type cannot change.', 'items');
            $key = $key ?: bin2hex(random_bytes(12));
            WorkflowRules::check(! in_array($key, $seen, true), 'Each report section must be distinct.', 'items');
            $seen[] = $key;
            $due = CarbonImmutable::createFromFormat('!Y-m-d', $row['due_at'], 'Asia/Kuala_Lumpur')->endOfDay()->utc();
            WorkflowRules::check(($old['due_at'] ?? null) === $row['due_at'] || ! $due->isPast(),
                'Choose today or a future deadline in Malaysia time.', 'items.'.$index.'.due_at');
            $latest = $latest === null || $due->gt($latest) ? $due : $latest;
            $items[] = ['key' => $key, 'report_category' => $row['report_category'], 'subtitle' => $row['subtitle'],
                'instructions' => $row['instructions'], 'due_at' => $row['due_at']];
        }
        WorkflowRules::check(array_diff($previous->keys()->all(), $seen) === [], 'Published report sections must be retained.', 'items');
        return ['title' => $checked['title'], 'description' => '', 'due_at' => $latest, 'report_items' => $items];
    }

    private function synchronise(ReportAssignment $assignment, InternshipPlacement $placement): void
    {
        foreach ($assignment->report_items as $item) {
            $assignment->requirements()->updateOrCreate(['internship_placement_id' => $placement->id, 'report_item_key' => $item['key']],
                ['created_by' => $assignment->supervisor_id, 'kind' => 'report', 'report_category' => $item['report_category'],
                    'title' => $item['subtitle'], 'description' => $item['instructions'],
                    'due_at' => CarbonImmutable::createFromFormat('!Y-m-d', $item['due_at'], 'Asia/Kuala_Lumpur')->endOfDay()->utc()]);
        }
    }

    private function writable(User $supervisor, InternshipPlacement $placement): void
    {
        Gate::forUser($supervisor)->authorize('setRequirements', $placement);
        WorkflowRules::writable($placement->session);
        WorkflowRules::check(in_array($placement->lifecycle_status, ['confirmed', 'active'], true), 'This placement is closed.');
        WorkflowRules::check(! $placement->result()->exists() && ! $placement->evaluations()->where('status', 'submitted')->exists(),
            'Use Edit evaluation before changing required reports. Finalised evaluations cannot be changed.');
    }
}
