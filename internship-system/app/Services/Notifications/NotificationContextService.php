<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Notifications;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\ProgressSubmission;
use App\Models\ReportMessage;
use App\Models\SubmissionRequirement;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\UserAlert;
use App\Services\Internship\RecordAccess;
use Illuminate\Database\Capsule\Manager as DB;

final class NotificationContextService
{
    public function contexts(User $user, iterable $alerts): array
    {
        $contexts = [];
        foreach ($alerts as $alert) {
            if ($alert->user_id !== $user->id) continue;
            $context = $this->context($user, $alert);
            if ($context !== null) {
                $context['from'] = $alert->actor?->name ?? $context['from'];
                $contexts[$alert->id] = $context;
            }
        }
        return $contexts;
    }

    private function context(User $user, UserAlert $alert): ?array
    {
        return match ($alert->route_name) {
            'applications.show' => $this->application($user, $alert),
            'companies.index' => $this->company($user, $alert),
            'support.show' => $this->support($user, $alert),
            'submissions.show' => $this->report($user, $alert),
            'report-messages.show' => $this->message($user, $alert),
            'schedules.show', 'schedules.index', 'placements.show', 'results.show', 'evaluations.index' => $this->placement($user, $alert),
            'students.index' => $this->assignment($user, $alert),
            default => null,
        };
    }

    private function details(string $from, ?string $title, string $action, string $button, string $label = 'Title'): array
    {
        return compact('from', 'title', 'action', 'button', 'label');
    }

    private function application(User $user, UserAlert $alert): ?array
    {
        $application = app(RecordAccess::class)->applications($user)->whereKey($alert->record_id)
            ->with(['supervisor', 'student', 'opportunity.company.contact'])->first();
        if (! $application) return null;
        [$action, $button] = match ($alert->title) {
            'Application submitted' => ['Review the new application.', 'Review applicant'],
            'Application rejected', 'Company rejected' => ['View the company’s decision.', 'View decision'],
            'Offer sent' => $application->student_decision === 'pending'
                ? ['Review the offer and accept or decline.', 'Review offer'] : ['View your saved offer decision.', 'View offer'],
            'Student accepted', 'Student declined' => ['View the student’s offer decision.', 'View decision'],
            'Choose an interview time' => ['Choose an available interview time.', 'Choose time'],
            'Interview cancelled' => ['View the cancellation and contact HR if needed.', 'View interview'],
            'Interview scheduled', 'Interview rescheduled', 'Interview details updated' => ['Check the interview time and details.', 'View interview'],
            'Placement request submitted' => ['Review the student’s placement request.', 'Review request'],
            'Placement ready for confirmation' => ['Review the academic approval and confirm the placement.', 'Review placement'],
            'Supervisor rejected', 'Supervisor changes requested' => ['Correct the placement details and resubmit.', 'Update placement'],
            'Placement confirmed' => ['View your confirmed placement and internship details.', 'View placement'],
            default => ['View the saved application update.', 'View application'],
        };
        $from = match ($user->role) {
            UserRole::Student => in_array($alert->title, ['Supervisor rejected', 'Supervisor changes requested'], true)
                ? ($application->supervisor?->name ?? 'Supervisor')
                : ($alert->title === 'Placement confirmed' ? 'Admin' : ($application->opportunity->company->contact?->name ?? $application->opportunity->company->name)),
            UserRole::Admin => $application->supervisor?->name ?? 'Supervisor',
            default => $application->student?->name ?? 'Student',
        };
        return $this->details($from, $application->opportunity->title, $action, $button, 'Position');
    }

    private function company(User $user, UserAlert $alert): ?array
    {
        if (! in_array($user->role, [UserRole::Admin, UserRole::Company], true)) return null;
        $company = Company::with('contact')->when($user->role === UserRole::Company,
            fn ($query) => $query->where('user_id', $user->id), fn ($query) => $query->whereKey($alert->record_id))->first();
        if (! $company) return null;
        if ($user->role === UserRole::Admin) {
            return $this->details($company->contact?->name ?? $company->name, $company->name,
                $company->verification_status === 'pending' ? 'Review the company’s registration evidence.' : 'View the saved verification decision.',
                'View company', 'Company');
        }
        return $this->details('Admin', $company->name,
            $company->verification_status === 'approved' ? 'Your company is verified. You can post opportunities.' : 'Correct the company details or registration evidence.',
            'View company', 'Company');
    }

