<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Models\InternshipApplication;
use Illuminate\Support\Collection;
use App\Services\Reporting\ReportPresentation as P;

final class AdminReportBuilder
{
    public function overview(StaffReportData $data): array
    {
        $placements = $data->placements();
        $latest = $placements->unique('student_id')->keyBy('student_id');
        $students = $data->students()->filter(function ($student) use ($latest, $data): bool {
            $placement = $latest->get($student->id);

            return $data->accepts('follow_up') && ($data->filters['status'] ?? '') === 'follow_up'
                ? count($data->followUp($placement)) > 0 : $data->accepts($placement?->lifecycle_status ?? 'unplaced');
        });
        $placements = $placements->whereIn('student_id', $students->modelKeys());
        $placed = $placements->whereIn('lifecycle_status', ['confirmed', 'active', 'completed'])->pluck('student_id')->unique()->count();
        $rows = $students->map(fn ($student) => StaffReportData::studentRow($student, $latest->get($student->id)));

        return P::result('Monitor the overall internship programme.', [
            P::metric('Registered students', $students->count(), 'Student accounts, including inactive accounts'),
            P::metric('Students placed', $placed, 'Distinct students with confirmed, ongoing or completed placements', 'success'),
            P::metric('Ongoing internships', $placements->where('lifecycle_status', 'active')->count()),
            P::metric('Completed internships', $placements->where('lifecycle_status', 'completed')->count(), '', 'success'),
            P::metric('Without placement', $students->count() - $placed, '', 'warning'),
        ], [P::chart('Internship status distribution', $this->states($placements), 'Counts placement records; students can have retained replacement history.'),
            P::chart('Placement coverage', ['Placed' => $placed, 'Without placement' => $students->count() - $placed], 'Distinct students in the selected population.', 'students')],
            [P::table('Student internship overview', $rows, 'Latest placement shown for each student. Cohort membership includes saved and historical assignment/placement records.')]);
    }

    public function applications(StaffReportData $data): array
    {
        $applications = $data->applications()->filter(fn ($application) => $application->offer_source !== 'external')
            ->filter(fn ($application) => $data->accepts($this->applicationState($application)));
        $states = $applications->countBy(fn ($application) => $this->applicationState($application));
        $accepted = $states->get('accepted', 0);
        $rows = $applications->map(fn ($application) => ['Student' => $application->student?->name ?? 'Historical student',
            'Matric number' => $application->student?->student_id ?? 'Not provided', 'Company' => $application->opportunity->company->name,
            'Position' => $application->candidate_snapshot['opportunity']['title'] ?? $application->opportunity->title, 'Cohort' => $application->session?->name ?? 'Not provided',
            'Applied (Malaysia)' => $application->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a'),
            'Status' => StaffReportCatalogue::statuses('student_applications')[$this->applicationState($application)]]);

        return P::result('Monitor student internship applications.', [
            P::metric('Total applications', $applications->count()), P::metric('Pending applications', $states->get('pending', 0), 'New, under review, shortlisted or interviewing', 'warning'),
            P::metric('Accepted applications', $accepted, 'Company offered and student accepted', 'success'),
            P::metric('Rejected applications', $states->get('rejected', 0), '', 'danger'), P::metric('Withdrawn applications', $states->get('withdrawn', 0)),
            P::metric('Application success rate', P::rate($accepted, $applications->count()), 'Student-accepted offers / all matching platform applications'),
        ], [P::chart('Application status distribution', $states->mapWithKeys(fn ($value, $state) => [StaffReportCatalogue::statuses('student_applications')[$state] => $value])->all()),
            P::chart('Most popular internship positions', $applications->countBy(fn ($application) => $application->candidate_snapshot['opportunity']['title'] ?? $application->opportunity->title)->sortDesc()->take(10)->all(), 'Top 10 advertised positions by application count.', 'applications')],
            [P::table('Student applications', $rows)], ['External placement requests are excluded from platform application statistics. Withdrawn counts preserve historical withdrawals; no new withdrawal action is added.']);
    }

