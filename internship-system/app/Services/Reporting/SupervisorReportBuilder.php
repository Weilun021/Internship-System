<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Models\ProgressSubmission;
use App\Models\SubmissionRequirement;
use App\Models\SubmissionVersion;
use App\Services\Reporting\ReportPresentation as P;
use Illuminate\Support\Collection;

final class SupervisorReportBuilder
{
    public function assigned(StaffReportData $data): array
    {
        $rows = $this->studentRows($data);
        $states = $rows->countBy('Status');

        return P::result('Monitor the students assigned to you.', [
            P::metric('Assigned students', $rows->count()), P::metric('With placement', $rows->where('Status', '!=', 'Without placement')->count()),
            P::metric('Ongoing internships', $states->get('Ongoing', 0)), P::metric('Completed internships', $states->get('Completed', 0), '', 'success'),
            P::metric('Students needing follow-up', $rows->where('Follow-up', '!=', 'None')->count(), '', 'warning'),
        ], [P::chart('Assigned student internship status', $states->all(), '', 'students'),
            P::chart('Students by company', $rows->countBy('Company')->sortDesc()->take(10)->all(), 'Top 10 companies in your assigned population.', 'students')],
            [P::table('Assigned student details', $rows)], ['Matric number uses the saved Student ID. Historical supervised placements remain in your authorised scope.']);
    }

    public function submissions(StaffReportData $data): array
    {
        $placements = $data->placements();
        $ids = $placements->modelKeys();
        $query = SubmissionRequirement::with(['placement.student', 'placement.session', 'submission'])->whereIn('internship_placement_id', $ids);
        $extra = ProgressSubmission::with(['placement.student', 'placement.session'])->whereIn('internship_placement_id', $ids)->whereNull('submission_requirement_id');
        if (! empty($data->filters['kind'])) {
            $query->where('kind', $data->filters['kind']);
            $extra->where('kind', $data->filters['kind']);
        }
        $data->period($query, 'due_at');
        $data->period($extra, 'submitted_at');
        $entries = $data->get($query)->map(fn ($requirement) => ['placement' => $requirement->placement, 'requirement' => $requirement, 'submission' => $requirement->submission]);
        $entries = $entries->concat($data->get($extra)->map(fn ($submission) => ['placement' => $submission->placement, 'requirement' => null, 'submission' => $submission]));
        $entries = $entries->filter(function ($entry) use ($data): bool {
            $state = $entry['submission']?->status ?? ($entry['requirement']?->due_at?->isPast() ? 'missing' : 'upcoming');
            $late = $entry['submission']?->submitted_at && $entry['requirement']?->due_at && $entry['submission']->submitted_at->gt($entry['requirement']->due_at);

            return ($data->filters['status'] ?? '') === 'late' ? $late : $data->accepts($state);
        })->values();
        $rows = $entries->map(fn ($entry) => $this->submissionRow($entry));
        $submissions = $entries->pluck('submission')->filter();
        $versions = $data->get(SubmissionVersion::with(['submission.placement.student', 'reviews.reviewer'])
            ->whereIn('progress_submission_id', $submissions->pluck('id')->all())->orderByDesc('created_at'));
        $history = $versions->map(function ($version): array {
            $review = $version->reviews->sortByDesc('id')->first();

            return ['Student' => $version->submission->placement->student?->name ?? 'Historical student', 'Title' => $version->submission->title,
                'Version' => $version->revision, 'Submitted (Malaysia)' => $version->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a'),
                'Review' => $review ? ucfirst(str_replace('_', ' ', $review->decision)) : 'Awaiting review',
                'Supervisor feedback' => $review?->feedback ?? ''];
        });

        return P::result('Monitor students\' logbooks and reports submitted to you.', [
            P::metric('Reports submitted', $submissions->filter(fn ($submission) => $submission->submitted_at)->count(), 'Current submission records, not repeated versions'),
            P::metric('Approved reports', $submissions->where('status', 'approved')->count(), '', 'success'),
            P::metric('Pending review', $submissions->where('status', 'submitted')->count(), '', 'warning'),
            P::metric('Corrections requested', $submissions->where('status', 'changes_requested')->count(), '', 'warning'),
            P::metric('Late submissions', $rows->where('Timing', 'Late')->count(), '', 'danger'),
            P::metric('Missing submissions', $rows->where('Timing', 'Missing')->count(), '', 'danger'),
        ], [P::chart('Submission review status', $rows->countBy('Review')->all()), P::chart('Submission timing', $rows->countBy('Timing')->all())],
            [P::table('Student report submissions', $rows), P::table('Submission history by student', $history)],
            ['The review workflow requests corrections rather than permanently rejecting academic reports. No rejected decision is fabricated.',
                'Date filters use scheduled deadlines, or submission time for unscheduled work. Late compares the submitted time with the saved deadline. History contains retained submitted versions.']);
    }

