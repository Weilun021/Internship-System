<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Models\UserAlert;
use Illuminate\Database\Capsule\Manager as DB;

final class ApplicationMessagingService
{
    private function unread(User $actor): \Illuminate\Database\Eloquent\Builder
    {
        abort_unless(in_array($actor->role, [UserRole::Student, UserRole::Company], true), 403);

        return UserAlert::where('user_id', $actor->id)->where('route_name', 'applications.show')
            ->where('title', 'New application message')->whereNull('read_at')
            ->whereIn('record_id', (new RecordAccess)->applications($actor)->where('offer_source', '!=', 'external')
                ->whereHas('opportunity.company.contact')
                ->whereExists(fn ($rows) => $rows->selectRaw('1')->from('application_messages')
                    ->whereColumn('application_messages.internship_application_id', 'internship_applications.id'))
                ->select('internship_applications.id'));
    }

    public function unreadCount(User $actor): int
    {
        return $this->unread($actor)->count();
    }

    public function markRead(User $actor, InternshipApplication $application, int $through): int
    {
        return DB::transaction(function () use ($actor, $application, $through): int {
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $application);
            $this->unread($actor)->where('record_id', $application->id)->where('id', '<=', $through)->update(['read_at' => now()]);

            return $this->unreadCount($actor);
        }, 3);
    }

    public function authorize(User $actor, InternshipApplication $application): void
    {
        abort_unless($application->offer_source !== 'external'
            && ($actor->can('studentDecision', $application) || $actor->can('companyResponse', $application)), 403);
    }

    public function avatar(InternshipApplication $application, User $person): array
    {
        return ['name' => $person->name, 'initial' => mb_strtoupper(mb_substr($person->name, 0, 1)),
            'photo' => $person->profile_photo_path ? route('messaging.photo', [$application, $person]) : null];
    }

    public function conversations(User $actor, array $filters): array
    {
        abort_unless(in_array($actor->role, [UserRole::Student, UserRole::Company], true), 403);
        $query = (new RecordAccess)->applications($actor)->where('offer_source', '!=', 'external')
            ->whereHas('opportunity.company.contact')->with('opportunity.company.contact')
            ->select('internship_applications.*')
            ->selectSub(UserAlert::selectRaw('COUNT(*)')->whereColumn('record_id', 'internship_applications.id')
                ->where('user_id', $actor->id)->where('route_name', 'applications.show')->where('title', 'New application message')
                ->whereNull('read_at'), 'unread_messages')
            ->selectSub(DB::table('application_messages')->select('created_at')
                ->whereColumn('internship_application_id', 'internship_applications.id')->latest('id')->limit(1), 'last_message_at')
            ->selectSub(DB::table('application_messages')->select('body')
                ->whereColumn('internship_application_id', 'internship_applications.id')->latest('id')->limit(1), 'last_message')
            ->selectSub(DB::table('application_messages')->select('sender_id')
                ->whereColumn('internship_application_id', 'internship_applications.id')->latest('id')->limit(1), 'last_sender_id');
        $query->whereExists(fn ($messages) => $messages->selectRaw('1')->from('application_messages')
            ->whereColumn('internship_application_id', 'internship_applications.id'));
        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(fn ($search) => $search
                ->whereHas('student', fn ($person) => $person->where('name', 'like', $term))
                ->orWhereHas('opportunity', fn ($job) => $job->where('title', 'like', $term)
                    ->orWhereHas('company', fn ($company) => $company->where('name', 'like', $term))));
        }
        $records = $query->orderByRaw('COALESCE(last_message_at, internship_applications.created_at) DESC')
            ->orderByDesc('internship_applications.id')->paginate(20);
        $threads = $records->getCollection()->map(function ($application) use ($actor): array {
            $person = $actor->role === UserRole::Student ? $application->opportunity->company->contact : $application->student;

            return $this->avatar($application, $person) + [
                'id' => $application->id,
                'label' => $actor->role === UserRole::Student ? $application->opportunity->company->name.' HR' : $person->name,
                'position' => $application->opportunity->title,
                'preview' => $application->last_message ? mb_substr($application->last_message, 0, 160) : 'No messages yet.',
                'updatedAt' => $application->last_message_at ? \Carbon\Carbon::parse($application->last_message_at)->utc()->toIso8601String() : null,
                'createdAt' => $application->created_at?->copy()->utc()->toIso8601String(),
                'lastFromMe' => (int) $application->last_sender_id === $actor->id,
                'unreadCount' => (int) $application->unread_messages,
                'url' => route('applications.show', $application),
                'endpoint' => route('messaging.thread', $application),
            ];
        })->all();

        return ['conversations' => $threads, 'hasMore' => $records->hasMorePages(), 'unreadCount' => $this->unreadCount($actor)];
    }

    public function thread(User $actor, InternshipApplication $application, ?int $before = null): array
    {
        $this->authorize($actor, $application);
        return DB::transaction(function () use ($actor, $application, $before): array {
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $this->authorize($actor, $application);
            $application->load(['student', 'opportunity.company.contact', 'session']);
            $people = collect([$application->student, $application->opportunity->company->contact])->filter()->keyBy('id');
            $messages = DB::table('application_messages')->where('internship_application_id', $application->id)
                ->when($before, fn ($query) => $query->where('id', '<', $before))->latest('id')->limit(31)->get();
            $hasOlder = $messages->count() > 30;
            $rows = $messages->take(30)->reverse()->values()->map(function ($message) use ($application, $actor, $people): array {
                $person = $people->get($message->sender_id);

                return ['id' => $message->id, 'body' => $message->body, 'mine' => $message->sender_id === $actor->id,
                    'sender' => $person ? $this->avatar($application, $person) : ['name' => 'Former participant', 'initial' => '?', 'photo' => null],
                    'sentAt' => \Carbon\Carbon::parse($message->created_at)->utc()->toIso8601String()];
            })->all();

            return ['id' => $application->id, 'messages' => $rows, 'hasOlder' => $hasOlder,
                'readThrough' => $before === null ? (int) $this->unread($actor)->where('record_id', $application->id)->max('id') : 0,
                'readUrl' => route('messaging.read', $application),
                'canSend' => ! $application->withdrawn_at && ! in_array($application->session?->status, ['archived', 'deleted'], true),
                'sendUrl' => route('messaging.send', $application)];
        }, 3);
    }
}
