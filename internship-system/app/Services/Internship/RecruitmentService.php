<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Models\InternshipApplication;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

class RecruitmentService
{
    public function act(User $actor, InternshipApplication $application, string $action, array $data): void
    {
        DB::transaction(function () use ($actor, $application, $action, $data) {
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $isCompany = $actor->can('companyResponse', $application);
            $isStudent = $actor->can('studentDecision', $application);
            abort_unless(match ($action) {
                'message' => $isCompany || $isStudent,
                'review', 'complete' => $isCompany,
                default => false,
            }, 403);
            WorkflowRules::writable($application->session);
            WorkflowRules::check($application->offer_source !== 'external' && ! $application->withdrawn_at, 'This application is closed.');
            if ($action !== 'message') {
                WorkflowRules::check(in_array($application->company_response, ['pending', 'shortlisted'], true), 'The company has already made a final decision.');
            }
            switch ($action) {
                case 'message':
                    DB::table('application_messages')->insert(['internship_application_id' => $application->id,
                        'sender_id' => $actor->id, 'body' => $data['body'], 'created_at' => now(), 'updated_at' => now()]);
                    $title = 'New application message';
                    break;
                case 'review':
                    WorkflowRules::check($application->recruitmentStatus() === 'Applied', 'This application is already under review.');
                    $application->update(['hr_reviewed_at' => now()]);
                    $title = 'Application under review';
                    break;
                case 'complete':
                    $meeting = $application->interviews()->where('status', 'scheduled')->findOrFail($data['meeting_id']);
                    $meeting->update(['status' => 'completed']);
                    $title = 'Interview completed';
                    break;
            }
            if ($action !== 'message') {
                WorkflowEvent::create(['internship_application_id' => $application->id, 'actor_id' => $actor->id,
                    'action' => str_replace(' ', '_', strtolower($title)), 'created_at' => now()]);
            }
            $recipient = $isCompany ? $application->student_id : $application->opportunity->company->user_id;
            app(UserAlertService::class)->send([$recipient], $title, 'applications.show', $application->id, $actor);
        });
    }
}