    public function evaluations(StaffReportData $data): array
    {
        $entries = $data->placements()->map(function ($placement) use ($data): array {
            $evaluation = $data->evaluation($placement);

            return ['placement' => $placement, 'evaluation' => $evaluation, 'status' => $evaluation?->status ?? 'not_set_up'];
        })->filter(fn ($entry) => $data->accepts($entry['status']))->values();
        $submitted = $entries->filter(fn ($entry) => $entry['status'] === 'submitted' && $entry['evaluation']->score_micros !== null);
        $scores = $submitted->map(fn ($entry) => $entry['evaluation']->score_micros / 1000000);
        $criteria = [];
        $rows = $entries->map(function ($entry) use (&$criteria): array {
            $placement = $entry['placement'];
            $evaluation = $entry['evaluation'];
            $score = $entry['status'] === 'submitted' && $evaluation->score_micros !== null ? $evaluation->score_micros / 1000000 : null;
            if ($entry['status'] === 'submitted') {
                foreach ($evaluation->scheme?->criteria ?? [] as $criterion) {
                    \App\Support\WorkflowRules::check(count($criteria) < ReportBudget::MAX_RECORDS,
                        'Choose a cohort or narrow the filters to show at most 5,000 criterion rows.');
                    $value = $evaluation->scores[$criterion->id] ?? null;
                    $normalised = $this->criterionScore($evaluation, $criterion, $value);
                    $criteria[] = ['Student' => $placement->student?->name ?? 'Historical student', 'Cohort' => $placement->session?->name ?? $placement->training_period, 'Rubric' => $evaluation->scheme->name,
                        'Rubric version' => $evaluation->scheme->publication_number ?? 'Historical', 'Criterion' => $criterion->label,
                        'Response / mark' => is_scalar($value) ? (string) $value : '', 'Maximum mark' => $criterion->maximum_score,
                        'Criterion score (%)' => $normalised === null ? '' : number_format($normalised, 2)];
                }
            }

            return ['Student' => $placement->student?->name ?? 'Historical student', 'Matric number' => $placement->student?->student_id ?? 'Not provided',
                'Company' => $placement->company?->name ?? 'Not provided', 'Cohort' => $placement->session?->name ?? $placement->training_period,
                'Evaluation' => $entry['status'] === 'not_set_up' ? 'Not set up' : ($entry['status'] === 'draft' ? 'Awaiting evaluation' : 'Submitted'),
                'Score (%)' => $score === null ? '' : number_format($score, 2),
                'Rubric' => $evaluation?->scheme?->name ?? 'Not set up', 'Feedback' => $entry['status'] === 'submitted' ? $evaluation->feedback ?? '' : '',
                'Result release' => $placement->result ? ($placement->result->released_at ? 'Released' : 'Finalised, not released') : 'Not finalised'];
        });
        $criterionAverages = collect($criteria)->groupBy(fn ($row) => $row['Cohort'].' · '.$row['Rubric'].' · '.$row['Rubric version'].' · '.$row['Criterion'])
            ->map(fn ($rows) => $rows->where('Criterion score (%)', '!=', '')->avg(fn ($row) => (float) $row['Criterion score (%)']))->filter(fn ($value) => $value !== null);

        return P::result('Monitor student performance using the saved assessment rubrics.', [
            P::metric('Students evaluated', $submitted->pluck('placement.student_id')->unique()->count(), 'At least one submitted assessment'),
            P::metric('Students awaiting evaluation', $entries->where('status', '!=', 'submitted')->pluck('placement.student_id')->unique()->count(), '', 'warning'),
            P::metric('Average evaluation score', $scores->isEmpty() ? 'Not available' : number_format($scores->avg(), 2).'%', 'Submitted assessment scores only'),
            P::metric('Results released', $rows->where('Result release', 'Released')->count(), '', 'success'),
        ], [P::chart('Evaluation completion', $rows->countBy('Evaluation')->all()),
            P::chart('Performance by saved rubric criterion', $criterionAverages->all(), 'Criteria and versions remain separate. Only configured criteria appear.', '%')],
            [P::table('Individual student evaluation scores', $rows), P::table('Rubric criterion breakdown', $criteria)],
            ['Communication, technical skills, teamwork and problem-solving appear only when those criteria exist in the saved rubric. Draft marks are excluded from score totals and averages.']);
    }

