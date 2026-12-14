<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Notifications;

use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\ProgressSubmission;
use App\Models\SubmissionRequirement;
use App\Models\SupervisorAssignment;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class SupervisorNotificationService
{
    public function page(User $supervisor, array $filters): array
    {
        abort_unless($supervisor->role === UserRole::Supervisor, 403);
        $sources = $this->sources($supervisor);
        $alerts = app(UserAlertService::class)->inbox($supervisor, $filters['tab'] ?? 'unread');
        if (filled($filters['q'] ?? null)) {
            $alerts->where(function ($matches) use ($sources, $filters): void {
                $matches->orWhere('title', 'like', $this->term($filters['q']));
                foreach ($sources as $route => $source) {
                    $records = clone $source['query'];
                    $this->filterContext($records, $source, $filters);
                    $matches->orWhere(fn ($branch) => $branch->where('route_name', $route)
                        ->whereIn('record_id', $records->select($records->getModel()->getQualifiedKeyName())));
                }
            });
        }
        $page = $alerts->latest('id')->paginate(20, ['*'], 'alert_page')->withQueryString();
        return ['alerts' => $page, 'notificationContexts' => app(NotificationContextService::class)->contexts($supervisor, $page),
            'notificationFilters' => $filters];
    }

    private function sources(User $supervisor): array
    {
        return [
            'report-messages.show' => ['query' => SubmissionRequirement::where('kind', 'report')
                ->whereHas('placement', fn ($query) => $query->where('supervisor_id', $supervisor->id)),
                'student' => 'placement.student', 'cohort' => 'placement.session', 'title' => 'title',
                'extra' => ['assignment' => 'title'], 'load' => ['placement.student']],
            'submissions.show' => ['query' => ProgressSubmission::whereHas('placement', fn ($query) => $query->where('supervisor_id', $supervisor->id)),
                'student' => 'placement.student', 'cohort' => 'placement.session', 'title' => 'title',
                'extra' => ['requirement.assignment' => 'title'], 'load' => ['placement.student']],
            'applications.show' => ['query' => InternshipApplication::where('supervisor_id', $supervisor->id)->withoutMissedCohorts(),
                'student' => 'student', 'cohort' => 'session', 'title' => null, 'extra' => ['opportunity' => 'title'],
                'load' => ['student', 'opportunity']],
            'evaluations.show' => ['query' => InternshipEvaluation::where('reviewer_id', $supervisor->id)->where('reviewer_type', 'academic')
                ->whereHas('placement', fn ($query) => $query->where('supervisor_id', $supervisor->id)),
                'student' => 'placement.student', 'cohort' => 'placement.session', 'title' => null, 'extra' => ['scheme' => 'name'],
                'load' => ['placement.student', 'scheme']],
            'students.index' => ['query' => User::where('role', UserRole::Student)->whereIn('id', SupervisorAssignment::where('supervisor_id', $supervisor->id)->select('student_id')),
                'student' => '@self', 'cohort' => 'cohort', 'title' => null, 'extra' => [], 'load' => []],
            'support.show' => ['query' => SupportTicket::where('user_id', $supervisor->id), 'student' => null,
                'cohort' => null, 'title' => 'subject', 'extra' => [], 'load' => []],
        ];
    }

    private function filterContext(Builder $query, array $source, array $filters): void
    {
        $term = $this->term($filters['q']);
        $facultyCodes = array_map(fn ($faculty) => $faculty->value, array_filter(Faculty::cases(),
            fn ($faculty) => str_contains(mb_strtolower($faculty->label()), mb_strtolower($filters['q']))));
        $studentSearch = fn ($student) => $student->where(fn ($fields) => $fields->where('name', 'like', $term)
            ->orWhere('student_id', 'like', $term)->orWhere('faculty', 'like', $term)->orWhereIn('faculty', $facultyCodes));
        $query->where(function ($matches) use ($source, $term, $studentSearch): void {
            $matches->whereRaw('1 = 0');
            if ($source['title']) $matches->orWhere($source['title'], 'like', $term);
            if ($source['student'] === '@self') $matches->orWhere($studentSearch);
            elseif ($source['student']) $matches->orWhereHas($source['student'], $studentSearch);
            if ($source['cohort']) $matches->orWhereHas($source['cohort'], fn ($cohort) => $cohort->where('name', 'like', $term));
            foreach ($source['extra'] as $relation => $column) $matches->orWhereHas($relation, fn ($record) => $record->where($column, 'like', $term));
        });
    }

    private function term(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
