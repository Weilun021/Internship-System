<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Services\Support;

use App\Core\Gate;
use App\Core\Storage;
use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class SupportService
{
    public function create(User $actor, array $data): SupportTicket
    {
        abort_unless(in_array($actor->role, [UserRole::Student, UserRole::Supervisor, UserRole::Company], true), 403);
        $documents = [];
        $files = $data['attachments'] ?? [];
        if (isset($data['attachment'])) {
            $files[] = $data['attachment'];
        }
        WorkflowRules::check(is_array($files) && count($files) <= 3, 'Attach up to three files.', 'attachments');
        try {
            foreach ($files as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $path = app(PrivateDocumentService::class)->store($file, $actor->id, $extension, 'attachments');
                $documents[] = ['path' => $path, 'name' => PrivateDocumentService::originalName($file, 'attachment')];
            }

            return DB::transaction(function () use ($actor, $data, $documents) {
                $ticket = SupportTicket::create(['user_id' => $actor->id, 'category' => $data['category'], 'subject' => $data['subject'],
                    'body' => $data['body'], 'attachments' => $documents ?: null,
                    'attachment_path' => $documents[0]['path'] ?? null,
                    'attachment_name' => $documents[0]['name'] ?? null]);
                $admins = User::where('role', UserRole::Admin)->where('status', AccountStatus::Active)->pluck('id')->all();
                app(UserAlertService::class)->send($admins, 'New support request', 'support.show', $ticket->id, $actor);

                return $ticket;
            });
        } catch (Throwable $error) {
            foreach ($documents as $document) {
                Storage::disk('local')->delete($document['path']);
            }
            throw $error;
        }
    }

    public function reply(User $actor, SupportTicket $ticket, array $data): bool
    {
        return DB::transaction(function () use ($actor, $ticket, $data): bool {
            $ticket = SupportTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('view', $ticket);
            $admin = $actor->role === UserRole::Admin;
            WorkflowRules::check($admin || in_array($ticket->status, ['pending', 'in_progress'], true), 'This request is closed.');
            $status = $admin ? $data['status'] : $ticket->status;
            $body = trim((string) ($data['body'] ?? ''));
            if ($body === '' && $status === $ticket->status) {
                return false;
            }
            DB::table('support_replies')->insert(['support_ticket_id' => $ticket->id, 'user_id' => $actor->id,
                'body' => $body, 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
            $ticket->update(['status' => $status]);
            $recipients = $admin ? [$ticket->user_id]
                : User::where('role', UserRole::Admin)->where('status', AccountStatus::Active)->pluck('id')->all();
            app(UserAlertService::class)->send($recipients, 'Support request updated', 'support.show', $ticket->id, $actor);

            return true;
        }, 3);
    }
}