    public function completion(StaffReportData $data): array
    {
        $rows = $this->studentRows($data);
        $completed = $rows->where('Status', 'Completed')->count();
        $followUp = $rows->where('Follow-up', '!=', 'None');
        $poorScores = $rows->filter(fn ($row) => $row['Evaluation score (%)'] !== '' && isset($data->filters['benchmark']) && (float) $row['Evaluation score (%)'] < (float) $data->filters['benchmark']);

        return P::result('Identify assigned students who need follow-up and track internship completion.', [
            P::metric('Assigned students', $rows->count()), P::metric('Completed internships', $completed, '', 'success'),
            P::metric('Internship completion rate', P::rate($completed, $rows->count()), 'Students with a completed latest placement / matching assigned students'),
            P::metric('Students with overdue work', $rows->where('Overdue requirements', '>', 0)->count(), '', 'danger'),
            P::metric('Students needing follow-up', $followUp->count(), '', 'warning'),
            P::metric('Below selected score benchmark', isset($data->filters['benchmark']) ? $poorScores->count() : 'Choose a benchmark', 'A report comparison, not an official failure decision'),
        ], [P::chart('Internship completion status', $rows->countBy('Status')->all(), '', 'students'),
            P::chart('Follow-up workload', ['Needs follow-up' => $followUp->count(), 'No current flags' => $rows->count() - $followUp->count()], '', 'students')],
            [P::table('Individual internship progress', $rows), P::table('Students requiring follow-up', $followUp)],
            ['Progress = approved required work / scheduled required work. Not scheduled is shown when there are no requirements.',
                'Low-score follow-up uses only the optional benchmark you select and submitted rubric scores. It does not change marks or record an academic failure.']);
    }

    private function studentRows(StaffReportData $data): Collection
    {
        $latest = $data->placements()->unique('student_id')->keyBy('student_id');

        return $data->students()->map(function ($student) use ($data, $latest): ?array {
            $placement = $latest->get($student->id);
            $reasons = $data->followUp($placement);
            if (! $data->accepts($placement?->lifecycle_status ?? 'unplaced') && !(($data->filters['status'] ?? '') === 'follow_up' && $reasons)) return null;
            $evaluation = $data->evaluation($placement);

            return StaffReportData::studentRow($student, $placement) + ['Required-work progress' => $data->progress($placement)['label'],
                'Overdue requirements' => $data->progress($placement)['overdue'], 'Evaluation score (%)' => $evaluation?->status === 'submitted' && $evaluation->score_micros !== null ? number_format($evaluation->score_micros / 1000000, 2) : '',
                'Follow-up' => implode('; ', $reasons) ?: 'None'];
        })->filter()->values();
    }

    private function criterionScore(mixed $evaluation, mixed $criterion, mixed $value): ?float
    {
        if ($value === null || ! is_scalar($value)) return null;
        if ($evaluation->scheme->scoring_method === 'rubric') {
            $score = $criterion->rating_options[(string) $value] ?? null;

            return is_numeric($score) && $score >= 0 && $score <= 100 ? (float) $score : null;
        }

        return is_numeric($value) && $criterion->maximum_score > 0 && $value >= 0 && $value <= $criterion->maximum_score
            ? round($value / $criterion->maximum_score * 100, 2) : null;
    }

    private function submissionRow(array $entry): array
    {
        $submission = $entry['submission'];
        $requirement = $entry['requirement'];
        $placement = $entry['placement'];
        $timing = ! $requirement ? 'Not scheduled' : ($submission?->submitted_at
            ? ($submission->submitted_at->gt($requirement->due_at) ? 'Late' : 'On time')
            : ($requirement->due_at?->isPast() ? 'Missing' : 'Upcoming'));
        $review = match ($submission?->status) {
            'approved' => 'Approved', 'submitted' => 'Pending review', 'changes_requested' => 'Corrections requested',
            'draft' => 'Draft', default => 'Not submitted',
        };

        return ['Student' => $placement->student?->name ?? 'Historical student', 'Matric number' => $placement->student?->student_id ?? 'Not provided',
            'Cohort' => $placement->session?->name ?? $placement->training_period, 'Title' => $requirement?->title ?? $submission->title,
            'Type' => ucfirst($requirement?->kind ?? $submission->kind), 'Week starting' => $requirement?->week_start?->toDateString() ?? $submission?->week_start?->toDateString() ?? '',
            'Due (Malaysia)' => $requirement?->due_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '',
            'Submitted (Malaysia)' => $submission?->submitted_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a') ?? '',
            'Timing' => $timing, 'Review' => $review];
    }

}
