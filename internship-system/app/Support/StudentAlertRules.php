<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final class StudentAlertRules
{
    public const TITLES = [
        'applications.show' => ['Application rejected', 'Company rejected', 'Offer sent', 'Choose an interview time', 'Interview scheduled', 'Interview rescheduled',
            'Interview details updated', 'Interview cancelled', 'Offer response deadline updated', 'Offer deadline extended', 'Supervisor rejected', 'Supervisor changes requested', 'Placement confirmed'],
        'submissions.show' => ['Logbook corrections requested', 'Report corrections requested', 'Logbook review updated', 'Report review updated'],
        'placements.show' => ['Academic work assigned'],
        'schedules.show' => ['Academic work assigned', 'Report assignment updated'],
        'report-messages.show' => ['Supervisor report submission alert', 'Report message received'],
        'support.show' => ['Support request updated'],
        'results.show' => ['Internship result released'],
    ];

    public static function accepts(string $route, string $title): bool
    {
        return in_array($title, self::TITLES[$route] ?? [], true);
    }

    public static function apply(Builder $query): void
    {
        foreach (self::TITLES as $route => $titles) {
            $query->orWhere(function ($type) use ($route, $titles): void {
                $type->where('route_name', $route)->whereIn('title', $titles);
                if ($route === 'results.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('assessment_results')
                        ->join('internship_placements', 'internship_placements.id', '=', 'assessment_results.internship_placement_id')
                        ->whereColumn('internship_placements.id', 'user_alerts.record_id')
                        ->whereColumn('internship_placements.student_id', 'user_alerts.user_id')->whereNotNull('released_at'));
                } elseif ($route === 'applications.show') {
                    $type->where(fn ($alerts) => $alerts->whereNotIn('title', ['Application rejected', 'Company rejected'])
                        ->orWhereExists(fn ($applications) => $applications->selectRaw('1')->from('internship_applications')
                            ->whereColumn('internship_applications.id', 'user_alerts.record_id')
                            ->whereColumn('internship_applications.student_id', 'user_alerts.user_id')
                            ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere('company_response', 'rejected'))));
                } elseif ($route === 'submissions.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('progress_submissions')
                        ->whereColumn('progress_submissions.id', 'user_alerts.record_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere('status', 'changes_requested')));
                } elseif ($route === 'report-messages.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('submission_requirements')
                        ->join('internship_placements', 'internship_placements.id', '=', 'submission_requirements.internship_placement_id')
                        ->whereColumn('submission_requirements.id', 'user_alerts.record_id')->where('submission_requirements.kind', 'report')
                        ->whereColumn('internship_placements.student_id', 'user_alerts.user_id'));
                } elseif ($route === 'support.show') {
                    $type->whereExists(fn ($rows) => $rows->selectRaw('1')->from('support_tickets')
                        ->whereColumn('support_tickets.id', 'user_alerts.record_id')->whereColumn('support_tickets.user_id', 'user_alerts.user_id')
                        ->where(fn ($state) => $state->whereNotNull('user_alerts.read_at')->orWhere(fn ($active) => $active->whereIn('status', ['pending', 'in_progress'])
                        ->whereExists(fn ($replies) => $replies->selectRaw('1')->from('support_replies')
                            ->whereColumn('support_replies.support_ticket_id', 'support_tickets.id')
                            ->whereColumn('support_replies.user_id', '!=', 'user_alerts.user_id')->where('body', '!=', '')
                            ->where('support_replies.id', function ($latest): void {
                                $latest->selectRaw('MAX(latest_reply.id)')->from('support_replies as latest_reply')
                                    ->whereColumn('latest_reply.support_ticket_id', 'support_tickets.id');
                            })))));
                }
            });
        }
    }
}
