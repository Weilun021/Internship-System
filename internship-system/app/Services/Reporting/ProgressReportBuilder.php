<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\ProgressSubmission;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Services\Internship\RecordAccess;
use App\Support\WorkflowRules;
use Illuminate\Database\Eloquent\Builder;

class ProgressReportBuilder
{
    public function rows(User $user, array $filters): array
    {
        abort_if($user->role === UserRole::Company, 403);
        $placementIds = app(RecordAccess::class)->placements($user)->select('internship_placements.id');
        $requirements = SubmissionRequirement::with(['placement.student', 'submission'])
            ->whereIn('internship_placement_id', $placementIds);
        $unassigned = ProgressSubmission::with('placement.student')->whereNull('submission_requirement_id')
            ->whereIn('internship_placement_id', $placementIds);
        $this->filter($requirements, $filters);
        $this->filter($unassigned, $filters);
        $this->requirementStatus($requirements, $filters['status'] ?? null);
        $status = $filters['status'] ?? null;
        if (in_array($status, ['missing', 'upcoming', 'late', 'on_time', 'not_submitted'], true)) {
            $unassigned->whereRaw('1 = 0');
        } elseif ($status && $status !== 'unscheduled') {
            $unassigned->where('status', $status);
        }
        WorkflowRules::check((clone $requirements)->count() + (clone $unassigned)->count() <= ReportBudget::MAX_RECORDS,
            'Narrow the filters to export at most 5,000 records.');
        $budget = new ReportBudget;
        $requiredRows = $budget->load($requirements->latest());
        $extraRows = $budget->load($unassigned->latest());
        $rows = $requiredRows->map(fn ($requirement) => $this->row(
            $requirement->placement->student->name, $requirement->title, $requirement->kind,
            $requirement->submission, $requirement
        ));

        return $rows->concat($extraRows->map(fn ($submission) => $this->row(
            $submission->placement->student->name, $submission->title, $submission->kind, $submission, null
        )))->values()->all();
    }

    private function filter(Builder $query, array $filters): void
    {
        $query->whereHas('placement', function ($placement) use ($filters): void {
            $placement->when($filters['session'] ?? null, fn ($q, $value) => $q->where('training_session_id', $value))
                ->when($filters['company'] ?? null, fn ($q, $value) => $q->where('company_id', $value));
            foreach (['faculty', 'branch'] as $field) {
                if (! empty($filters[$field])) {
                    $placement->whereHas('student', fn ($student) => $student->where($field, $filters[$field]));
                }
            }
        });
        $query->when($filters['from'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '>=', $value))
            ->when($filters['to'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '<=', $value));
    }

    private function requirementStatus(Builder $query, ?string $status): void
    {
        if (! $status) {
            return;
        }
        if ($status === 'unscheduled') {
            $query->whereRaw('1 = 0');
        } elseif (in_array($status, ['missing', 'upcoming'], true)) {
            $query->where('due_at', $status === 'missing' ? '<' : '>=', now())
                ->whereDoesntHave('submission', fn ($submission) => $submission->whereNotNull('submitted_at'));
        } elseif (in_array($status, ['late', 'on_time'], true)) {
            $query->whereHas('submission', fn ($submission) => $submission->whereColumn(
                'progress_submissions.submitted_at', $status === 'late' ? '>' : '<=', 'submission_requirements.due_at'
            ));
        } elseif ($status === 'not_submitted') {
            $query->whereDoesntHave('submission');
        } else {
            $query->whereHas('submission', fn ($submission) => $submission->where('status', $status));
        }
    }

    private function row(string $student, string $title, string $kind, ?ProgressSubmission $submission, ?SubmissionRequirement $requirement): array
    {
        $timing = 'Not scheduled';
        if ($requirement) {
            $timing = $submission?->submitted_at
                ? ($submission->submitted_at->gt($requirement->due_at) ? 'Late' : 'On time')
                : ($requirement->due_at->isPast() ? 'Missing' : 'Upcoming');
        }

        return [
            'Student' => $student,
            'Title' => $title,
            'Type' => $kind,
            'Week starting' => $requirement?->week_start?->toDateString() ?? $submission?->week_start?->toDateString() ?? '',
            'Deadline (Malaysia)' => $requirement?->due_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') ?? '',
            'Submitted (Malaysia)' => $submission?->submitted_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') ?? '',
            'Schedule status' => $timing,
            'Academic review' => $submission?->status ?? 'Not submitted',
        ];
    }
}
