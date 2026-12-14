<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Enums\UserRole;
use App\Models\ApplicationDocument;
use App\Models\Company;
use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;
use App\Models\InternshipPlacement;
use App\Models\SupervisorAssignment;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\WorkflowEvent;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use App\Support\StudentInternshipPeriod;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class PlacementSubmissionService
{
    public static function activePlacement(User $student): ?InternshipPlacement
    {
        return InternshipPlacement::where('student_id', $student->id)
            ->where('lifecycle_status', 'active')->latest('id')->first();
    }

    public static function acceptedOffers(User $student)
    {
        return InternshipApplication::where('student_id', $student->id)->where('offer_source', '!=', 'external')
            ->withoutMissedCohorts()
            ->where('company_response', 'accepted')->where('student_decision', 'accepted')->whereNull('withdrawn_at')
            ->whereIn('academic_decision', ['pending', 'changes_requested'])->whereDoesntHave('placement')
            ->whereHas('session', fn ($cohort) => $cohort->whereNotIn('status', ['archived', 'deleted']))
            ->with(['opportunity.company', 'session'])
            ->withMax(['documents as current_offer_version' => fn ($documents) => $documents->where('kind', 'company_offer')], 'id')
            ->latest('id')->limit(200)->get();
    }

    public static function requestedPeriod(InternshipApplication $application): ?array
    {
        $details = $application->placement_details ?? [];
        $start = $details['proposed_start'] ?? $application->proposed_start?->toDateString();
        $end = $details['proposed_end'] ?? $application->proposed_end?->toDateString();
        foreach ([$start, $end] as $value) {
            if (! is_string($value) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
                return null;
            }
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (! $date || $date->format('Y-m-d') !== $value) {
                return null;
            }
        }

        return is_string($start) && is_string($end) && $end >= $start ? ['start' => $start, 'end' => $end] : null;
    }

    public static function period(User $student, ?InternshipApplication $application = null): ?array
    {
        if ($application && $application->offer_source !== 'external') {
            if ($application->company_response !== 'accepted' || $application->student_decision !== 'accepted') {
                return null;
            }
            $start = $application->proposed_start?->toDateString();
            $end = $application->proposed_end?->toDateString();

            return $start && $end && $end >= $start ? ['start' => $start, 'end' => $end] : null;
        }

        return StudentInternshipPeriod::forCohort($application ? $application->session : $student->cohort);
    }

    public function submit(User $student, array $data, ?InternshipApplication $application = null): InternshipApplication
    {
        abort_unless($student->role === UserRole::Student, 403);
        app(CohortEligibilityService::class)->refreshStudent($student);
        $paths = [];
        try {
            return DB::transaction(function () use ($student, $data, $application, &$paths) {
                $student = User::whereKey($student->id)->lockForUpdate()->firstOrFail();
                WorkflowRules::check(! self::activePlacement($student),
                    'You already have an active placement. You cannot submit another placement.');
                WorkflowRules::studentReady($student);
                if (! empty($data['accepted_offer_id'])) {
                    WorkflowRules::check(! $application || ($application->offer_source !== 'external'
                        && $application->id === (int) $data['accepted_offer_id']), 'Use the offer linked to this application.', 'accepted_offer_id');
                    $application = InternshipApplication::where('student_id', $student->id)
                        ->where('offer_source', '!=', 'external')->findOrFail($data['accepted_offer_id']);
                }
                app(CohortEligibilityService::class)->assertPlacementSubmission($student, $application);
                if (! empty($data['registered_company_id'])) {
                    $registered = Company::whereKey($data['registered_company_id'])->where('verification_status', 'approved')
                        ->whereHas('contact', fn ($query) => $query->where('role', UserRole::Company)->where('status', 'active'))->first();
                    WorkflowRules::check($registered && $registered->name === $data['company_name'], 'Select an approved Company or enter an external Company name.', 'company_name');
                }
                if ($application) {
                    $application = InternshipApplication::whereKey($application->id)->lockForUpdate()->firstOrFail();
                    abort_unless($application->student_id === $student->id, 403);
                    app(CohortEligibilityService::class)->assertPlacementSubmission($student, $application);
                    WorkflowRules::writable($application->session);
                    WorkflowRules::check(! $application->placement()->exists()
                        && in_array($application->academic_decision, ['pending', 'changes_requested'], true)
                        && $application->student_decision === 'accepted'
                        && ($application->offer_source === 'external' || ($application->company_response === 'accepted'
                            && $application->offer_letter_path && Storage::disk('local')->exists($application->offer_letter_path))),
                        'Accept a current offer before submitting placement details.');
                    WorkflowRules::check($application->offer_source === 'external' || (mb_strtolower(trim($data['company_name'])) === mb_strtolower($application->opportunity->company->name)
                        && $data['position'] === $application->opportunity->title),
                        'Use the Company name on the accepted offer.', 'company_name');
                    if ($application->offer_source !== 'external' && isset($data['accepted_offer_version'])) {
                        WorkflowRules::check((int) $data['accepted_offer_version'] === (int) $application->documents()->where('kind', 'company_offer')->max('id'),
                            'The accepted offer has changed. Refresh and select the current offer.', 'accepted_offer_id');
                    }
                } else {
                    $session = TrainingSession::whereKey($student->training_session_id)->lockForUpdate()->firstOrFail();
                    WorkflowRules::check($session->acceptsApplications(),
                        'New placement requests must be submitted before your cohort internship starts.');
                    WorkflowRules::check(! InternshipApplication::where('student_id', $student->id)
                        ->where('training_session_id', $session->id)->where('offer_source', 'external')
                        ->whereNotIn('academic_decision', ['rejected'])
                        ->where(fn ($query) => $query->whereDoesntHave('placement')->orWhereHas('placement',
                            fn ($placement) => $placement->whereNotIn('lifecycle_status', ['completed', 'terminated'])))
                        ->exists(), 'An external placement request already exists for this cohort. Open it to make corrections.');
                    $company = Company::create(['name' => $data['company_name'], 'address' => $data['address']]);
                    $opportunity = InternshipOpportunity::create([
                        'company_id' => $company->id, 'training_session_id' => $session->id,
                        'title' => $data['position'], 'location' => $data['address'], 'description' => 'Student-supplied external placement',
                        'status' => 'external', 'allowance' => $data['monthly_allowance'],
                    ]);
                    $assignment = SupervisorAssignment::where('student_id', $student->id)->where('training_session_id', $session->id)->first();
                    $application = InternshipApplication::create([
                        'student_id' => $student->id, 'internship_opportunity_id' => $opportunity->id,
                        'training_session_id' => $session->id, 'supervisor_id' => $assignment?->supervisor_id,
                        'offer_source' => 'external', 'company_response' => 'external_offer', 'student_decision' => 'accepted',
                    ]);
                }
                $session = TrainingSession::whereKey($application->training_session_id)->lockForUpdate()->first();
                $application->setRelation('session', $session);
                $period = $application->offer_source === 'external'
                    ? StudentInternshipPeriod::forCohort($session) : StudentInternshipPeriod::forApplication($application);
                $external = $application->offer_source === 'external';
                WorkflowRules::check($period !== null, $external
                    ? 'Your cohort needs valid internship dates. Contact Admin.'
                    : 'Accept a current Company offer with valid internship dates before submitting placement details.', 'proposed_start');
                StudentInternshipPeriod::assertPeriodCovered($period, $data['proposed_start'] ?? '', $data['proposed_end'] ?? '');
                if ($application->offer_source === 'external') {
                    $application->opportunity->company->update(['name' => $data['company_name'], 'address' => $data['address']]);
                    $application->opportunity->update(['title' => $data['position'], 'location' => $data['address'], 'allowance' => $data['monthly_allowance']]);
                }
                $application->placement_details = collect($data)->only([
                    'company_name', 'address', 'position', 'monthly_allowance', 'company_supervisor_name', 'company_supervisor_email', 'registered_company_id',
                    'proposed_start', 'proposed_end',
                ])->all();
                foreach (self::DOCUMENTS as $field => $label) {
                    if (isset($data[$field])) {
                        $path = app(PrivateDocumentService::class)->store($data[$field], $student->id);
                        $paths[] = $path;
                        $application->{$field.'_path'} = $path;
                        ApplicationDocument::create(['internship_application_id' => $application->id, 'uploaded_by' => $student->id,
                            'kind' => $field, 'document_path' => $path,
                            'original_name' => PrivateDocumentService::originalName($data[$field], $label)]);
                    }
                }
                WorkflowRules::check(self::complete($application), 'Upload Company acceptance, Parent acknowledgement and Letter of indemnity.');
                if ($external) {
                    $application->fill(['proposed_start' => $data['proposed_start'], 'proposed_end' => $data['proposed_end']]);
                }
                $application->fill(['academic_decision' => 'pending', 'academic_reviewed_by' => null, 'academic_reviewed_at' => null,
                    'request_submitted_at' => now()])->save();
                WorkflowEvent::create(['actor_id' => $student->id, 'internship_application_id' => $application->id,
                    'action' => 'placement_requested', 'created_at' => now()]);
                app(UserAlertService::class)->send(array_filter([$student->id, $application->supervisor_id]),
                    'Placement request submitted', 'applications.show', $application->id, $student);

                return $application;
            });
        } catch (Throwable $error) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
    }

    public const DOCUMENTS = [
        'acceptance_form' => 'Company acceptance', 'parent_acknowledgement' => 'Parent acknowledgement',
        'indemnity' => 'Letter of indemnity', 'hired_evidence' => 'Hired evidence',
    ];

    public static function complete(InternshipApplication $application): bool
    {
        if (! $application->placement_details || ! self::requestedPeriod($application)) {
            return false;
        }
        foreach (['acceptance_form', 'parent_acknowledgement', 'indemnity'] as $field) {
            $path = $application->{$field.'_path'};
            if (! $path || ! preg_match('#\Ainternship-documents/'.$application->student_id.'/[a-f0-9-]{36}\.pdf\z#', $path)
                || ! Storage::disk('local')->exists($path)) {
                return false;
            }
        }

        return true;
    }
}
