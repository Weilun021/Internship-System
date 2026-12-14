<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Core\Schema;
use App\Enums\UserRole;
use App\Models\InternshipPlacement;
use App\Models\ReportMessage;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

final class ReportFollowUpService
{
    public const ALERT_TITLE = 'Supervisor report submission alert';
    public const MESSAGE_TITLE = 'Report message received';

    public function enabled(): bool
    {
        return Schema::hasTable('report_messages');
    }

    public function conversations(User $actor)
    {
        abort_unless(in_array($actor->role, [UserRole::Student, UserRole::Supervisor], true), 403);
        abort_unless($this->enabled(), 503, 'Report conversations are not available yet.');
        $ownerColumn = $actor->role === UserRole::Student ? 'student_id' : 'supervisor_id';
        return SubmissionRequirement::where('kind', 'report')->whereHas('messages')
            ->whereHas('placement', fn ($query) => $query->where($ownerColumn, $actor->id))
            ->with(['placement.student', 'placement.supervisor', 'latestMessage.sender'])
            ->withMax('messages', 'id')->orderByDesc('messages_max_id')->paginate(20);
    }

    public function studentNotificationContexts(User $actor, iterable $alerts): array
    {
        if ($actor->role !== UserRole::Student || ! $this->enabled()) return [];
        $reportAlerts = collect();
        foreach ($alerts as $alert) {
            if ($alert->route_name === 'report-messages.show') $reportAlerts->push($alert);
        }
        $requirements = SubmissionRequirement::where('kind', 'report')->whereIn('id', $reportAlerts->pluck('record_id'))
            ->whereHas('placement', fn ($query) => $query->where('student_id', $actor->id))->get()->keyBy('id');
        $contexts = [];
        foreach ($reportAlerts as $alert) {
            if (! $requirement = $requirements->get($alert->record_id)) continue;
            $message = ReportMessage::where('submission_requirement_id', $requirement->id)
                ->where('recipient_id', $actor->id)->where('created_at', '<=', $alert->created_at)
                ->with('sender')->latest('id')->first();
            $contexts[$alert->id] = ['from' => $message?->sender?->name ?? 'Supervisor', 'title' => $requirement->title,
                'action' => $message?->kind === 'alert' ? 'Review the deadline and submit your report.' : 'Read the message and reply.',
                'button' => 'Open messages'];
        }
        return $contexts;
    }

    public function canFollowUp(User $actor, SubmissionRequirement $requirement): bool
    {
        $placement = $requirement->placement;
        return $actor->role === UserRole::Supervisor && $placement->supervisor_id === $actor->id
            && $requirement->kind === 'report' && $placement->lifecycle_status === 'active'
            && ! in_array($placement->session?->status, ['archived', 'deleted'], true)
            && WorkflowRules::eligible($placement->student, UserRole::Student)
            && $requirement->due_at !== null
            && $requirement->due_at->copy()->timezone('Asia/Kuala_Lumpur')->toDateString()
                <= now('Asia/Kuala_Lumpur')->addDays(3)->toDateString()
            && (! $requirement->submission || in_array($requirement->submission->status, ['draft', 'changes_requested'], true));
    }

    public function alertSentToday(User $actor, SubmissionRequirement $requirement): bool
    {
        return ReportMessage::where('submission_requirement_id', $requirement->id)->where('sender_id', $actor->id)
            ->where('kind', 'alert')->where('created_at', '>=', now('Asia/Kuala_Lumpur')->startOfDay()->utc())->exists();
    }

    public function canMessage(User $actor, SubmissionRequirement $requirement): bool
    {
        if (! Gate::forUser($actor)->allows('reportConversation', $requirement)) return false;
        $placement = $requirement->placement;
        if ($placement->lifecycle_status !== 'active' || in_array($placement->session?->status, ['archived', 'deleted'], true)) return false;
        return $this->canFollowUp($actor, $requirement)
            || ReportMessage::where('submission_requirement_id', $requirement->id)->exists();
    }

    public function send(User $actor, SubmissionRequirement $requirement, string $kind, ?string $body = null): ReportMessage
    {
        abort_unless($this->enabled(), 503, 'Report conversations are not available yet.');
        Gate::forUser($actor)->authorize('reportConversation', $requirement);
        WorkflowRules::check(in_array($kind, ['alert', 'message'], true), 'Choose an alert or message.');
        $body = trim($body ?? '');
        WorkflowRules::check($kind === 'alert' || ($body !== '' && mb_strlen($body) <= 2000),
            'Enter a message of up to 2,000 characters.', 'body');

        return DB::transaction(function () use ($actor, $requirement, $kind, $body): ReportMessage {
            $placement = InternshipPlacement::whereKey($requirement->internship_placement_id)->lockForUpdate()->firstOrFail();
            $requirement = SubmissionRequirement::whereKey($requirement->id)->lockForUpdate()->firstOrFail();
            $requirement->setRelation('placement', $placement);
            Gate::forUser($actor)->authorize('reportConversation', $requirement);
            WorkflowRules::check(WorkflowRules::eligible($actor, $actor->role), 'This account is unavailable.');
            WorkflowRules::active($placement);
            $recipientId = $actor->role === UserRole::Student ? $placement->supervisor_id : $placement->student_id;
            $recipient = User::whereKey($recipientId)->firstOrFail();
            WorkflowRules::check(WorkflowRules::eligible($recipient, $recipient->role), 'The recipient is unavailable.');

            if ($kind === 'alert') {
                abort_unless($actor->role === UserRole::Supervisor, 403);
                WorkflowRules::check($this->canFollowUp($actor, $requirement),
                    'Alerts are available from three days before the deadline for reports still needing submission.');
                WorkflowRules::check(! $this->alertSentToday($actor, $requirement), 'An alert was already sent for this report today.');
                $body = $actor->name.' asks you to submit '.$requirement->title.'. Due '
                    .$requirement->due_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a').'.';
            } else {
                WorkflowRules::check($this->canMessage($actor, $requirement), 'This report conversation is not available for new messages.');
            }

            $message = ReportMessage::create(['submission_requirement_id' => $requirement->id,
                'sender_id' => $actor->id, 'recipient_id' => $recipient->id, 'kind' => $kind, 'body' => $body]);
            app(UserAlertService::class)->send([$recipient->id], $kind === 'alert' ? self::ALERT_TITLE : self::MESSAGE_TITLE,
                'report-messages.show', $requirement->id, $actor);
            return $message;
        });
    }
}
