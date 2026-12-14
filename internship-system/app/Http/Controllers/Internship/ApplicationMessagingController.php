<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Controllers\Internship;

use App\Core\Storage;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Models\InternshipApplication;
use App\Models\User;
use App\Services\Auth\ProfilePhotoService;
use App\Services\Internship\ApplicationMessagingService;
use App\Services\Internship\RecruitmentService;
use App\Validation\Rule;

final class ApplicationMessagingController extends Controller
{
    public function inbox(Request $request, ApplicationMessagingService $messages)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'view' => ['nullable', Rule::in(['all', 'with_messages'])]]);

        return view('internship.applications.messages', $messages->conversations($request->user(), $filters) + ['thread' => null, 'filters' => $filters]);
    }

    public function page(Request $request, InternshipApplication $application, ApplicationMessagingService $messages)
    {
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);

        return view('internship.applications.messages', ['application' => $application, 'filters' => [],
            'thread' => $messages->thread($request->user(), $application, isset($data['before']) ? (int) $data['before'] : null)]);
    }

    public function index(Request $request, ApplicationMessagingService $messages)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:120'], 'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'view' => ['nullable', Rule::in(['all', 'with_messages'])]]);

        return response()->json($messages->conversations($request->user(), $filters));
    }

    public function show(Request $request, InternshipApplication $application, ApplicationMessagingService $messages)
    {
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);

        return response()->json($messages->thread($request->user(), $application, isset($data['before']) ? (int) $data['before'] : null));
    }

    public function send(Request $request, InternshipApplication $application, ApplicationMessagingService $messages, RecruitmentService $recruitment)
    {
        $messages->authorize($request->user(), $application);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']], ['body.required' => 'Enter a message before sending.']);
        $recruitment->act($request->user(), $application, 'message', $data);

        return response()->json(['message' => 'Message sent.'] + $messages->thread($request->user(), $application));
    }

    public function read(Request $request, InternshipApplication $application, ApplicationMessagingService $messages)
    {
        $data = $request->validate(['through' => ['required', 'integer', 'min:1']]);

        return response()->json(['unreadMessages' => $messages->markRead($request->user(), $application, (int) $data['through'])],
            200, ['Cache-Control' => 'private, no-store']);
    }

    public function readPage(Request $request, InternshipApplication $application, ApplicationMessagingService $messages)
    {
        $data = $request->validate(['through' => ['required', 'integer', 'min:1']]);
        $messages->markRead($request->user(), $application, (int) $data['through']);

        return redirect()->route('messaging.page', $application);
    }

    public function photo(Request $request, InternshipApplication $application, User $participant, ApplicationMessagingService $messages, ProfilePhotoService $photos)
    {
        $messages->authorize($request->user(), $application);
        abort_unless(in_array($participant->id, [$application->student_id, $application->opportunity->company->user_id], true), 403);
        $path = $photos->pathFor($participant);
        abort_unless($path, 404);
        $disk = Storage::disk('local');
        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($path, null, ['Content-Type' => $mime,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
