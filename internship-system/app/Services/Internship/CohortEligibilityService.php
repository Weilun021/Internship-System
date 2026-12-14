<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\InternshipPlacement;
use App\Models\StudentCohortExpiry;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Support\RecruitmentDates;
use App\Support\WorkflowRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class CohortEligibilityService
{
    public const NOTICE = 'You missed the deadline to secure an internship and submit the required placement documents. Your current cohort has been removed, and any Supervisor assignment for that cohort has ended. You can browse opportunities. Choose a future open cohort in Edit profile before applying or submitting placement documents.';

    public function refreshDueStudents(): void
    {
        User::where('role', UserRole::Student)->whereNotNull('training_session_id')
            ->whereHas('cohort', fn ($cohorts) => $cohorts->whereDate('starts_on', '<=', RecruitmentDates::today()))
            ->whereNotExists(fn ($placements) => $placements->selectRaw('1')->from('internship_placements')
                ->whereColumn('internship_placements.student_id', 'users.id')
                ->whereColumn('internship_placements.training_session_id', 'users.training_session_id'))
            ->select('users.*')->chunkById(100, function ($students): void {
                foreach ($students as $student) {
                    $this->refreshStudent($student);
                }
            });
    }

    public function refreshStudent(User $student): void
    {
        if ($student->role !== UserRole::Student || ! $student->training_session_id) {
            return;
        }
        DB::transaction(function () use ($student): void {
            $locked = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            if ($locked->role !== UserRole::Student || ! $locked->training_session_id) {
                return;
            }
            $cohort = TrainingSession::whereKey($locked->training_session_id)->lockForUpdate()->first();
            if (! $cohort?->starts_on || $cohort->starts_on->toDateString() > RecruitmentDates::today()) {
                return;
            }
            if (InternshipPlacement::where('student_id', $locked->id)->where('training_session_id', $cohort->id)->exists()) {
                return;
            }
            $cutoff = CarbonImmutable::parse($cohort->starts_on->toDateString(), 'Asia/Kuala_Lumpur')->utc();
            if ($this->hasTimelyRequest($locked, $cohort, $cutoff)) {
                return;
            }
            StudentCohortExpiry::firstOrCreate(['student_id' => $locked->id, 'training_session_id' => $cohort->id],
                ['expired_at' => now()]);
            $locked->forceFill(['training_session_id' => null])->save();
        }, 3);
        $student->refresh();
    }

    public function noticeFor(User $student): ?StudentCohortExpiry
    {
        if ($student->role !== UserRole::Student || $student->training_session_id !== null) {
            return null;
        }

        return StudentCohortExpiry::where('student_id', $student->id)->with('session')->latest('id')->first();
    }

    public function assertPlacementSubmission(User $student, ?InternshipApplication $application): void
    {
        WorkflowRules::check($student->training_session_id !== null,
            'Choose a future open cohort in Edit profile before submitting placement documents.', 'training_session_id');
        $cohortId = $application?->training_session_id ?? $student->training_session_id;
        WorkflowRules::check(! StudentCohortExpiry::where('student_id', $student->id)->where('training_session_id', $cohortId)->exists(),
            'This cohort has already started and its placement submission deadline was missed. Choose a future open cohort in Edit profile.', 'training_session_id');
        if ($application && ! $application->request_submitted_at) {
            WorkflowRules::check($application->session?->acceptsApplications() === true,
                'Submit the required placement documents before the cohort internship starts.', 'training_session_id');
        }
    }

    private function hasTimelyRequest(User $student, TrainingSession $cohort, CarbonImmutable $cutoff): bool
    {
        $requests = InternshipApplication::where('student_id', $student->id)->where('training_session_id', $cohort->id)
            ->whereNotNull('request_submitted_at')->whereNull('withdrawn_at')->where('student_decision', 'accepted')
            ->whereIn('company_response', ['accepted', 'external_offer'])
            ->whereIn('academic_decision', ['pending', 'changes_requested', 'approved'])->orderBy('id')->cursor();
        foreach ($requests as $request) {
            $timely = $request->request_submitted_at->lt($cutoff)
                || WorkflowEvent::where('internship_application_id', $request->id)->where('action', 'placement_requested')
                    ->where('created_at', '<', $cutoff)->exists();
            if ($timely && PlacementSubmissionService::complete($request)) {
                return true;
            }
        }

        return false;
    }
}