    public function companies(StaffReportData $data): array
    {
        $companies = $data->companies()->filter(fn ($company) => $data->accepts($company->verification_status));
        $ids = $companies->modelKeys();
        $records = new StaffReportData($data->actor, array_diff_key($data->filters, ['q' => true, 'status' => true]), $data->budget);
        $placements = $records->placements()->whereIn('company_id', $ids);
        $applications = $records->applications()->filter(fn ($application) => $application->offer_source !== 'external' && in_array($application->opportunity->company_id, $ids, true));
        $opportunities = $data->opportunities()->whereIn('company_id', $ids);
        $availableIds = \App\Models\InternshipOpportunity::available()->whereIn('id', $opportunities->modelKeys())->pluck('id')->all();
        $placed = $placements->whereIn('lifecycle_status', ['confirmed', 'active', 'completed']);
        $rows = $companies->map(fn ($company) => ['Company' => $company->name, 'Verification' => ucfirst(str_replace('_', ' ', $company->verification_status)),
            'Vacancies posted' => $opportunities->where('company_id', $company->id)->count(),
            'Available vacancies' => $opportunities->where('company_id', $company->id)->whereIn('id', $availableIds)->count(),
            'Applications' => $applications->filter(fn ($application) => $application->opportunity->company_id === $company->id)->count(),
            'Students hired' => $placed->where('company_id', $company->id)->pluck('student_id')->unique()->count()]);
        $studentRows = $placed->map(fn ($placement) => ['Student' => $placement->student?->name ?? 'Historical student',
            'Matric number' => $placement->student?->student_id ?? 'Not provided', 'Company' => $placement->company?->name ?? 'Not provided',
            'Cohort' => $placement->session?->name ?? $placement->training_period, 'Start' => $placement->starts_on->toDateString(),
            'End' => $placement->ends_on->toDateString(), 'Status' => StaffReportData::stateLabel($placement->lifecycle_status)]);

        return P::result('Monitor company participation and student placements.', [
            P::metric('Registered companies', $companies->count(), 'Portal businesses with a registered account'),
            P::metric('Available internship positions', count($availableIds), 'Available vacancy postings, not an unspecified hiring headcount'),
            P::metric('Students hired', $placed->pluck('student_id')->unique()->count(), 'Distinct students with confirmed, ongoing or completed placements', 'success'),
            P::metric('Participating companies', $placed->pluck('company_id')->unique()->count(), 'Companies with a placement in the selected cohort'),
        ], [P::chart('Most popular companies', $rows->sortByDesc('Applications')->take(10)->pluck('Applications', 'Company')->all(), 'Top 10 by platform application count.', 'applications'),
            P::chart('Companies offering the most positions', $rows->sortByDesc('Vacancies posted')->take(10)->pluck('Vacancies posted', 'Company')->all(), 'All posted vacancies, including retained closed postings.', 'vacancies'),
            P::chart('Students hired by company', $rows->sortByDesc('Students hired')->take(10)->pluck('Students hired', 'Company')->all(), 'Confirmed, active or completed placements at registered portal Companies. External placements are excluded.', 'students')],
            [P::table('Company participation', $rows), P::table('Students placed by company', $studentRows)],
            ['Registered companies and vacancies are independent of cohorts. Cohort filters apply to applications and placements. External businesses without portal accounts are excluded from this participation report.']);
    }

    public function supervision(StaffReportData $data): array
    {
        $placements = $data->placements();
        $latest = $placements->unique('student_id')->keyBy('student_id');
        $assignments = $data->assignments()->sortByDesc('id')->groupBy('student_id');
        $rows = $data->students()->map(function ($student) use ($data, $latest, $assignments): ?array {
            $placement = $latest->get($student->id);
            $state = $placement?->lifecycle_status ?? 'unplaced';
            $reasons = $data->followUp($placement);
            if (! $data->accepts($state) && !(($data->filters['status'] ?? '') === 'follow_up' && $reasons)) return null;
            $assignment = $assignments->get($student->id)?->firstWhere('training_session_id', $placement?->training_session_id ?? $student->training_session_id);
            $evaluation = $data->evaluation($placement);

            return StaffReportData::studentRow($student, $placement) + ['Supervisor' => $placement?->supervisor?->name ?? $assignment?->supervisor?->name ?? 'Unassigned',
                'Supervisor email' => $placement?->supervisor?->email ?? $assignment?->supervisor?->email ?? '',
                'Faculty' => $student->faculty?->label() ?? 'Not provided', 'Required work' => $data->progress($placement)['label'],
                'Overdue requirements' => $data->progress($placement)['overdue'], 'Evaluation' => ! $placement ? 'No placement' : ($evaluation?->status === 'submitted' ? 'Submitted' : 'Pending'),
                'Follow-up' => implode('; ', $reasons) ?: 'None'];
        })->filter()->values();
        $workload = $rows->countBy(fn ($row) => $row['Supervisor'].($row['Supervisor email'] ? ' ('.$row['Supervisor email'].')' : ''))->sortDesc();
        $faculties = $rows->countBy('Faculty')->sortDesc();

        return P::result('Monitor student progress and Supervisor workload.', [
            P::metric('Students', $rows->count()), P::metric('Supervisors with students', $workload->except('Unassigned')->count()),
            P::metric('Students with overdue work', $rows->where('Overdue requirements', '>', 0)->count(), '', 'warning'),
            P::metric('Students awaiting evaluation', $rows->where('Evaluation', 'Pending')->count(), '', 'warning'),
            P::metric('Completed internships', $rows->where('Status', 'Completed')->count(), '', 'success'),
            P::metric('Overall internship completion', P::rate($rows->where('Status', 'Completed')->count(), $rows->count()), 'Students with a completed latest placement / matching students'),
        ], [P::chart('Students grouped by Supervisor', $workload->take(10)->all(), 'Top 10 workloads. Each student uses the displayed current/latest assignment; email distinguishes namesakes.', 'students'),
            P::chart('Students grouped by Faculty', $faculties->all(), 'Programme is not collected. Saved Faculty is used without inferring a programme.', 'students')],
            [P::table('Student supervision and progress', $rows)], ['Required-work progress = approved scheduled requirements / all scheduled requirements. It is separate from the recorded internship lifecycle status.']);
    }

