<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Core\Storage;
use App\Enums\UserRole;
use App\Models\InternshipPlacement;
use App\Models\ProgressReport;
use App\Models\ProgressSubmission;
use App\Models\SubmissionRequirement;
use App\Models\SubmissionReview;
use App\Models\User;
use App\Patterns\Placement\PlacementContext;
use App\Services\Integration\ModuleClient;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use App\Validation\ValidationException;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class ProgressWorkflow
{
    public function __construct(private ModuleClient $client, private PrivateDocumentService $documents) {}

    public function save(User $student, InternshipPlacement $placement, array $data, ?ProgressSubmission $submission = null): ProgressSubmission
    {
        abort_unless($student->role === UserRole::Student && $placement->student_id === $student->id, 403);
        $this->require(($data['kind'] ?? null) === 'report',
            'Choose Progress report or Final report.');
        $this->require(! empty($data['submission_requirement_id']), 'Choose an assigned report deadline.');
        $remote = $this->client->get('/api/v1/placements/'.$placement->id.'/assessment-context', $student, 'progress');
        $this->require(($remote['placementId'] ?? null) === $placement->id && ($remote['studentId'] ?? null) === $student->id
            && ($remote['lifecycleStatus'] ?? null) === 'active', 'An active placement is required.');
        if (SubmissionRequirement::find($data['submission_requirement_id'])?->usesReportAttachments()) {
            return (new CombinedReportWorkflow($this->documents))->save($student, $placement, $data, $submission);
        }
        $this->require(empty($data['interim_files']) && empty($data['final_files']) && empty($data['remove_attachment_ids']),
            'Use the saved report assignment format.');
        $newPath = null;
        $oldPath = null;
        try {
            $saved = DB::transaction(function () use ($student, $placement, $data, $submission, &$newPath, &$oldPath) {
                $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
                WorkflowRules::writable($placement->session);
                (new PlacementContext($placement))->assertCanSubmit();
                $requirement = SubmissionRequirement::whereKey($data['submission_requirement_id'])->lockForUpdate()->firstOrFail();
                $this->require($requirement->internship_placement_id === $placement->id && $requirement->kind === 'report',
                    'Choose an assigned report deadline for this placement.');
                $category = $data['report_category'] ?? $requirement->report_category;
                $this->require(array_key_exists($category ?? '', ProgressReport::CATEGORIES), 'Choose Progress report or Final report.');
                $this->require($requirement->report_category === null || $requirement->report_category === $category,
                    'The report type must match the assigned deadline.');
                if ($submission) {
                    $submission = ProgressSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                    $this->require($submission->internship_placement_id === $placement->id && $submission->kind === 'report'
                        && in_array($submission->status, ['draft', 'changes_requested'], true), 'Only a draft or returned report can be edited.');
                    $this->require((int) $submission->submission_requirement_id === (int) $requirement->id,
                        'The assigned report deadline cannot be changed.');
                    $this->require($submission->report_category === $category, 'The report type cannot be changed.');
                } else {
                    $submission = new ProgressReport;
                    $submission->internship_placement_id = $placement->id;
                    $submission->kind = 'report';
                }
                $this->require(! ProgressSubmission::where('submission_requirement_id', $requirement->id)
                    ->when($submission->exists, fn ($query) => $query->where('id', '!=', $submission->id))->exists(),
                    'This report deadline already has a submission.');
                $submission->title = $data['title'] ?? $requirement->title;
                $submission->submission_requirement_id = $requirement->id;
                $submission->report_category = $category;
                if (isset($data['document'])) {
                    $extension = strtolower($data['document']->getClientOriginalExtension());
                    $this->require(in_array($extension, ['pdf', 'docx'], true), 'Upload a PDF or Word (.docx) report up to 10 MB.');
                    $newPath = $this->documents->store($data['document'], $student->id, $extension);
                    $oldPath = $submission->document_path;
                    $submission->document_path = $newPath;
                    $submission->original_name = PrivateDocumentService::originalName($data['document'], 'Report');
                }
                $submission->status = 'draft';
                if ($data['intent'] === 'submit') {
                    $this->require($submission->document_path !== null && Storage::disk('local')->exists($submission->document_path),
                        'Upload the PDF or Word (.docx) report before submitting.');
                    ReportCorrectionGuard::assertChanged($submission);
                    $submission->status = 'submitted';
                    $submission->submitted_at = now();
                }
                $submission->save();
                if ($data['intent'] === 'submit') {
                    $submission->versions()->create([
                        'revision' => ((int) $submission->versions()->max('revision')) + 1,
                        'content' => $submission->only(['kind', 'title', 'report_category']),
                        'document_path' => $submission->document_path, 'original_name' => $submission->original_name, 'created_at' => now(),
                    ]);
                    app(UserAlertService::class)->send([$placement->supervisor_id],
                        'Report awaiting academic review', 'submissions.show', $submission->id, $student);
                }

                return $submission;
            });
        } catch (Throwable $error) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $error;
        }
        if ($oldPath && ! $saved->versions()->where('document_path', $oldPath)->exists()) {
            Storage::disk('local')->delete($oldPath);
        }

        return $saved;
    }

    public function review(User $supervisor, ProgressSubmission $submission, array $data): void
    {
        Gate::forUser($supervisor)->authorize('review', $submission);
        DB::transaction(function () use ($supervisor, $submission, $data): void {
            $submission = ProgressSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($supervisor)->authorize('review', $submission);
            WorkflowRules::writable($submission->placement->session);
            $latest = $submission->versions()->latest('revision')->first();
            $this->require($submission->status === 'submitted' && $latest && $latest->id === (int) $data['version_id'],
                'This version is no longer awaiting review. Refresh the page.');
            if ($submission->usesReportAttachments() && $data['decision'] === 'approved') {
                CombinedReportWorkflow::assertComplete($latest->attachments, $submission->reportSections(), enforceLimits: false);
            }
            SubmissionReview::create([
                'submission_version_id' => $latest->id, 'reviewer_id' => $supervisor->id,
                'decision' => $data['decision'], 'feedback' => $data['feedback'], 'created_at' => now(),
            ]);
            $submission->update(['status' => $data['decision']]);
            app(UserAlertService::class)->send([$submission->placement->student_id],
                ucfirst($submission->kind).($data['decision'] === 'changes_requested' ? ' corrections requested' : ' approved'),
                'submissions.show', $submission->id, $supervisor);
            if ($data['decision'] === 'approved') {
                app(\App\Services\Assessment\AssessmentService::class)->notifyReady($submission->placement);
            }
        });
    }

    private function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['submission' => $message]);
        }
    }
}

