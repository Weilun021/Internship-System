<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\ReportMessageRequest;
use App\Models\ReportMessage;
use App\Models\SubmissionRequirement;
use App\Services\Internship\ReportFollowUpService;

class ReportMessageController extends Controller
{
    public function index(Request $request, ReportFollowUpService $service)
    {
        return view('internship.report-messages.index', ['conversations' => $service->conversations($request->user())]);
    }

    public function show(Request $request, SubmissionRequirement $requirement, ReportFollowUpService $service)
    {
        Gate::authorize('reportConversation', $requirement);
        abort_unless($service->enabled(), 404);
        $requirement->load(['placement.student', 'placement.supervisor', 'placement.session']);
        return view('internship.report-messages.show', ['requirement' => $requirement,
            'messages' => ReportMessage::where('submission_requirement_id', $requirement->id)->with('sender')->latest('id')->paginate(30),
            'canSend' => $service->canMessage($request->user(), $requirement)]);
    }

    public function store(ReportMessageRequest $request, SubmissionRequirement $requirement, ReportFollowUpService $service)
    {
        $service->send($request->user(), $requirement, 'message', $request->validated('body'));
        return redirect()->route('report-messages.show', $requirement)->with('status', 'Message sent.');
    }

    public function alert(ReportMessageRequest $request, SubmissionRequirement $requirement, ReportFollowUpService $service)
    {
        $service->send($request->user(), $requirement, 'alert');
        return back()->with('status', 'Alert sent to the Student.');
    }
}
