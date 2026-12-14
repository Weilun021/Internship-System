<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;

final class ActionAlertRules
{
    private const TITLES = [
        'company' => [
            'applications.show' => ['Application submitted', 'Interview scheduled', 'Student accepted', 'Student declined'],
            'companies.index' => ['Company verification needs changes', 'Company verification updated', 'Company verification approved'],
            'support.show' => ['Support request updated'],
        ],
        'supervisor' => [
            'applications.show' => ['Placement request submitted'],
            'students.index' => ['Supervisor assignment updated'],
            'submissions.show' => ['Logbook awaiting academic review', 'Report awaiting academic review'],
            'evaluations.index' => ['Assessment ready'],
            'report-messages.show' => ['Report message received'],
            'support.show' => ['Support request updated'],
        ],
        'admin' => [
            'support.show' => ['New support request', 'Support request updated'],
            'companies.index' => ['Company verification submitted'],
            'applications.show' => ['Placement ready for confirmation'],
            'results.show' => ['Result ready for release'],
        ],
    ];

    public static function titlesFor(UserRole $role): array
    {
        return array_values(array_unique(array_merge(...array_values($role === UserRole::Student ? StudentAlertRules::TITLES : self::TITLES[$role->value]))));
    }

    public static function accepts(UserRole $role, string $route, string $title): bool
    {
        return $role === UserRole::Student ? StudentAlertRules::accepts($route, $title)
            : in_array($title, self::TITLES[$role->value][$route] ?? [], true);
    }

    public static function apply(Builder $query, UserRole $role): void
    {
        if ($role === UserRole::Student) {
            StudentAlertRules::apply($query);

            return;
        }
        foreach (self::TITLES[$role->value] ?? [] as $route => $titles) {
            $query->orWhere(function ($type) use ($role, $route, $titles): void {
                $type->where('route_name', $route)->whereIn('title', $titles);
                if ($role === UserRole::Supervisor && $route === 'students.index') {
                    $type->where(fn ($members) => $members->whereNotExists(fn ($expired) => $expired->selectRaw('1')->from('student_cohort_expiries')
                        ->whereColumn('student_cohort_expiries.student_id', 'user_alerts.record_id'))
                        ->orWhereIn('record_id', \App\Models\SupervisorAssignment::whereColumn('supervisor_id', 'user_alerts.user_id')->select('student_id')));
                }
                if ($role === UserRole::Supervisor && $route === 'applications.show') {
                    $type->whereNotExists(fn ($expired) => $expired->selectRaw('1')->from('student_cohort_expiries')
                        ->join('internship_applications as expired_application', function ($join): void {
                            $join->on('expired_application.student_id', '=', 'student_cohort_expiries.student_id')
                                ->on('expired_application.training_session_id', '=', 'student_cohort_expiries.training_session_id');
                        })->whereColumn('expired_application.id', 'user_alerts.record_id'));
                }
                if ($role === UserRole::Company && $route === 'companies.index') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('companies')
                        ->whereColumn('companies.user_id', 'user_alerts.user_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')
                            ->orWhere(fn ($approved) => $approved->where('user_alerts.title', 'Company verification approved')->where('verification_status', 'approved'))
                            ->orWhere(fn ($rejected) => $rejected->where('user_alerts.title', '!=', 'Company verification approved')->where('verification_status', 'rejected'))));
                } elseif ($role === UserRole::Admin && $route === 'results.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('assessment_results')
                        ->whereColumn('assessment_results.internship_placement_id', 'user_alerts.record_id')
                        ->where(fn ($state) => $state->whereNull('released_at')->orWhereNotNull('user_alerts.read_at')));
                } elseif ($route === 'report-messages.show' && $role === UserRole::Supervisor) {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('submission_requirements')
                        ->join('internship_placements', 'internship_placements.id', '=', 'submission_requirements.internship_placement_id')
                        ->whereColumn('submission_requirements.id', 'user_alerts.record_id')->where('submission_requirements.kind', 'report')
                        ->whereColumn('internship_placements.supervisor_id', 'user_alerts.user_id'));
                } elseif ($route === 'support.show' && $role === UserRole::Admin) {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('support_tickets')
                        ->whereColumn('support_tickets.id', 'user_alerts.record_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhereIn('status', ['pending', 'in_progress'])));
                } elseif ($route === 'support.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('support_tickets')
                        ->whereColumn('support_tickets.id', 'user_alerts.record_id')->whereColumn('support_tickets.user_id', 'user_alerts.user_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere(fn ($active) => $active->whereIn('status', ['pending', 'in_progress'])
                        ->whereExists(fn ($reply) => $reply->selectRaw('1')->from('support_replies')
                            ->whereColumn('support_replies.support_ticket_id', 'support_tickets.id')->where('body', '!=', '')
                            ->whereColumn('support_replies.user_id', '!=', 'user_alerts.user_id')
                            ->where('support_replies.id', fn ($last) => $last->selectRaw('MAX(last_reply.id)')->from('support_replies as last_reply')
                                ->whereColumn('last_reply.support_ticket_id', 'support_tickets.id'))))));
                } elseif ($role === UserRole::Admin && $route === 'companies.index') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('companies')
                        ->whereColumn('companies.id', 'user_alerts.record_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere('verification_status', 'pending')));
                } elseif ($role === UserRole::Admin && $route === 'applications.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('internship_applications')
                        ->whereColumn('internship_applications.id', 'user_alerts.record_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere(fn ($active) => $active->where('academic_decision', 'approved')
                        ->whereNotNull('request_submitted_at')->whereNotExists(fn ($placements) => $placements->selectRaw('1')->from('internship_placements')
                            ->whereColumn('internship_placements.internship_application_id', 'internship_applications.id')))));
                }
            });
        }
    }
}