    public function performance(StaffReportData $data): array
    {
        $placements = $data->placements()->filter(fn ($placement) => $data->accepts($placement->lifecycle_status)
            || (($data->filters['status'] ?? '') === 'follow_up' && $data->followUp($placement)));
        $completed = $placements->where('lifecycle_status', 'completed')->count();
        $scores = $placements->filter(fn ($placement) => $placement->result !== null)->map(fn ($placement) => $placement->result->score_hundredths / 100);
        $rows = $placements->map(fn ($placement) => [
            'Student' => $placement->student?->name ?? 'Historical student', 'Matric number' => $placement->student?->student_id ?? 'Not provided',
            'Company' => $placement->company?->name ?? 'Not provided', 'Cohort' => $placement->session?->name ?? $placement->training_period,
            'Status' => StaffReportData::stateLabel($placement->lifecycle_status), 'Overall score (%)' => $placement->result ? number_format($placement->result->score_hundredths / 100, 2) : '',
            'Result release' => $placement->result ? ($placement->result->released_at ? 'Released' : 'Finalised, not released') : 'Not finalised',
            'Completion progress' => $data->progress($placement)['label'],
        ]);
        $comparisons = $data->placements(true)->groupBy('training_session_id')->map(function ($group) use ($data): array {
            $first = $group->first();
            $results = $group->filter(fn ($placement) => $placement->result)->map(fn ($placement) => $placement->result->score_hundredths / 100);

            return ['Cohort' => $first->session?->name ?? $first->training_period, 'Period starts' => $first->session?->starts_on?->toDateString() ?? '',
                'Placements' => $group->count(), 'Completed' => $group->where('lifecycle_status', 'completed')->count(),
                'Completion rate' => P::rate($group->where('lifecycle_status', 'completed')->count(), $group->count()),
                'Average score (%)' => $results->isEmpty() ? '' : number_format($results->avg(), 2)];
        })->sortBy('Period starts')->values();

        return P::result('Evaluate internship completion and recorded academic outcomes.', [
            P::metric('Completed internships', $completed, '', 'success'), P::metric('Internship completion rate', P::rate($completed, $placements->count()), 'Completed / all matching placement records'),
            P::metric('Average evaluation score', $scores->isEmpty() ? 'Not available' : number_format($scores->avg(), 2).'%', 'Finalised results only; missing results are excluded'),
            P::metric('Ended early', $placements->where('lifecycle_status', 'terminated')->count(), 'Not an academic failure decision', 'danger'),
            P::metric('Not completed', $placements->where('lifecycle_status', '!=', 'completed')->count(), 'Includes ongoing and confirmed placements'),
            P::metric('Released results', $placements->filter(fn ($placement) => $placement->result?->released_at)->count()),
            P::metric('Academic failures', 'Pass mark not configured', 'Rubric marks do not establish an official pass threshold'),
        ], [P::chart('Internship outcomes', $this->states($placements)),
            P::chart('Completed internships by cohort', $comparisons->pluck('Completed', 'Cohort')->all(), 'Comparison follows Company/Faculty/Supervisor filters across cohorts.')],
            [P::table('Internship performance', $rows), P::table('Cohort comparison', $comparisons)],
            ['Cohort is used for the requested semester comparison because separate semester data is not collected. Cohort comparison includes all permitted cohorts and ignores the selected cohort/status.',
                'No official pass mark is configured in the saved rubrics. Academic failures are not inferred from scores or ended-early placements.']);
    }

    private function states(Collection $placements): array
    {
        return collect(['confirmed', 'active', 'completed', 'terminated'])->mapWithKeys(fn ($state) => [StaffReportData::stateLabel($state) => $placements->where('lifecycle_status', $state)->count()])->all();
    }

    private function applicationState(InternshipApplication $application): string
    {
        if ($application->withdrawn_at) return 'withdrawn';
        if ($application->company_response === 'rejected') return 'rejected';
        if ($application->company_response === 'accepted') {
            return match ($application->student_decision) { 'accepted' => 'accepted', 'declined' => 'declined', default => $application->offerExpired() ? 'expired' : 'offered' };
        }

        return 'pending';
    }
}
