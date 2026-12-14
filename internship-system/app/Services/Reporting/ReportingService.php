<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\AssessmentResult;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipOpportunity;
use App\Models\User;
use App\Services\Internship\RecordAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReportingService
{
    public function rows(User $user, array $filters): array
    {
        if (($filters['type'] ?? null) === 'progress') {
            return ['rows' => app(ProgressReportBuilder::class)->rows($user, $filters), 'type' => 'progress'];
        }
        $access = app(RecordAccess::class);
        $placementIds = $access->placements($user)->select('internship_placements.id');
        $type = $filters['type'] ?? 'placements';
        $query = match ($type) {
            'applications' => $access->applications($user),
            'placements' => $access->placements($user),
            'evaluations' => InternshipEvaluation::with(['placement.student', 'placement.company'])->whereIn('internship_placement_id', $placementIds),
            'opportunities' => InternshipOpportunity::with('company')->whereHas('company', fn ($company) => $company->whereNotNull('user_id')),
        };
        if ($type === 'evaluations') {
            abort_if($user->role === UserRole::Company, 403);
            $query->where('reviewer_type', 'academic');
            if ($user->role !== UserRole::Company) {
                $query->with(['placement.result', 'scheme']);
            }
            if ($user->role === UserRole::Student) {
                $query->whereIn('internship_placement_id', AssessmentResult::whereNotNull('released_at')->select('internship_placement_id'));
            }
        }
        if ($type === 'opportunities') {
            if ($user->role === UserRole::Company) {
                $query->whereHas('company', fn ($q) => $q->where('user_id', $user->id));
            } elseif ($user->role !== UserRole::Admin) {
                $query->available();
            }
        }
        $this->filter($query, $type, $filters);
        $records = (new ReportBudget)->load($query->latest());
        if ($type === 'evaluations') {
            return ['rows' => app(EvaluationReportBuilder::class)->rows($records, $user), 'type' => $type];
        }
        $rows = $records->map(fn ($row) => match ($type) {
            'applications' => $this->applicationRow($row),
            'placements' => ['Student' => $row->student->name, 'Company' => $row->company->name, 'Supervisor' => $row->supervisor->name,
                'Start' => $row->starts_on->toDateString(), 'End' => $row->ends_on->toDateString(), 'Status' => $row->lifecycle_status],
            'opportunities' => ['Company' => $row->company->name, 'Position' => $row->title, 'Location' => $row->location,
                'Allowance (RM)' => $row->allowance, 'Recruitment' => $row->company->recruiting_status, 'Status' => $row->status],
        })->all();

        return ['rows' => $rows, 'type' => $type];
    }

    public function applicationPage(User $user, array $filters): LengthAwarePaginator
    {
        $query = app(RecordAccess::class)->applications($user);
        $this->filter($query, 'applications', $filters);

        return $query->latest('id')->paginate(20)->appends(collect($filters)->except('page')->all())
            ->through($this->applicationRow(...));
    }

    private function applicationRow(InternshipApplication $row): array
    {
        return [
            'Student' => $row->student->name, 'Student ID' => $row->student->student_id,
            'Company' => $row->opportunity->company->name, 'Position' => $row->opportunity->title,
            'Applied' => $row->created_at->toDateString(),
            'Company response' => ucfirst(str_replace('_', ' ', $row->company_response)),
            'Student decision' => ucfirst($row->student_decision),
            'Supervisor decision' => ucfirst(str_replace('_', ' ', $row->academic_decision)),
            'Confirmed' => $row->placement ? 'Yes' : 'No',
        ];
    }

    private function filter(Builder $query, string $type, array $filters): void
    {
        $sessionColumn = $type === 'evaluations' ? null : 'training_session_id';
        if (! empty($filters['session']) && $type !== 'opportunities') {
            if ($sessionColumn) {
                $query->where($sessionColumn, $filters['session']);
            } else {
                $query->whereHas('placement', fn ($q) => $q->where('training_session_id', $filters['session']));
            }
        }
        foreach (['faculty', 'branch'] as $field) {
            if (empty($filters[$field]) || $type === 'opportunities') {
                continue;
            }
            $relation = $type === 'evaluations' ? 'placement.student' : 'student';
            $query->whereHas($relation, fn ($q) => $q->where($field, $filters[$field]));
        }
        if (! empty($filters['company'])) {
            match ($type) {
                'applications' => $query->whereHas('opportunity', fn ($q) => $q->where('company_id', $filters['company'])),
                'evaluations' => $query->whereHas('placement', fn ($q) => $q->where('company_id', $filters['company'])),
                default => $query->where('company_id', $filters['company']),
            };
        }
        if (! empty($filters['status'])) {
            $column = match ($type) {
                'applications' => 'company_response', 'placements' => 'lifecycle_status', default => 'status'
            };
            $query->where($column, $filters['status']);
        }
        $query->when($filters['from'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '>=', $value))
            ->when($filters['to'] ?? null, fn ($q, $value) => $q->whereDate('created_at', '<=', $value));
    }

    public function safeCsvCell(mixed $value): string
    {
        $text = (string) (\App\Support\DateDisplay::value($value) ?? '');

        return preg_match('/\A[\s\x00-\x1f]*[=+@-]/u', $text) ? "'".$text : $text;
    }
}
