<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Enums\UserRole;
use App\Http\UploadedFile;
use App\Models\InternshipPlacement;
use App\Models\ProgressReport;
use App\Models\ProgressSubmission;
use App\Models\SubmissionRequirement;
use App\Models\User;
use App\Patterns\Placement\PlacementContext;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class CombinedReportWorkflow
{
    public function __construct(private PrivateDocumentService $documents) {}

    public function save(User $student, InternshipPlacement $placement, array $data, ?ProgressSubmission $submission): ProgressSubmission
    {
        abort_unless($student->role === UserRole::Student && $placement->student_id === $student->id, 403);
        $newPaths = [];
        try {
            return DB::transaction(function () use ($student, $placement, $data, $submission, &$newPaths) {
                $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
                WorkflowRules::writable($placement->session);
                (new PlacementContext($placement))->assertCanSubmit();
                $requirement = SubmissionRequirement::whereKey($data['submission_requirement_id'])->lockForUpdate()->firstOrFail();
                WorkflowRules::check($requirement->internship_placement_id === $placement->id
                    && $requirement->kind === 'report' && $requirement->usesReportAttachments(), 'Choose the assigned reports for this placement.');
                $sections = $requirement->reportSections();
                WorkflowRules::check((int) ($data['assignment_revision'] ?? 0) === $requirement->assignment?->revision,
                    'The instructions or deadline changed. Refresh before saving.', 'assignment_revision');
                WorkflowRules::check(empty($data['document']) && empty($data['report_category']), 'Use the two report upload sections.');
                if ($submission) {
                    $submission = ProgressSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
                    WorkflowRules::check($submission->internship_placement_id === $placement->id
                        && $submission->submission_requirement_id === $requirement->id && $submission->report_category === $requirement->report_category
                        && in_array($submission->status, ['draft', 'changes_requested'], true), 'Only a draft or returned submission can be edited.');
                    WorkflowRules::check((int) ($data['edit_revision'] ?? -1) === (int) $submission->edit_revision,
                        'This submission changed. Refresh before saving.', 'edit_revision');
                } else {
                    WorkflowRules::check(! $requirement->submission()->exists(), 'This assignment already has a submission. Refresh the page.');
                    $submission = new ProgressReport(['internship_placement_id' => $placement->id,
                        'submission_requirement_id' => $requirement->id, 'report_category' => $requirement->report_category]);
                    $submission->edit_revision = 0;
                }
                $submission->title = $requirement->title;
                $submission->status = 'draft';
                $submission->edit_revision++;
                $submission->save();
                $current = $submission->attachments()->get();
                $remove = array_unique(array_map('intval', $data['remove_attachment_ids'] ?? []));
                WorkflowRules::check(count(array_diff($remove, $current->pluck('id')->all())) === 0,
                    'Choose files from your current submission.', 'remove_attachment_ids');
                foreach ($current->whereIn('id', $remove) as $file) {
                    $file->update(['is_current' => false]);
                }
                foreach (ProgressReport::FILE_LIMITS as $section => $limit) {
                    $uploads = $data[$section.'_files'] ?? [];
                    WorkflowRules::check(array_key_exists($section, $sections) || empty($uploads),
                        'Upload files only for this assigned report.', $section.'_files');
                    if (! array_key_exists($section, $sections)) continue;
                    WorkflowRules::check(is_array($uploads), 'Choose report files.', $section.'_files');
                    $retained = $current->where('report_section', $section)->whereNotIn('id', $remove)->count();
                    WorkflowRules::check($retained + count($uploads) <= $limit,
                        'Use up to '.$limit.' files for this report, including saved files.', $section.'_files');
                    foreach ($uploads as $upload) {
                        WorkflowRules::check($upload instanceof UploadedFile && $upload->isValid(), 'Choose a valid report file.', $section.'_files');
                        $extension = strtolower($upload->getClientOriginalExtension());
                        WorkflowRules::check(in_array($extension, ['pdf', 'docx'], true), 'Choose PDF or DOCX files.', $section.'_files');
                        $path = $this->documents->store($upload, $student->id, $extension, $section.'_files');
                        $newPaths[] = $path;
                        $submission->attachments()->create(['report_section' => $section, 'document_path' => $path,
                            'original_name' => PrivateDocumentService::originalName($upload, 'Report')]);
                    }
                }
                WorkflowRules::check(in_array($data['intent'] ?? '', ['save', 'submit'], true), 'Choose Save draft or Submit.');
                if ($data['intent'] === 'submit') {
                    $files = $submission->attachments()->get();
                    self::assertComplete($files, $sections);
                    ReportCorrectionGuard::assertChanged($submission, $files);
                    $submission->update(['status' => 'submitted', 'submitted_at' => now()]);
                    $version = $submission->versions()->create([
                        'revision' => ((int) $submission->versions()->max('revision')) + 1,
                        'content' => ['kind' => 'report', 'report_category' => $requirement->report_category, 'title' => $submission->title,
                            'assignment_title' => $requirement->assignment->title,
                            'description' => $requirement->description, 'due_at' => $requirement->due_at->toIso8601String(),
                            'assignment_revision' => $requirement->assignment->revision], 'created_at' => now(),
                    ]);
                    $version->attachments()->attach($files->pluck('id')->all());
                    app(UserAlertService::class)->send([$placement->supervisor_id], 'Report awaiting academic review', 'submissions.show', $submission->id, $student);
                }

                return ProgressSubmission::findOrFail($submission->id);
            });
        } catch (Throwable $error) {
            foreach ($newPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public static function assertComplete($files, array $sections = ProgressReport::FILE_LIMITS, bool $enforceLimits = true): void
    {
        foreach ($sections as $section => $limit) {
            $sectionFiles = $files->where('report_section', $section);
            WorkflowRules::check($sectionFiles->count() > 0 && (! $enforceLimits || $sectionFiles->count() <= $limit),
                count($sections) === 2 ? 'Attach both the Progress report and Final report before submitting.' : 'Attach the required report before submitting.', $section.'_files');
        }
        foreach ($files as $file) {
            WorkflowRules::check(array_key_exists($file->report_section, $sections), 'This file belongs to another report section.');
            WorkflowRules::check(Storage::disk('local')->exists($file->document_path), 'A report file is missing. Upload it again.');
        }
    }
}
