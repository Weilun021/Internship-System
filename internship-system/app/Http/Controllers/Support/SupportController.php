<?php
/* Module owner: Edward Long Wai Pin. Module: M7 Support Request Management. */

namespace App\Http\Controllers\Support;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Support\SupportRequest;
use App\Models\SupportTicket;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Support\SupportService;
use App\Support\SupportContact;
use App\View\View;
use Illuminate\Database\Capsule\Manager as DB;

class SupportController extends Controller
{
    public function contact(): View
    {
        return view('auth.contact-support', ['supportEmail' => SupportContact::email()]);
    }

    public function index(Request $request)
    {
        $filters = $request->validate(['status' => ['nullable', 'in:pending,in_progress,resolved,rejected']]);
        $tickets = SupportTicket::with('requester')
            ->when($request->user()->role !== UserRole::Admin, fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')->paginate(15)->withQueryString();

        return view('support.index', compact('tickets', 'filters'));
    }

    public function store(SupportRequest $request, SupportService $service)
    {
        $ticket = $service->create($request->user(), $request->validated());

        return redirect()->route('support.show', $ticket)->with('status', 'Support request sent.');
    }

    public function show(SupportTicket $ticket)
    {
        Gate::authorize('view', $ticket);
        $replies = DB::table('support_replies')->join('users', 'users.id', '=', 'support_replies.user_id')
            ->where('support_ticket_id', $ticket->id)->select('support_replies.*', 'users.name')
            ->orderBy('support_replies.id')->paginate(20);

        return view('support.show', compact('ticket', 'replies'));
    }

    public function reply(SupportRequest $request, SupportTicket $ticket, SupportService $service)
    {
        $changed = $service->reply($request->user(), $ticket, $request->validated());

        return redirect()->route('support.show', $ticket)->with('status', ! $changed
            ? 'No reply or status change was submitted.'
            : ($request->filled('body') ? 'Your support reply has been sent.' : 'The support request status has been updated.'));
    }

    public function attachment(Request $request, SupportTicket $ticket, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $ticket);

        $data = $request->validate(['file' => ['nullable', 'integer', 'between:0,2']]);
        $document = $ticket->documents()[(int) ($data['file'] ?? 0)] ?? null;
        abort_unless($document, 404);

        return $documents->respond($request, $document['path'], $ticket->user_id, $document['name'], route('support.show', $ticket));
    }
}
