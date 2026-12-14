<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Gate;
use App\Core\Storage;
use App\Enums\UserRole;
use App\Models\ApplicationDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;
use App\Models\InternshipPlacement;
use App\Models\StudentResume;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Notifications\RecruitmentUpdate;
use App\Services\Integration\ModuleClient;
use App\Services\Notifications\UserAlertService;
use App\Support\CandidateProfile;
use App\Support\RecruitmentDates;
use App\Support\StudentInternshipPeriod;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class ApplicationWorkflow
{
    public function __construct(private ModuleClient $client, private PrivateDocumentService $documents) {}

    public static function canShortlist(InternshipApplication $application): bool
    {
        return $application->company_response === 'pending'
            && $application->interviews()->where('status', 'completed')->exists();
    }

    public static function canOffer(InternshipApplication $application): bool
    {
        return ($application->company_response === 'shortlisted'
            || ($application->company_response === 'accepted' && $application->academic_decision === 'changes_requested'))
            && ! $application->interviews()->where('status', 'scheduled')->exists();
    }

    public function apply(User $student, InternshipOpportunity $opportunity, array $data): InternshipApplication
    {
        abort_unless($student->role === UserRole::Student, 403);
        app(CohortEligibilityService::class)->refreshStudent($student);
        WorkflowRules::studentReady($student);
        $remote = $this->client->get('/api/v1/opportunities/'.$opportunity->id.'/eligibility', $student, 'applications');
        WorkflowRules::check(($remote['opportunityId'] ?? null) === $opportunity->id && ($remote['eligible'] ?? null) === true,
            'This opportunity is not available.');

        return DB::transaction(function () use ($student, $opportunity, $data) {
            $student = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::studentReady($student);
            $session = TrainingSession::whereKey($student->training_session_id)->lockForUpdate()->firstOrFail();
            $student->setRelation('cohort', $session);
            WorkflowRules::check($session->acceptsApplications(), 'New applications close when your cohort internship starts.');
            $opportunity = InternshipOpportunity::whereKey($opportunity->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check(! isset($data['opportunity_version'])
                || hash_equals(\App\Support\OpportunitySnapshot::version($opportunity), $data['opportunity_version']),
                'This opportunity has changed. Refresh its details and review the current questions before applying.', 'opportunity_version');
            WorkflowRules::check($opportunity->eligible(), 'This opportunity is no longer available.');
            WorkflowRules::check(! InternshipApplication::where('student_id', $student->id)
                ->where('internship_opportunity_id', $opportunity->id)->exists(), 'You have already applied.');
            $resume = StudentResume::where('user_id', $student->id)->findOrFail($data['student_resume_id']);
            $assignment = SupervisorAssignment::where('student_id', $student->id)
                ->where('training_session_id', $student->training_session_id)->first();
            $answer = \App\Support\ApplicationQuestions::answer($opportunity->application_question, $data);
            $application = InternshipApplication::create([
                'application_answer' => $answer,
                'student_id' => $student->id, 'internship_opportunity_id' => $opportunity->id,
                'training_session_id' => $student->training_session_id, 'supervisor_id' => $assignment?->supervisor_id,
                'candidate_snapshot' => CandidateProfile::snapshot($student) + ['opportunity' => \App\Support\OpportunitySnapshot::capture($opportunity, 'application')],
                'student_resume_id' => $resume->id,
            ]);
            $this->event($student, $application, 'application_submitted');

            return $application;
        }, 3);
    }

    public function respond(User $company, InternshipApplication $application, array $data): void
    {
        Gate::forUser($company)->authorize('companyResponse', $application);
        $path = null;
        try {
            DB::transaction(function () use ($company, $application, $data, &$path): void {
                $student = $data['company_response'] === 'accepted'
                    ? User::whereKey($application->student_id)->lockForUpdate()->firstOrFail() : null;
                $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                if ($student) {
                    $application->setRelation('student', $student);
                }
                WorkflowRules::writable($application->session);
                WorkflowRules::check(! $application->withdrawn_at && ! $application->placement()->exists()
                    && (in_array($application->company_response, ['pending', 'shortlisted'], true)
                        || $application->academic_decision === 'changes_requested'), 'This response is final.');
                $values = ['company_response' => $data['company_response']];
                WorkflowRules::check(blank($data['offer_due_at'] ?? null), 'Offer response deadlines are no longer used.', 'offer_due_at');
                if ($data['company_response'] === 'shortlisted') {
                    WorkflowRules::check(self::canShortlist($application), 'Complete the interview first, then shortlist this candidate.', 'company_response');
                }
                if ($application->company_response === 'accepted') {
                    $values += [
                        'student_decision' => 'pending', 'request_submitted_at' => null, 'agreement_path' => null, 'placement_details' => null,
                        'acceptance_form_path' => null, 'parent_acknowledgement_path' => null, 'indemnity_path' => null, 'hired_evidence_path' => null,
                        'academic_decision' => 'pending', 'academic_comment' => null,
                        'academic_reviewed_by' => null, 'academic_reviewed_at' => null,
                    ];
                }
                if ($data['company_response'] === 'accepted') {
                    WorkflowRules::check(self::canOffer($application),
                        'Shortlist after the interview, and complete or cancel any remaining scheduled interviews before sending an offer.', 'company_response');
                    WorkflowRules::check(RecruitmentDates::dateAllowed($data['proposed_start']),
                        'Choose today or a future start date for the new offer.', 'proposed_start');
                    WorkflowRules::check($data['proposed_end'] >= $data['proposed_start'],
                        'The offer end date cannot be before the start date.', 'proposed_end');
                    StudentInternshipPeriod::assertCovered($application, $data['proposed_start'], $data['proposed_end']);
                    WorkflowRules::check(($data['letter_method'] ?? 'upload') === 'upload', 'Upload a signed PDF offer letter.', 'letter_method');
                    WorkflowRules::check(isset($data['document']) && $data['document'] instanceof \App\Http\UploadedFile,
                        'Upload the signed offer letter PDF.', 'document');
                    $path = $this->documents->store($data['document'], $application->student_id);
                    $this->recordDocument($company, $application, 'company_offer', $path, $data['document']);
                    $advertised = \App\Support\OpportunitySnapshot::forApplication($application);
                    $values += ['offer_letter_path' => $path, 'proposed_start' => $data['proposed_start'], 'proposed_end' => $data['proposed_end'],
                        'offered_at' => now(), 'offer_due_at' => null, 'offer_summary' => ['monthly_allowance' => $advertised['allowance'] ?? null],
                        'student_decision' => 'pending', 'request_submitted_at' => null,
                        'agreement_path' => null, 'placement_details' => null,
                        'acceptance_form_path' => null, 'parent_acknowledgement_path' => null, 'indemnity_path' => null, 'hired_evidence_path' => null, 'academic_comment' => null,
                        'academic_decision' => 'pending', 'academic_reviewed_by' => null, 'academic_reviewed_at' => null];
                }
                if ($data['company_response'] === 'rejected') {
                    $application->interviews()->where('status', 'scheduled')->update(['status' => 'cancelled']);
                }
                if ($application->company_response === 'accepted' && $data['company_response'] !== 'accepted') {
                    $values += ['offer_letter_path' => null, 'proposed_start' => null, 'proposed_end' => null, 'offered_at' => null, 'offer_due_at' => null, 'offer_summary' => null];
                }
                $application->update($values);
                $this->event($company, $application, $data['company_response'] === 'accepted' ? 'offer_sent' : 'company_'.$data['company_response']);
                if ($data['company_response'] === 'accepted') {
                    $application->student->notify(new RecruitmentUpdate($application->id, 'Internship offer available'));
                }
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public function decideOffer(User $student, InternshipApplication $application, array $data): void
    {
        Gate::forUser($student)->authorize('studentDecision', $application);
        $path = null;
        try {
            DB::transaction(function () use ($student, $application, $data, &$path): void {
                $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                WorkflowRules::writable($application->session);
                WorkflowRules::check($application->company_response === 'accepted' && $application->student_decision === 'pending'
                    && ! $application->placement()->exists() && $this->hasLetter($application), 'An undecided company offer and letter are required.');
                WorkflowRules::check(! $application->offerExpired(), 'The historical response deadline for this offer has passed.');
                if (isset($data['offer_version'])) {
                    WorkflowRules::check((int) $data['offer_version'] === (int) $application->documents()->where('kind', 'company_offer')->max('id'),
                        'The offer has changed. Review the current letter before responding.');
                }
                if (isset($data['signed_acceptance'])) {
                    $path = $this->documents->store($data['signed_acceptance'], $student->id, 'pdf', 'signed_acceptance');
                    $this->recordDocument($student, $application, 'signed_acceptance', $path, $data['signed_acceptance']);
                }
                $application->update(['student_decision' => $data['student_decision']]);
                $this->event($student, $application, 'student_'.$data['student_decision']);
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public function requestPlacement(User $student, InternshipApplication $application, array $data): void
    {
        app(PlacementSubmissionService::class)->submit($student, $data, $application);
    }

    public function review(User $supervisor, InternshipApplication $application, array $data): void
    {
        app(CohortEligibilityService::class)->refreshStudent($application->student);
        Gate::forUser($supervisor)->authorize('review', $application);
        DB::transaction(function () use ($supervisor, $application, $data): void {
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($supervisor)->authorize('review', $application);
            WorkflowRules::writable($application->session);
            WorkflowRules::matchingFaculty($application->student, $supervisor);
            WorkflowRules::check(($application->company_response === 'accepted' || $application->offer_source === 'external')
                && $application->student_decision === 'accepted' && $application->request_submitted_at
                && $application->academic_decision === 'pending' && $this->hasLetter($application)
                && PlacementSubmissionService::complete($application)
                && ! $application->placement()->exists(), 'Review requires a submitted, accepted placement request.');
            $application->update(['academic_decision' => $data['academic_decision'], 'academic_comment' => $data['academic_comment'] ?? null,
                'academic_reviewed_by' => $supervisor->id, 'academic_reviewed_at' => now()]);
            $this->event($supervisor, $application, 'supervisor_'.$data['academic_decision']);
        });
    }

    public function confirm(User $admin, InternshipApplication $application, array $data = []): InternshipPlacement
    {
        Gate::forUser($admin)->authorize('confirm', $application);
        app(CohortEligibilityService::class)->refreshStudent($application->student);
        WorkflowRules::check(! $application->hasMissedCohort(), 'This Student missed the cohort placement deadline. A new cohort and placement request are required.');
        WorkflowRules::check($application->supervisor_id !== null, 'Assign a Supervisor before academic review.');
        $remote = $this->client->get('/api/v1/accounts/'.$application->supervisor_id.'/eligibility', $admin, 'applications');
        WorkflowRules::check(($remote['accountId'] ?? null) === $application->supervisor_id
            && ($remote['role'] ?? null) === 'supervisor' && ($remote['eligible'] ?? null) === true, 'The assigned Supervisor is unavailable.');

        return DB::transaction(function () use ($admin, $application) {
            $student = User::whereKey($application->student_id)->lockForUpdate()->firstOrFail();
            $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($application->session);
            WorkflowRules::check(! $application->hasMissedCohort(), 'This Student missed the cohort placement deadline. A new cohort and placement request are required.');
            $supervisor = User::whereKey($application->supervisor_id)->lockForUpdate()->firstOrFail();
            WorkflowRules::matchingFaculty($student, $supervisor);
            $company = $application->opportunity->company;
            WorkflowRules::check(($application->company_response === 'accepted' || $application->offer_source === 'external') && $application->student_decision === 'accepted'
                && $application->academic_decision === 'approved' && $application->academic_reviewed_by === $supervisor->id
                && $application->request_submitted_at && $this->hasLetter($application) && PlacementSubmissionService::complete($application)
                && $application->proposed_start && $application->proposed_end && ! $application->placement()->exists(),
                'Confirmation requires Supervisor approval of the accepted offer and all required placement documents.');
            WorkflowRules::check(WorkflowRules::eligible($student, UserRole::Student)
                && WorkflowRules::eligible($supervisor, UserRole::Supervisor)
                && ($application->offer_source === 'external' || ($company->contact && WorkflowRules::eligible($company->contact, UserRole::Company) && $company->verification_status === 'approved')),
                'A placement participant is unavailable.');
            $period = PlacementSubmissionService::requestedPeriod($application);
            WorkflowRules::check($period !== null, 'Submit a valid placement period before confirmation.');
            StudentInternshipPeriod::assertPeriodCovered($application->offer_source === 'external'
                ? StudentInternshipPeriod::forCohort($application->session) : StudentInternshipPeriod::forApplication($application),
                $period['start'], $period['end']);
            $conflict = InternshipPlacement::where('student_id', $student->id)->whereNotIn('lifecycle_status', ['completed', 'terminated'])
                ->where(function ($query) use ($application, $period): void {
                    $query->where(fn ($dates) => $dates->whereDate('starts_on', '<=', $period['end'])
                        ->whereDate('ends_on', '>=', $period['start']));
                    if ($application->training_session_id) {
                        $query->orWhere('training_session_id', $application->training_session_id);
                    }
                })->exists();
            WorkflowRules::check(! $conflict, 'This Student already has an overlapping placement.');
            $placement = InternshipPlacement::create([
                'internship_application_id' => $application->id, 'student_id' => $student->id, 'company_id' => $company->id,
                'supervisor_id' => $supervisor->id, 'training_session_id' => $application->training_session_id,
                'training_period' => $application->session?->name ?? 'Legacy internship',
                'starts_on' => $period['start'], 'ends_on' => $period['end'],
                'lifecycle_status' => 'confirmed', 'confirmed_by' => $admin->id, 'confirmed_at' => now(),
            ]);
            $this->event($admin, $application, 'placement_confirmed', $placement);

            return $placement;
        }, 3);
    }

    private function hasLetter(InternshipApplication $application): bool
    {
        return $application->offer_source === 'external' ? PlacementSubmissionService::complete($application) : $application->offer_letter_path && Storage::disk('local')->exists($application->offer_letter_path);
    }

    private function recordDocument(User $actor, InternshipApplication $application, string $kind, string $path, \App\Http\UploadedFile $file): void
    {
        ApplicationDocument::create(['internship_application_id' => $application->id, 'uploaded_by' => $actor->id,
            'kind' => $kind, 'document_path' => $path, 'original_name' => PrivateDocumentService::originalName($file, $kind)]);
    }

    private function event(User $actor, InternshipApplication $application, string $action, ?InternshipPlacement $placement = null): void
    {
        WorkflowEvent::create(['actor_id' => $actor->id, 'internship_application_id' => $application->id,
            'internship_placement_id' => $placement?->id, 'action' => $action, 'created_at' => now()]);
        $title = $action === 'company_rejected' ? 'Application rejected' : ucfirst(str_replace('_', ' ', $action));
        app(UserAlertService::class)->send(array_filter([$application->student_id, $application->supervisor_id,
            $application->opportunity->company->user_id]), $title, 'applications.show', $application->id, $actor);
        if ($action === 'supervisor_approved') {
            app(UserAlertService::class)->send(User::where('role', UserRole::Admin)->where('status', 'active')->pluck('id')->all(),
                'Placement ready for confirmation', 'applications.show', $application->id, $actor);
        }
    }
}
