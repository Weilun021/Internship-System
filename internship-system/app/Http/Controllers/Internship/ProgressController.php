<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Controllers\Internship;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Request;
use App\Http\Requests\Internship\SaveProgressRequest;
use App\Models\InternshipPlacement;
use App\Models\ProgressSubmission;
use App\Models\SubmissionVersion;
use App\Models\SubmissionAttachment;
use App\Services\Internship\PrivateDocumentService;
use App\Services\Internship\ProgressWorkflow;
use App\Validation\Rule;

class ProgressController extends Controller
{
    public function create(Request $request, InternshipPlacement $placement)
    {
        abort_unless($request->user()->role === UserRole::Student && $placement->student_id === $request->user()->id, 403);

        $defaults = $request->validate(['kind' => ['nullable', Rule::in(['report'])],
            'submission_requirement_id' => ['nullable', 'integer', 'min:1'],
            'report_category' => ['nullable', Rule::in(['interim', 'final'])]]);
        $defaults['kind'] = 'report';
        if ($defaults['submission_requirement_id'] ?? null) {
            $requirement = $placement->requirements()->where('kind', 'report')->findOrFail($defaults['submission_requirement_id']);
            if ($requirement->submission && ! $requirement->usesReportAttachments()) {
                return redirect()->route('submissions.show', $requirement->submission);
            }
            $defaults['report_category'] = $requirement->report_category ?? ($defaults['report_category'] ?? null);
            $defaults['title'] = $requirement->title;
        }

        if (isset($requirement) && $requirement->usesReportAttachments()) {
            return $this->combinedPage($placement, $requirement, $requirement->submission ?? new ProgressSubmission($defaults));
        }

        return view('internship.progress.edit', ['placement' => $placement, 'submission' => new ProgressSubmission($defaults),
            'requirements' => $placement->requirements()->where('kind', 'report')->whereDoesntHave('submission')->with('template')->orderBy('due_at')->get()]);
    }

    public function store(SaveProgressRequest $request, InternshipPlacement $placement, ProgressWorkflow $workflow)
    {
        $submission = $workflow->save($request->user(), $placement, $request->validated());

        return redirect()->route('submissions.show', $submission)->with('status', 'Work saved.');
    }

    public function show(ProgressSubmission $submission)
    {
        Gate::authorize('view', $submission);
        if (auth()->user()->role === UserRole::Student && $submission->usesReportAttachments()) {
            return $this->combinedPage($submission->placement, $submission->requirement, $submission);
        }
        $submission->load(['placement', 'requirement', 'attachments', 'versions.attachments', 'versions.reviews.reviewer']);

        return view('internship.progress.show', compact('submission'));
    }

    public function edit(ProgressSubmission $submission)
    {
        Gate::authorize('update', $submission);

        if ($submission->usesReportAttachments()) {
            abort_unless(in_array($submission->status, ['draft', 'changes_requested'], true), 403);

            return $this->combinedPage($submission->placement, $submission->requirement, $submission);
        }

        $submission->load('versions.reviews');

        return view('internship.progress.edit', ['submission' => $submission, 'placement' => $submission->placement,
            'requirements' => $submission->placement->requirements()->where('kind', 'report')
                ->where(fn ($query) => $query->whereDoesntHave('submission')->orWhere('id', $submission->submission_requirement_id))
                ->with('template')->orderBy('due_at')->get()]);
    }

    public function update(SaveProgressRequest $request, ProgressSubmission $submission, ProgressWorkflow $workflow)
    {
        $workflow->save($request->user(), $submission->placement, $request->validated(), $submission);

        return redirect()->route('submissions.show', $submission)->with('status', 'Work saved.');
    }

    public function review(Request $request, ProgressSubmission $submission, ProgressWorkflow $workflow)
    {
        Gate::authorize('review', $submission);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'changes_requested'])],
            'feedback' => ['required', 'string', 'max:10000'], 'version_id' => ['required', 'integer'],
        ]);
        $workflow->review($request->user(), $submission, $data);

        return back()->with('status', 'Feedback recorded.');
    }

    public function document(Request $request, ProgressSubmission $submission, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $submission);

        return $documents->respond($request, $submission->document_path, $submission->placement->student_id,
            $submission->original_name ?: 'report.'.strtolower(pathinfo((string) $submission->document_path, PATHINFO_EXTENSION)), route('submissions.show', $submission));
    }

    public function versionDocument(Request $request, ProgressSubmission $submission, SubmissionVersion $version, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $submission);
        abort_unless($version->progress_submission_id === $submission->id, 404);

        return $documents->respond($request, $version->document_path, $submission->placement->student_id,
            $version->original_name ?: 'report-revision-'.$version->revision.'.'.strtolower(pathinfo((string) $version->document_path, PATHINFO_EXTENSION)), route('submissions.show', $submission));
    }

    public function attachment(Request $request, ProgressSubmission $submission, SubmissionAttachment $attachment, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $submission);
        abort_unless($attachment->progress_submission_id === $submission->id && $attachment->is_current, 404);

        return $documents->respond($request, $attachment->document_path, $submission->placement->student_id, $attachment->original_name,
            $request->query('from') === 'edit' && $request->user()->can('update', $submission)
                && in_array($submission->status, ['draft', 'changes_requested'], true)
                ? route('submissions.edit', $submission) : route('submissions.show', $submission));
    }

    public function versionAttachment(Request $request, ProgressSubmission $submission, SubmissionVersion $version, SubmissionAttachment $attachment, PrivateDocumentService $documents)
    {
        Gate::authorize('view', $submission);
        abort_unless($version->progress_submission_id === $submission->id && $attachment->progress_submission_id === $submission->id
            && $version->attachments()->where('submission_attachments.id', $attachment->id)->exists(), 404);

        return $documents->respond($request, $attachment->document_path, $submission->placement->student_id,
            $attachment->original_name, route('submissions.show', $submission));
    }

    private function combinedPage(InternshipPlacement $placement, \App\Models\SubmissionRequirement $requirement, ProgressSubmission $submission)
    {
        $placement->load(['supervisor', 'session']);
        $submission->load(['attachments', 'versions.attachments', 'versions.reviews.reviewer']);

        return view('internship.progress.combined-edit', ['placement' => $placement,
            'requirement' => $requirement->load('assignment'), 'submission' => $submission,
            'canEdit' => $placement->lifecycle_status === 'active'
                && ! in_array($placement->session?->status, ['archived', 'deleted'], true)
                && (! $submission->exists || in_array($submission->status, ['draft', 'changes_requested'], true)),
        ]);
    }
}
