<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\InternshipOpportunity;
use App\Models\InternshipPlacement;
use App\Models\InternshipEvaluation;
use App\Models\AssessmentCriterion;
use App\Models\SubmissionRequirement;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Internship\RecordAccess;
use App\Support\WorkflowRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class StaffReportData
{
    public readonly ReportBudget $budget;

    public function __construct(public readonly User $actor, public readonly array $filters, ?ReportBudget $budget = null)
    {
        $this->budget = $budget ?? new ReportBudget;
    }

    public function placements(bool $compareCohorts = false): Collection
    {
        $query = app(RecordAccess::class)->placements($this->actor)->with([
            'student' => fn ($query) => $query->withTrashed(), 'session', 'result',
        ]);
        $this->recordFilters($query, $compareCohorts);
        $records = $this->get($query->orderByDesc('starts_on')->orderByDesc('id'));
        $ids = $records->modelKeys();
        $forms = InternshipEvaluation::whereIn('internship_placement_id', $ids)->where('reviewer_type', 'academic');
        if ($this->actor->role === UserRole::Supervisor) $forms->where('reviewer_id', $this->actor->id);
        WorkflowRules::check(SubmissionRequirement::whereIn('internship_placement_id', $ids)->count() <= 5000 && (clone $forms)->count() <= 5000,
            'Choose a cohort or narrow the filters to show at most 5,000 academic records.');
        WorkflowRules::check(AssessmentCriterion::whereIn('assessment_scheme_id', (clone $forms)->select('assessment_scheme_id'))->count() <= 5000,
            'Choose a cohort to narrow the report rubric versions.');
        foreach ($records->chunk(ReportBudget::BATCH_SIZE) as $batch) {
            $batch->load(['requirements.submission', 'evaluations' => function ($query): void {
                $query->where('reviewer_type', 'academic')->with('scheme.criteria');
                if ($this->actor->role === UserRole::Supervisor) $query->where('reviewer_id', $this->actor->id);
            }]);
            $this->budget->acceptModels($batch->flatMap(fn ($placement) => $placement->requirements->concat($placement->evaluations)));
        }

        return $records;
    }

    public function applications(): Collection
    {
        $query = app(RecordAccess::class)->applications($this->actor)->with(['student' => fn ($query) => $query->withTrashed(), 'session']);
        $this->recordFilters($query, false, true);
        $this->period($query, 'created_at');

        return $this->get($query->latest());
    }

    public function students(): Collection
    {
        $query = User::where('role', UserRole::Student)->with('cohort');
        $assigned = SupervisorAssignment::query();
        if ($this->actor->role === UserRole::Supervisor) {
            $assigned->where('supervisor_id', $this->actor->id);
        } elseif (! empty($this->filters['supervisor'])) {
            $assigned->where('supervisor_id', $this->filters['supervisor']);
        }
        $assigned->when($this->filters['session'] ?? null, fn ($query, $id) => $query->where('training_session_id', $id));
        $placements = $this->placementsQuery();
        if ($this->actor->role === UserRole::Supervisor || ! empty($this->filters['supervisor'])) {
            $query->where(fn ($query) => $query->whereIn('id', (clone $assigned)->select('student_id'))
                ->orWhereIn('id', (clone $placements)->select('student_id')));
        }
        if (! empty($this->filters['session'])) {
            $id = $this->filters['session'];
            $query->where(fn ($query) => $query->where('training_session_id', $id)
                ->orWhereIn('id', (clone $placements)->select('student_id'))
                ->orWhereIn('id', (clone $assigned)->select('student_id'))
                ->when($this->actor->role === UserRole::Admin, fn ($history) => $history->orWhereIn('id',
                    \App\Models\StudentCohortExpiry::where('training_session_id', $id)->select('student_id'))));
        }
        if (! empty($this->filters['company'])) {
            $query->whereIn('id', (clone $placements)->select('student_id'));
        }
        $query->when($this->filters['faculty'] ?? null, fn ($query, $faculty) => $query->where('faculty', $faculty));
        $this->studentSearch($query);

        return $this->get($query->orderBy('name'));
    }

    public function assignments(): Collection
    {
        $query = SupervisorAssignment::with(['student', 'supervisor', 'session']);
        $query->whereIn('student_id', $this->students()->modelKeys())
            ->when($this->filters['session'] ?? null, fn ($query, $id) => $query->where('training_session_id', $id));
        if ($this->actor->role === UserRole::Supervisor) {
            $query->where('supervisor_id', $this->actor->id);
        } else {
            $query->when($this->filters['supervisor'] ?? null, fn ($query, $id) => $query->where('supervisor_id', $id));
        }

        return $this->get($query);
    }

    public function companies(): Collection
    {
        abort_unless($this->actor->role === UserRole::Admin, 403);
        $query = Company::with('contact')->whereHas('contact')->when($this->filters['company'] ?? null, fn ($query, $id) => $query->whereKey($id));
        if (! empty($this->filters['q'])) {
            $query->where('name', 'like', '%'.$this->filters['q'].'%');
        }

        return $this->get($query->orderBy('name'));
    }

    public function opportunities(): Collection
    {
        abort_unless($this->actor->role === UserRole::Admin, 403);

        return $this->get(InternshipOpportunity::with('company')->whereIn('company_id', $this->companies()->modelKeys()));
    }

    public function placementsQuery(): Builder
    {
        $query = app(RecordAccess::class)->placements($this->actor)->setEagerLoads([]);
        $this->recordFilters($query);

        return $query;
    }

    public function period(Builder $query, string $column): void
    {
        if (! empty($this->filters['from'])) {
            $query->where($column, '>=', CarbonImmutable::parse($this->filters['from'], 'Asia/Kuala_Lumpur')->startOfDay()->utc());
        }
        if (! empty($this->filters['to'])) {
            $query->where($column, '<', CarbonImmutable::parse($this->filters['to'], 'Asia/Kuala_Lumpur')->startOfDay()->addDay()->utc());
        }
    }

    public function get(Builder $query): Collection
    {
        return $this->budget->load($query);
    }

    public function accepts(string $status): bool
    {
        return empty($this->filters['status']) || $this->filters['status'] === $status;
    }

    public function progress(?InternshipPlacement $placement): array
    {
        if (! $placement) {
            return ['total' => 0, 'approved' => 0, 'overdue' => 0, 'percent' => null, 'label' => 'No placement'];
        }
        $requirements = $placement->requirements;
        $approved = $requirements->filter(fn ($requirement) => $requirement->submission?->status === 'approved')->count();
        $overdue = $requirements->filter(fn ($requirement) => $requirement->due_at?->isPast() && ! $requirement->submission?->submitted_at)->count();
        $percent = ReportPresentation::percent($approved, $requirements->count());

        return ['total' => $requirements->count(), 'approved' => $approved, 'overdue' => $overdue, 'percent' => $percent,
            'label' => $percent === null ? 'Not scheduled' : number_format($percent, 1).'% ('.$approved.'/'.$requirements->count().' approved)'];
    }

    public function evaluation(?InternshipPlacement $placement): mixed
    {
        return $placement?->evaluations->when($this->actor->role === UserRole::Supervisor,
            fn ($forms) => $forms->where('reviewer_id', $this->actor->id))->sortByDesc('id')->first();
    }

    public function followUp(?InternshipPlacement $placement): array
    {
        if (! $placement) {
            return ['No placement'];
        }
        $reasons = [];
        $progress = $this->progress($placement);
        if ($progress['overdue']) $reasons[] = $progress['overdue'].' overdue requirement(s)';
        if ($placement->requirements->contains(fn ($requirement) => $requirement->submission?->status === 'changes_requested')) $reasons[] = 'Corrections requested';
        $evaluation = $this->evaluation($placement);
        if ($evaluation?->status !== 'submitted') $reasons[] = $evaluation ? 'Evaluation pending' : 'Evaluation not set up';
        if ($placement->lifecycle_status !== 'completed' && $placement->ends_on?->lt(today('Asia/Kuala_Lumpur'))) $reasons[] = 'Period ended; completion outstanding';
        if ($evaluation?->status === 'submitted' && $evaluation->score_micros !== null && isset($this->filters['benchmark'])
            && $evaluation->score_micros / 1000000 < (float) $this->filters['benchmark']) $reasons[] = 'Below selected score benchmark';

        return $reasons;
    }

    public static function studentRow(User $student, ?InternshipPlacement $placement): array
    {
        return ['Student' => $student->name, 'Matric number' => $student->student_id ?? 'Not provided',
            'Company' => $placement?->company?->name ?? 'Not placed', 'Cohort' => $placement?->session?->name ?? $student->cohort?->name ?? 'Not provided',
            'Start' => $placement?->starts_on?->toDateString() ?? '', 'End' => $placement?->ends_on?->toDateString() ?? '',
            'Status' => self::stateLabel($placement?->lifecycle_status ?? 'unplaced')];
    }

    public static function stateLabel(string $status): string
    {
        return ['active' => 'Ongoing', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'terminated' => 'Ended early', 'unplaced' => 'Without placement'][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    private function recordFilters(Builder $query, bool $compareCohorts = false, bool $application = false): void
    {
        if (! $compareCohorts) $query->when($this->filters['session'] ?? null, fn ($query, $id) => $query->where('training_session_id', $id));
        $query->when($this->filters['supervisor'] ?? null, fn ($query, $id) => $query->where('supervisor_id', $id));
        $query->when($this->filters['faculty'] ?? null, fn ($query, $faculty) => $query->whereHas('student', fn ($student) => $student->where('faculty', $faculty)));
        if (! empty($this->filters['company'])) {
            $application ? $query->whereHas('opportunity', fn ($vacancy) => $vacancy->where('company_id', $this->filters['company']))
                : $query->where('company_id', $this->filters['company']);
        }
        if (! empty($this->filters['q'])) {
            $query->whereHas('student', fn ($student) => $this->studentSearch($student));
        }
    }

    private function studentSearch(Builder $query): void
    {
        if (! empty($this->filters['q'])) {
            $query->where(fn ($query) => $query->where('name', 'like', '%'.$this->filters['q'].'%')->orWhere('student_id', 'like', '%'.$this->filters['q'].'%'));
        }
    }
}
