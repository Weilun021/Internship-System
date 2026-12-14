<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final class NotificationTaskRules
{
    public static function apply(Builder $query): void
    {
        $query->where(fn ($history) => $history->whereNotNull('read_at')->orWhere(function ($pending): void {
            $pending->whereNotExists(fn ($rows) => $rows->selectRaw('1')->from('progress_submissions as task_report')
                ->whereColumn('task_report.id', 'user_alerts.record_id')->where('user_alerts.route_name', 'submissions.show')
                ->whereIn('user_alerts.title', ['Report awaiting academic review', 'Logbook awaiting academic review'])
                ->where('task_report.status', '!=', 'submitted'));

            $pending->whereNotExists(fn ($rows) => $rows->selectRaw('1')->from('internship_applications as task_application')
                ->whereColumn('task_application.id', 'user_alerts.record_id')->where('user_alerts.route_name', 'applications.show')
                ->where(function ($done): void {
                    $done->where(fn ($offer) => $offer->where('user_alerts.title', 'Offer sent')
                        ->where(fn ($state) => $state->where('student_decision', '!=', 'pending')->orWhere('company_response', '!=', 'accepted')))
                        ->orWhere(fn ($decision) => $decision->whereIn('user_alerts.title', ['Student accepted', 'Student declined'])
                            ->where('student_decision', 'pending'))
                        ->orWhere(fn ($review) => $review->where('user_alerts.title', 'Application submitted')
                            ->where(fn ($state) => $state->whereNotNull('hr_reviewed_at')->orWhere('company_response', '!=', 'pending')))
                        ->orWhere(fn ($placement) => $placement->where('user_alerts.title', 'Placement request submitted')
                            ->where(fn ($state) => $state->where('academic_decision', '!=', 'pending')
                                ->orWhereExists(fn ($placed) => $placed->selectRaw('1')->from('internship_placements')
                                    ->whereColumn('internship_placements.internship_application_id', 'task_application.id'))))
                        ->orWhere(fn ($correction) => $correction->whereIn('user_alerts.title', ['Supervisor rejected', 'Supervisor changes requested'])
                            ->whereNotIn('academic_decision', ['rejected', 'changes_requested']))
                        ->orWhere(fn ($interview) => $interview->whereIn('user_alerts.title', ['Interview scheduled', 'Interview rescheduled', 'Interview details updated'])
                            ->whereNotExists(fn ($meeting) => $meeting->selectRaw('1')->from('supervision_meetings')
                                ->whereColumn('supervision_meetings.internship_application_id', 'task_application.id')->where('status', 'scheduled')))
                        ->orWhere(fn ($invitation) => $invitation->where('user_alerts.title', 'Choose an interview time')
                            ->whereNotExists(fn ($slots) => $slots->selectRaw('1')->from('interview_slots')
                                ->whereColumn('interview_slots.internship_application_id', 'task_application.id')->where('status', 'offered')));
                }));

            $pending->whereNotExists(fn ($rows) => $rows->selectRaw('1')->from('submission_requirements as task_requirement')
                ->whereColumn('task_requirement.id', 'user_alerts.record_id')->where('user_alerts.route_name', 'report-messages.show')
                ->where('user_alerts.title', 'Supervisor report submission alert')
                ->whereExists(fn ($submitted) => $submitted->selectRaw('1')->from('progress_submissions')
                    ->whereColumn('progress_submissions.submission_requirement_id', 'task_requirement.id')->whereIn('status', ['submitted', 'approved'])));

            $pending->whereNotExists(fn ($rows) => $rows->selectRaw('1')->from('internship_placements as task_placement')
                ->whereColumn('task_placement.id', 'user_alerts.record_id')->where('user_alerts.route_name', 'evaluations.index')
                ->where(fn ($done) => $done->where('lifecycle_status', '!=', 'active')
                    ->orWhereExists(fn ($evaluation) => $evaluation->selectRaw('1')->from('internship_evaluations')
                        ->whereColumn('internship_evaluations.internship_placement_id', 'task_placement.id')
                        ->whereColumn('internship_evaluations.reviewer_id', 'task_placement.supervisor_id')->where('status', 'submitted'))
                    ->orWhereExists(fn ($missing) => $missing->selectRaw('1')->from('submission_requirements')
                        ->whereColumn('submission_requirements.internship_placement_id', 'task_placement.id')->where('kind', 'report')
                        ->whereNotExists(fn ($approved) => $approved->selectRaw('1')->from('progress_submissions')
                            ->whereColumn('progress_submissions.submission_requirement_id', 'submission_requirements.id')->where('status', 'approved')))));

            $pending->whereNotExists(fn ($rows) => $rows->selectRaw('1')->from('internship_placements as assigned_placement')
                ->whereColumn('assigned_placement.id', 'user_alerts.record_id')->whereIn('user_alerts.route_name', ['schedules.show', 'schedules.index', 'placements.show'])
                ->whereIn('user_alerts.title', ['Academic work assigned', 'Report assignment updated'])
                ->whereExists(fn ($required) => $required->selectRaw('1')->from('submission_requirements')
                    ->whereColumn('submission_requirements.internship_placement_id', 'assigned_placement.id')->where('kind', 'report'))
                ->whereNotExists(fn ($missing) => $missing->selectRaw('1')->from('submission_requirements')
                    ->whereColumn('submission_requirements.internship_placement_id', 'assigned_placement.id')->where('kind', 'report')
                    ->whereNotExists(fn ($approved) => $approved->selectRaw('1')->from('progress_submissions')
                        ->whereColumn('progress_submissions.submission_requirement_id', 'submission_requirements.id')->where('status', 'approved'))));
        }));
    }
}
