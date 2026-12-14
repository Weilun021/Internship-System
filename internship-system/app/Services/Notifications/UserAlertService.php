<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Notifications;

use App\Models\UserAlert;
use App\Models\User;
use App\Models\InternshipApplication;
use App\Enums\UserRole;
use App\Support\ActionAlertRules;
use App\Support\NotificationGroups;
use Illuminate\Database\Eloquent\Builder;

class UserAlertService
{
    public function inbox(User $user, string $tab = 'unread'): Builder
    {
        $query = UserAlert::available()->with('actor:id,name')->where('user_id', $user->id);
        if ($tab === 'read') return $query->whereNotNull('read_at');
        return $query->whereNull('read_at')->whereNotExists(fn ($newer) => $newer->selectRaw('1')->from('user_alerts as newer_alert')
            ->whereColumn('newer_alert.user_id', 'user_alerts.user_id')->whereColumn('newer_alert.route_name', 'user_alerts.route_name')
            ->where(fn ($record) => $record->whereColumn('newer_alert.record_id', 'user_alerts.record_id')
                ->orWhere(fn ($empty) => $empty->whereNull('newer_alert.record_id')->whereNull('user_alerts.record_id')))
            ->whereNull('newer_alert.read_at')->whereColumn('newer_alert.id', '>', 'user_alerts.id')
            ->whereIn('newer_alert.title', ActionAlertRules::titlesFor($user->role))
            ->where(function ($groups): void {
                $groups->whereColumn('newer_alert.title', 'user_alerts.title');
                foreach (NotificationGroups::GROUPS as $titles) {
                    $groups->orWhere(fn ($group) => $group->whereIn('user_alerts.title', $titles)->whereIn('newer_alert.title', $titles));
                }
            }));
    }

    public function destination(UserAlert $alert, User $user): array
    {
        if ($user->role === UserRole::Supervisor && $alert->route_name === 'evaluations.index' && $alert->record_id) {
            $placement = \App\Models\InternshipPlacement::find($alert->record_id);
            if ($placement && $placement->supervisor_id === $user->id && $placement->training_session_id) {
                return ['evaluations.cohort', [$placement->training_session_id, 'placement' => $placement->id]];
            }
            return ['evaluations.index', []];
        }
        if ($alert->route_name === 'companies.index') {
            return ['companies.index', $user->role === UserRole::Admin && $alert->record_id ? ['company' => $alert->record_id] : []];
        }
        if ($user->role === UserRole::Supervisor && $alert->route_name === 'students.index') {
            return ['students.index', $alert->record_id ? ['student' => $alert->record_id] : []];
        }
        if ($user->role === UserRole::Student && in_array($alert->route_name, ['schedules.show', 'schedules.index'], true)) {
            $placement = \App\Models\InternshipPlacement::find($alert->record_id);

            return $placement && $user->can('viewProgress', $placement)
                ? ['logbooks.show', [$placement]] : ['logbooks.index', []];
        }
        if ($alert->route_name === 'placements.show' && $alert->title === 'Academic work assigned') {
            $placement = \App\Models\InternshipPlacement::find($alert->record_id);
            if ($placement && $user->can('viewProgress', $placement)) {
                return [$user->role === UserRole::Student ? 'logbooks.show' : 'schedules.show', [$placement]];
            }

            return [$user->role === UserRole::Student ? 'logbooks.index' : 'schedules.index', []];
        }
        if ($user->role !== UserRole::Company && $alert->route_name === 'applications.show'
            && in_array($alert->title, ['Placement request submitted', 'Placement ready for confirmation',
                'Supervisor changes requested', 'Supervisor rejected', 'Placement confirmed'], true)) {
            $application = InternshipApplication::with('placement')->find($alert->record_id);
            if ($application && $user->can('view', $application) && $application->request_submitted_at) {
                return $application->placement
                    ? ['placements.show', [$application->placement]] : ['placements.request', [$application]];
            }

            return ['placements.index', []];
        }

        return [$alert->route_name, $alert->record_id ? [$alert->record_id] : []];
    }

    public function unreadCount(User $user): int
    {
        return $this->inbox($user)->count();
    }

    public function send(array $recipientIds, string $title, string $route, ?int $recordId = null, ?User $actor = null): void
    {
        $recipients = User::whereIn('id', array_unique(array_filter($recipientIds)))->get(['id', 'role']);
        foreach ($recipients as $recipient) {
            if ($actor?->id === $recipient->id) continue;
            $chat = $route === 'applications.show' && $title === 'New application message';
            if (! $chat && ! ActionAlertRules::accepts($recipient->role, $route, $title)) {
                continue;
            }
            UserAlert::create(['user_id' => $recipient->id, 'title' => $title, 'route_name' => $route,
                'record_id' => $recordId, 'actor_id' => $actor?->id]);
        }
    }

    public function markRead(User $user, UserAlert $alert): void
    {
        abort_unless($alert->user_id === $user->id, 403);
        UserAlert::available()->where('user_id', $user->id)->where('route_name', $alert->route_name)
            ->whereIn('title', NotificationGroups::titles($alert->title))
            ->where('record_id', $alert->record_id)->whereNull('read_at')->where('id', '<=', $alert->id)->update(['read_at' => now()]);
    }

    public function markAllRead(User $user): int
    {
        return UserAlert::available()->where('user_id', $user->id)->whereNull('read_at')->update(['read_at' => now()]);
    }
}