    private function support(User $user, UserAlert $alert): ?array
    {
        $ticket = SupportTicket::with('requester')->whereKey($alert->record_id)
            ->when($user->role !== UserRole::Admin, fn ($query) => $query->where('user_id', $user->id))->first();
        if (! $ticket) return null;
        $from = $user->role === UserRole::Admin ? ($ticket->requester?->name ?? 'Requester') : 'Support team';
        if (! $alert->actor_id && $alert->title !== 'New support request') {
            $from = DB::table('support_replies')->join('users', 'users.id', '=', 'support_replies.user_id')
                ->where('support_ticket_id', $ticket->id)->where('support_replies.user_id', '!=', $user->id)
                ->where('support_replies.created_at', '<=', $alert->created_at)->orderByDesc('support_replies.id')->value('users.name') ?? $from;
        }
        return $this->details($from, $ticket->subject,
            $ticket->status === 'resolved' ? 'View the resolved request.' : ($user->role === UserRole::Admin ? 'Review the request and respond.' : 'Read the support reply and respond if needed.'),
            'View support request', 'Subject');
    }

    private function report(User $user, UserAlert $alert): ?array
    {
        if (! in_array($user->role, [UserRole::Student, UserRole::Supervisor, UserRole::Admin], true)) return null;
        $report = ProgressSubmission::with(['placement.student', 'placement.supervisor'])->whereKey($alert->record_id)->first();
        if (! $report || ! Gate::forUser($user)->allows('view', $report)) return null;
        $supervisor = $user->role === UserRole::Supervisor;
        return $this->details($supervisor ? ($report->placement->student?->name ?? 'Student') : ($report->placement->supervisor?->name ?? 'Supervisor'),
            $report->title, $supervisor && $report->status === 'submitted' ? 'Review the submitted report.'
                : ($report->status === 'changes_requested' ? 'Read the feedback and revise your report.' : 'View the report and saved feedback.'),
            $supervisor && $report->status === 'submitted' ? 'Review report' : 'View report', 'Report');
    }

    private function message(User $user, UserAlert $alert): ?array
    {
        if (! in_array($user->role, [UserRole::Student, UserRole::Supervisor], true)) return null;
        $requirement = SubmissionRequirement::whereKey($alert->record_id)->first();
        if (! $requirement || ! Gate::forUser($user)->allows('reportConversation', $requirement)) return null;
        $message = ReportMessage::where('submission_requirement_id', $requirement->id)->where('recipient_id', $user->id)
            ->where('created_at', '<=', $alert->created_at)->with('sender')->latest('id')->first();
        return $this->details($message?->sender?->name ?? ($user->role === UserRole::Student ? 'Supervisor' : 'Student'),
            $requirement->title, $alert->title === 'Supervisor report submission alert' ? 'Review the deadline and submit your report.' : 'Read the message and reply.', 'Open messages', 'Report');
    }

    private function placement(User $user, UserAlert $alert): ?array
    {
        if ($user->role === UserRole::Company) return null;
        if ($alert->route_name === 'evaluations.index' && ! $alert->record_id && $user->role === UserRole::Supervisor) {
            return $this->details('System', null, 'Open evaluations and grade the approved work.', 'Open evaluations');
        }
        $placement = app(RecordAccess::class)->placements($user)->whereKey($alert->record_id)->with('result')->first();
        if (! $placement) return null;
        if ($alert->route_name === 'results.show') {
            if (! $placement->result || ($user->role === UserRole::Student && ! $placement->result->released_at)) return null;
            $release = $user->role === UserRole::Admin && ! $placement->result->released_at;
            return $this->details($user->role === UserRole::Student ? 'Admin' : ($placement->supervisor?->name ?? 'Supervisor'),
                $placement->student?->name, $release ? 'Review the finalised evaluation and release the result when ready.' : 'View the released result and feedback.',
                $release ? 'Review result' : 'View result', 'Student');
        }
        if ($alert->route_name === 'evaluations.index') {
            return $this->details('System', $placement->student?->name, 'All required reports are approved. Complete the evaluation.', 'Open evaluation', 'Student');
        }
        return $this->details($placement->supervisor?->name ?? 'Supervisor', $placement->company?->name,
            'View the posted instructions and submit the required reports.', 'Open assignments', 'Company');
    }

    private function assignment(User $user, UserAlert $alert): ?array
    {
        if ($user->role !== UserRole::Supervisor) return null;
        $student = User::where('role', UserRole::Student)->whereKey($alert->record_id)
            ->whereIn('id', \App\Models\SupervisorAssignment::where('supervisor_id', $user->id)->select('student_id'))->first();
        return $student ? $this->details('Admin', $student->name, 'View your newly assigned student.', 'View student', 'Student') : null;
    }
}
