<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Models\AssessmentResult;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\SubmissionTemplate;
use App\Models\User;
use App\Models\ProgressReport;
use App\Models\WorkflowEvent;
use App\Patterns\Placement\PlacementContext;
use App\Support\WorkflowRules;
use App\Validation\ValidationException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

class PlacementWorkflow
{
    public function startAllEligible(User $actor): int
    {
        Gate::forUser($actor)->authorize('startAll', InternshipPlacement::class);
        $today = now('Asia/Kuala_Lumpur')->toDateString();
        $started = 0;

        InternshipPlacement::where('lifecycle_status', 'confirmed')
            ->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)
            ->where(fn ($query) => $query->whereNull('training_session_id')
                ->orWhereHas('session', fn ($sessions) => $sessions->whereNotIn('status', ['archived', 'deleted'])))
            ->chunkById(100, function ($placements) use ($actor, &$started): void {
                foreach ($placements as $placement) {
                    try {
                        $this->transition($actor, $placement, ['action' => 'activate']);
                        $started++;
                    } catch (ValidationException) {
                        // Skip records whose dates, cohort or status changed during the batch.
                        continue;
                    }
                }
            });

        return $started;
    }

    public function transition(User $actor, InternshipPlacement $placement, array $data): void
    {
        Gate::forUser($actor)->authorize('manage', $placement);
        DB::transaction(function () use ($placement, $data, $actor): void {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            $context = new PlacementContext($placement);
            WorkflowRules::writable($placement->session);
            if ($data['action'] === 'activate') {
                $context->activate();
            } elseif ($data['action'] === 'terminate') {
                $before = $placement->only(['lifecycle_status']);
                $context->terminate();
                RecordChange::create(['actor_id' => $actor->id, 'record_type' => 'placement',
                    'record_id' => $placement->id, 'before_values' => $before, 'after_values' => $placement->only(['lifecycle_status']), 'reason' => $data['reason']]);
            } else {
                if (! AssessmentResult::where('internship_placement_id', $placement->id)->whereNotNull('released_at')->exists()) {
                    throw ValidationException::withMessages(['placement' => 'Admin must release the finalised assessment result before completing this placement.']);
                }
                if ($placement->submissions()->where('kind', 'report')->whereIn('status', ['submitted', 'changes_requested'])->exists()) {
                    throw ValidationException::withMessages(['placement' => 'Finish outstanding reviews and corrections before completing the placement.']);
                }
                if ($placement->requirements()->where('kind', 'report')->whereDoesntHave('submission', fn ($query) => $query->where('status', 'approved'))->exists()) {
                    throw ValidationException::withMessages(['placement' => 'Approve all required submissions before completing this placement.']);
                }
                $context->complete();
            }
            WorkflowEvent::create([
                'actor_id' => $actor->id, 'internship_placement_id' => $placement->id,
                'action' => 'placement_'.$placement->lifecycle_status, 'created_at' => now(),
            ]);
        });

    }

    public function requirement(User $actor, InternshipPlacement $placement, array $data): void
    {
        Gate::forUser($actor)->authorize('setRequirements', $placement);
        DB::transaction(function () use ($actor, $placement, $data): void {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('setRequirements', $placement);
            WorkflowRules::check(! AssessmentResult::where('internship_placement_id', $placement->id)->exists(), 'Finalised results and their academic requirements cannot be changed.');
            WorkflowRules::writable($placement->session);
            if (in_array($placement->lifecycle_status, ['completed', 'terminated'], true)) {
                throw ValidationException::withMessages(['placement' => 'Completed placements cannot receive new requirements.']);
            }
            WorkflowRules::check(($data['kind'] ?? null) === 'report'
                && in_array($data['report_category'] ?? '', ['interim', 'final'], true),
                'Choose Progress report or Final report.', 'report_category');
            WorkflowRules::check(! $placement->requirements()->where('kind', 'report')
                ->where('report_category', $data['report_category'])->exists(),
                'A deadline already exists for this report.', 'report_category');
            WorkflowRules::check(! $placement->requirements()->where('kind', 'report')->where('report_category', 'combined')->exists(),
                'This placement already uses a combined report assignment.', 'report_category');
            $dueAt = CarbonImmutable::parse($data['due_at'], 'Asia/Kuala_Lumpur')->endOfDay()->utc();
            if ($data['submission_template_id'] ?? null) {
                $template = SubmissionTemplate::findOrFail($data['submission_template_id']);
                WorkflowRules::check($template->training_session_id === $placement->training_session_id && $template->kind === $data['kind'], 'Choose a matching template for this internship session.');
            }
            if ($dueAt->isPast()) {
                throw ValidationException::withMessages(['due_at' => 'Choose a future deadline in Malaysia time.']);
            }
            $placement->requirements()->create([
                'created_by' => $actor->id, 'kind' => 'report', 'report_category' => $data['report_category'],
                'title' => $data['title'] ?? ProgressReport::CATEGORIES[$data['report_category']],
                'submission_template_id' => $data['submission_template_id'] ?? null,
                'week_start' => null, 'due_at' => $dueAt,
            ]);
            app(\App\Services\Notifications\UserAlertService::class)->send([$placement->student_id],
                'Academic work assigned', 'schedules.show', $placement->id, $actor);
        });

    }
}
