<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Setup;

use App\Core\Storage;
use App\Models\{AssessmentResult, AssessmentScheme, Company,
    InternshipApplication, InternshipEvaluation, InternshipOpportunity, InternshipPlacement, RecordChange,
    ReportAssignment, StudentResume, SubmissionAttachment, SubmissionRequirement,
    ProgressSubmission, SupervisionMeeting, SupervisorAssignment, SupervisorCapacity,
    TrainingSession, User, WorkflowEvent};
use App\Patterns\Assessment\{AcademicMarksStrategy, AssessmentContext};
use App\Services\Internship\PlacementSubmissionService;
use App\Services\Reporting\{StaffReportCatalogue, StaffReportService};
use App\Support\CandidateProfile;
use Carbon\CarbonImmutable;
use Dompdf\Dompdf;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

/** Operator-created synthetic fixtures; never invoked by a public request. */
final class DemoDataImporter
{
    private const BATCH = 'demo120-v1';
    private const DIRECTORY = 'demo-data/demo120-v1';
    private const ROLES = ['student' => 90, 'company' => 18, 'supervisor' => 10, 'admin' => 2];
    private array $files = [];
    private array $credentials = [];
    private array $pdfs = [];
    private array $cohorts = [];
    private array $admins = [];
    private array $supervisors = [];
    private array $companies = [];
    private array $opportunities = [];
    private array $assignments = [];
    private array $schemes = [];
    private array $originalIds = [];

    public function plan(): array
    {
        $today = CarbonImmutable::today('Asia/Kuala_Lumpur');
        return ['batch' => self::BATCH, 'accounts' => self::ROLES, 'total_accounts' => 120,
            'cohorts' => [
                'past' => [$today->subMonthsNoOverflow(6)->toDateString(), $today->subMonthsNoOverflow(3)->toDateString()],
                'current' => [$today->subMonthNoOverflow()->toDateString(), $today->addMonthsNoOverflow(2)->toDateString()],
                'future' => [$today->addMonthNoOverflow()->toDateString(), $today->addMonthsNoOverflow(4)->toDateString()],
            ], 'related_records' => ['opportunities' => 54, 'applications' => 120, 'placements' => 72,
                'report_requirements' => 216, 'evaluations' => 44, 'results' => 34, 'released_results' => 24],
            'emails' => 'Reserved @example.test addresses; no email or notification is sent.',
            'credentials_file' => Storage::disk()->path(self::DIRECTORY.'/accounts.csv'),
            'date_note' => 'Dates are based on Malaysia time at first import. Reruns preserve them.'];
    }

    public function import(callable $progress): array
    {
        $this->assertLocal();
        $lock = DB::selectOne('SELECT GET_LOCK(?, 0) AS acquired', [self::BATCH]);
        $this->check((int) $lock->acquired === 1, 'Another demo import is running. Try again after it finishes.');
        try {
            $existing = $this->users()->count();
            if ($existing > 0) {
                $this->check($existing === 120 && Storage::disk()->exists(self::DIRECTORY.'/manifest.json'),
                    'The demo namespace is partly occupied. No records were changed. Resolve the conflict before importing.');
                return ['import' => 'Already imported; no duplicates added.', 'verification' => $this->verify()];
            }
            $this->check(! TrainingSession::where('name', 'like', '[DEMO120]%')->exists()
                && ! Company::where('registration_number', 'like', '900120%')->exists()
                && ! User::withTrashed()->whereBetween('student_id', ['9910001', '9910090'])->exists(),
                'A demo cohort, registration number or student ID already exists. No records were changed.');
            $this->check(! Storage::disk()->exists(self::DIRECTORY.'/manifest.json')
                && ! Storage::disk()->exists(self::DIRECTORY.'/accounts.csv'),
                'Private demo import files already exist. Preserve them and resolve the conflict first.');
            $before = $this->existingFingerprint();
            DB::beginTransaction();
            try {
                $progress('Creating 120 accounts with separate passwords...');
                $this->createStaffAndCohorts();
                $this->createCompanies();
                $progress('Creating applications, placements and private sample PDFs...');
                $this->createStudents();
                $progress('Checking cohort retention and report calculations...');
                $this->check($before === $this->existingFingerprint(), 'An existing record changed; import rolled back.');
                $summary = $this->verifyRecords();
                $this->writeCredentials();
                $this->write(self::DIRECTORY.'/manifest.json', json_encode([
                    'batch' => self::BATCH, 'imported_at' => CarbonImmutable::now('Asia/Kuala_Lumpur')->toIso8601String(),
                    'plan' => $this->plan(), 'user_ids' => $this->users()->orderBy('id')->pluck('id')->all(),
                    'files' => $this->files, 'summary' => $summary,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
                RecordChange::create(['actor_id' => $this->admins[0]->id, 'record_type' => 'demo_dataset',
                    'record_id' => $this->admins[0]->id, 'before_values' => [], 'after_values' => $summary,
                    'reason' => 'Synthetic demo120-v1 import; not real approvals, grades or registry evidence.']);
                DB::commit();
                return ['import' => 'Created successfully', 'verification' => $summary,
                    'credentials_file' => Storage::disk()->path(self::DIRECTORY.'/accounts.csv')];
            } catch (\Throwable $error) {
                DB::rollBack();
                foreach (array_reverse($this->files) as $path) Storage::disk()->delete($path);
                throw $error;
            }
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [self::BATCH]);
        }
    }

    public function verify(): array
    {
        $this->assertLocal();
        $this->check(Storage::disk()->exists(self::DIRECTORY.'/manifest.json'), 'This demo dataset has not been imported.');
        $manifest = json_decode(Storage::disk()->get(self::DIRECTORY.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->check(($manifest['batch'] ?? '') === self::BATCH, 'The private demo manifest is invalid.');
        $this->check($this->users()->orderBy('id')->pluck('id')->all() === $manifest['user_ids'], 'Demo account membership changed.');
        foreach ($manifest['files'] as $path) $this->check(Storage::disk()->exists($path), 'A private demo file is missing: '.$path);
        return $this->verifyRecords();
    }

    private function createStaffAndCohorts(): void
    {
        for ($n = 1; $n <= 2; $n++) $this->admins[] = $this->account('admin', $n, 'Demo Admin '.($n === 1 ? 'Alpha' : 'Beta'));
        foreach (['FOCS', 'FAFB', 'FOET', 'FOAS', 'FOBE', 'FCCI', 'FSSH', 'FOCS', 'FAFB', 'FOET'] as $i => $faculty) {
            $this->supervisors[] = $this->account('supervisor', $i + 1, 'Demo Supervisor '.$this->word($i),
                ['faculty' => $faculty, 'branch' => $i < 7 ? 'kuala_lumpur' : 'penang', 'created_by' => $this->admins[0]->id]);
        }
        foreach ($this->plan()['cohorts'] as $phase => [$start, $end]) {
            $cohort = TrainingSession::create(['name' => '[DEMO120] '.ucfirst($phase).' cohort',
                'remark' => 'Synthetic reporting dataset. Dates were staged by the CLI importer.',
                'starts_on' => $start, 'ends_on' => $end, 'status' => 'open',
                'application_deadline' => CarbonImmutable::parse($start, 'Asia/Kuala_Lumpur')->subSecond()->utc()]);
            $this->cohorts[$phase] = $cohort;
            foreach ($this->supervisors as $supervisor) {
                (new SupervisorCapacity)->forceFill(['supervisor_id' => $supervisor->id,
                    'training_session_id' => $cohort->id, 'capacity' => 10])->save();
            }
            $scheme = AssessmentScheme::create(['training_session_id' => $cohort->id,
                'name' => '[DEMO120] '.ucfirst($phase).' assessment', 'academic_weight' => 100,
                'status' => 'published', 'supervisor_only' => true, 'scoring_method' => 'marks',
                'point_based' => true, 'publication_number' => 1, 'description' => 'Synthetic rubric for demonstration.']);
            $weights = [30, 25, 15, 15, 15];
            foreach (['Technical knowledge and practical skills', 'Quality of work and problem solving',
                'Communication and teamwork', 'Professionalism and responsibility', 'Logbook and internship report'] as $i => $label) {
                $scheme->criteria()->create(['reviewer_type' => 'academic', 'label' => $label,
                    'description' => 'Demonstration criterion.', 'position' => $i + 1, 'weight' => $weights[$i], 'maximum_score' => $weights[$i]]);
            }
            $this->schemes[$phase] = $scheme->load('criteria');
        }
    }

    private function createCompanies(): void
    {
        foreach (['Cedar Systems', 'Orchid Analytics', 'Bamboo Networks', 'Coral Finance', 'Maple Engineering',
            'Willow Media', 'Lotus Design', 'Fern Research', 'Pine Manufacturing', 'Iris Consulting',
            'Palm Logistics', 'Jade Software', 'Amber Services', 'Sage Construction', 'Birch Labs',
            'Hazel Digital', 'Elm Creative', 'Aspen Technology'] as $i => $name) {
            $user = $this->account('company', $i + 1, 'Demo '.$name.' Contact');
            $status = $i < 14 ? 'approved' : ['pending', 'pending', 'changes_requested', 'rejected'][$i - 14];
            $company = Company::create(['user_id' => $user->id, 'name' => 'Demo '.$name.' (Synthetic)',
                'registration_number' => sprintf('900120%06d', $i + 1), 'address' => 'Demo Business Park, Kuala Lumpur, Malaysia',
                'industry' => ['Information Technology', 'Financial Services', 'Engineering', 'Creative Services'][$i % 4],
                'description' => 'Synthetic company for report and workflow demonstrations.',
                'registration_document_path' => $this->document($user->id), 'registration_document_name' => 'Synthetic registration.pdf',
                'verification_status' => $status, 'verification_comment' => 'Synthetic review outcome.',
                'verified_by' => $status === 'pending' ? null : $this->admins[0]->id,
                'verified_at' => $status === 'pending' ? null : now(), 'recruiting_status' => 'recruiting', 'last_checked_at' => now()]);
            $this->companies[] = $company;
            foreach ($this->cohorts as $phase => $cohort) {
                $this->opportunities[$i][$phase] = InternshipOpportunity::create([
                    'company_id' => $company->id, 'training_session_id' => $cohort->id,
                    'title' => 'Demo '.['Software', 'Business', 'Engineering', 'Design', 'Data', 'Operations'][$i % 6].' Intern',
                    'location' => $i % 3 === 0 ? 'Penang' : 'Kuala Lumpur',
                    'description' => 'Synthetic internship: supervised project work, team meetings and practical training.',
                    'requirements' => 'Current diploma or degree student with teamwork and communication skills.',
                    'required_skills' => 'Analysis, communication, documentation', 'allowance' => 700 + $i * 75,
                    'working_arrangement' => $i % 2 === 0 ? 'onsite' : 'hybrid', 'working_hours' => 'Monday to Friday, 9am to 6pm',
                    'duration' => '3 months', 'starts_on' => $cohort->starts_on, 'ends_on' => $cohort->ends_on,
                    'status' => $status !== 'approved' ? 'needs_review' : ($phase === 'future' ? 'open' : 'closed'),
                    'closing_date' => $cohort->starts_on->copy()->subDays(3), 'last_checked_at' => now()]);
            }
        }
    }

    private function createStudents(): void
    {
        $given = ['Aisha', 'Amir', 'Chloe', 'Daniel', 'Farah', 'Hana', 'Isaac', 'Jia', 'Kai', 'Lina', 'Mei', 'Nadia', 'Omar', 'Priya', 'Ravi', 'Sara', 'Yasmin', 'Zara'];
        $families = ['Lim', 'Tan', 'Lee', 'Wong', 'Chan'];
        for ($n = 1; $n <= 90; $n++) {
            $phase = $n <= 30 ? 'past' : ($n <= 70 ? 'current' : 'future');
            $cohort = $this->cohorts[$phase];
            $supervisor = $this->supervisors[($n - 1) % 10];
            $lifecycle = $n <= 24 ? 'completed' : ($n <= 30 ? 'terminated' : ($n <= 60 ? 'active' : 'confirmed'));
            $placed = $n <= 66 || ($n >= 71 && $n <= 76);
            $scenario = $placed ? $lifecycle.' placement' : ($n <= 70 ? 'On-time placement request awaiting review' : 'Future recruitment');
            $student = $this->account('student', $n, 'Demo '.$given[($n - 1) % 18].' '.$families[intdiv($n - 1, 18)],
                ['student_id' => sprintf('991%04d', $n), 'faculty' => $supervisor->faculty,
                    'branch' => $supervisor->branch, 'training_session_id' => $cohort->id,
                    'education' => 'Diploma or degree student (synthetic profile)', 'skills' => 'Analysis, teamwork, documentation',
                    'cgpa' => number_format(2 + (($n * 7) % 201) / 100, 2, '.', ''), 'preferred_positions' => 'Intern',
                    'available_from' => $cohort->starts_on->toDateString(), 'available_until' => $cohort->ends_on->toDateString(),
                    'status' => $n === 89 ? 'inactive' : ($n === 90 ? 'suspended' : 'active')], $scenario, $cohort->name);
            SupervisorAssignment::create(['training_session_id' => $cohort->id, 'student_id' => $student->id,
                'supervisor_id' => $supervisor->id, 'assigned_by' => $this->admins[0]->id, 'reason' => 'Synthetic demo allocation.']);
            $resume = StudentResume::create(['user_id' => $student->id, 'document_path' => $this->document($student->id), 'original_name' => 'Demo resume.pdf']);
            $student->talent_resume_id = $resume->id;
            $student->save();
            $companyIndex = ($n - 1) % 14;
            $application = $this->application($student, $supervisor, $resume, $companyIndex, $phase, $n, $placed);
            if ($n <= 30) {
                InternshipApplication::create(['student_id' => $student->id,
                    'internship_opportunity_id' => $this->opportunities[($companyIndex + 1) % 14][$phase]->id,
                    'training_session_id' => $cohort->id, 'student_resume_id' => $resume->id,
                    'company_response' => $n <= 10 ? 'rejected' : ($n <= 20 ? 'accepted' : 'pending'),
                    'student_decision' => $n > 10 && $n <= 20 ? 'declined' : 'pending',
                    'offer_source' => 'system', 'candidate_snapshot' => CandidateProfile::snapshot($student),
                    'message' => 'Synthetic secondary application.', 'created_at' => $cohort->starts_on->copy()->subDays(20)]);
            }
            if (! $placed) continue;
            $placement = InternshipPlacement::create(['internship_application_id' => $application->id,
                'student_id' => $student->id, 'company_id' => $this->companies[$companyIndex]->id,
                'supervisor_id' => $supervisor->id, 'training_session_id' => $cohort->id, 'training_period' => $cohort->name,
                'starts_on' => $cohort->starts_on, 'ends_on' => $cohort->ends_on, 'lifecycle_status' => $lifecycle,
                'confirmed_by' => $this->admins[0]->id, 'confirmed_at' => $application->request_submitted_at->copy()->addDay(),
                'created_at' => $application->request_submitted_at->copy()->addDay()]);
            WorkflowEvent::create(['actor_id' => $this->admins[0]->id, 'internship_application_id' => $application->id,
                'internship_placement_id' => $placement->id, 'action' => 'placement_confirmed', 'created_at' => $placement->confirmed_at]);
            $this->reports($placement, $phase, $n);
            if ($n <= 24 || ($n >= 31 && $n <= 50)) $this->evaluation($placement, $phase, $n);
        }
    }

    private function application(User $student, User $supervisor, StudentResume $resume, int $companyIndex, string $phase, int $n, bool $placed): InternshipApplication
    {
        $cohort = $this->cohorts[$phase];
        $request = $placed || $n <= 70;
        $when = CarbonImmutable::parse($cohort->starts_on->toDateString(), 'Asia/Kuala_Lumpur')->subDays(7)->utc();
        if ($when->isFuture()) $when = CarbonImmutable::now()->subDays(3);
        $futureResponse = ['pending', 'shortlisted', 'pending', 'rejected', 'accepted', 'accepted', 'pending'][$n % 7];
        $data = ['student_id' => $student->id, 'internship_opportunity_id' => $this->opportunities[$companyIndex][$phase]->id,
            'training_session_id' => $cohort->id, 'supervisor_id' => $supervisor->id, 'student_resume_id' => $resume->id,
            'message' => 'Synthetic application for reporting.', 'candidate_snapshot' => CandidateProfile::snapshot($student),
            'company_response' => $request ? 'accepted' : $futureResponse,
            'student_decision' => $request ? 'accepted' : ($futureResponse === 'accepted' && $n % 2 === 0 ? 'declined' : 'pending'),
            'offer_source' => 'system', 'admin_decision' => $placed ? 'approved' : 'pending',
            'academic_decision' => $placed ? 'approved' : ($n === 70 ? 'changes_requested' : 'pending'),
            'proposed_start' => $cohort->starts_on, 'proposed_end' => $cohort->ends_on,
            'created_at' => $when->subDays(14), 'updated_at' => $when];
        if ($request) {
            $data += ['request_submitted_at' => $when, 'offered_at' => $when->subDays(2),
                'academic_reviewed_by' => $placed ? $supervisor->id : null, 'academic_reviewed_at' => $placed ? $when->addHours(2) : null,
                'reviewed_by' => $placed ? $this->admins[0]->id : null, 'reviewed_at' => $placed ? $when->addDay() : null,
                'placement_details' => ['company_name' => $this->companies[$companyIndex]->name,
                    'address' => 'Demo Business Park, Kuala Lumpur', 'position' => 'Intern', 'monthly_allowance' => 900,
                    'company_supervisor_name' => 'Demo Company Mentor', 'company_supervisor_email' => $this->companies[$companyIndex]->contact->email,
                    'proposed_start' => $cohort->starts_on->toDateString(), 'proposed_end' => $cohort->ends_on->toDateString()]];
        }
        if ($data['company_response'] === 'accepted') {
            $data['offer_letter_path'] = $this->document($student->id);
            $data['offered_at'] = $when->subDays(2);
            $data['offer_due_at'] = $phase === 'future' ? CarbonImmutable::now()->addDays(5) : $when->addDays(3);
        }
        if ($request) foreach (['acceptance_form', 'parent_acknowledgement', 'indemnity'] as $kind) $data[$kind.'_path'] = $this->document($student->id);
        $application = InternshipApplication::create($data);
        foreach (['company_offer' => 'offer_letter_path', 'acceptance_form' => 'acceptance_form_path',
            'parent_acknowledgement' => 'parent_acknowledgement_path', 'indemnity' => 'indemnity_path'] as $kind => $field) {
            if ($application->$field) $application->documents()->create(['uploaded_by' => $kind === 'company_offer' ? $this->companies[$companyIndex]->user_id : $student->id,
                'kind' => $kind, 'document_path' => $application->$field, 'original_name' => 'Demo '.str_replace('_', ' ', $kind).'.pdf']);
        }
        if ($request) WorkflowEvent::create(['actor_id' => $student->id, 'internship_application_id' => $application->id,
            'action' => 'placement_requested', 'created_at' => $when]);
        if (! $request && in_array($n % 7, [1, 2], true)) SupervisionMeeting::create([
            'internship_application_id' => $application->id, 'created_by' => $this->companies[$companyIndex]->user_id,
            'kind' => 'interview', 'method' => 'online', 'location' => 'Demo meeting link pending',
            'scheduled_at' => CarbonImmutable::now()->addDays(2)->setTime(3, 0),
            'ends_at' => CarbonImmutable::now()->addDays(2)->setTime(4, 0), 'status' => 'scheduled',
            'notes' => 'Synthetic interview. No external meeting or message was created.', 'student_reply' => 'confirmed']);
        return $application;
    }

    private function reports(InternshipPlacement $placement, string $phase, int $n): void
    {
        $key = $phase.'-'.$placement->supervisor_id;
        if (! isset($this->assignments[$key])) {
            $today = CarbonImmutable::today('Asia/Kuala_Lumpur');
            $start = CarbonImmutable::parse($placement->starts_on->toDateString(), 'Asia/Kuala_Lumpur');
            $dates = $phase === 'current' ? [$today->subDays(14), $today->subDays(3), $today->addDays(21)]
                : [$start->addDays(20), $start->addDays(40), CarbonImmutable::parse($placement->ends_on->toDateString(), 'Asia/Kuala_Lumpur')->subDays(3)];
            $items = [];
            foreach ($dates as $i => $date) $items[] = ['key' => bin2hex(random_bytes(12)),
                'report_category' => $i === 2 ? 'final' : 'interim', 'subtitle' => $i === 2 ? 'Final report' : 'Progress report '.($i + 1),
                'instructions' => 'Synthetic assignment. Describe your work, learning and project outcomes.', 'due_at' => $date->toDateString()];
            $this->assignments[$key] = ReportAssignment::create(['supervisor_id' => $placement->supervisor_id,
                'training_session_id' => $placement->training_session_id, 'title' => '[DEMO120] Progress and final reports',
                'description' => '', 'revision' => 1, 'due_at' => end($dates)->endOfDay()->utc(), 'report_items' => $items]);
        }
        $assignment = $this->assignments[$key];
        foreach ($assignment->report_items as $i => $item) {
            $due = CarbonImmutable::parse($item['due_at'], 'Asia/Kuala_Lumpur')->endOfDay()->utc();
            $requirement = $assignment->requirements()->create(['internship_placement_id' => $placement->id,
                'report_item_key' => $item['key'], 'created_by' => $placement->supervisor_id, 'kind' => 'report',
                'report_category' => $item['report_category'], 'title' => $item['subtitle'], 'description' => $item['instructions'], 'due_at' => $due]);
            if ($placement->lifecycle_status === 'confirmed') continue;
            $status = $n <= 24 || ($n >= 31 && $n <= 50) ? 'approved'
                : ($placement->lifecycle_status === 'terminated' ? ($i === 0 ? 'approved' : null)
                    : ($i === 0 ? 'approved' : ($i === 1 ? ['submitted', 'changes_requested', 'draft', null][$n % 4] : null)));
            if ($status === null) continue;
            $submitted = $due->subDay();
            if ($i === 0 && $n % 4 === 0) $submitted = $due->addHours(4);
            if ($submitted->isFuture()) $submitted = CarbonImmutable::now()->subDays(2);
            $submission = ProgressSubmission::create(['internship_placement_id' => $placement->id,
                'submission_requirement_id' => $requirement->id, 'kind' => 'report', 'report_category' => $item['report_category'],
                'title' => $item['subtitle'], 'status' => $status, 'submitted_at' => $status === 'draft' ? null : $submitted]);
            $corrected = $status === 'approved' && $i === 0 && $n % 5 === 0;
            $revisions = $status === 'draft' ? 0 : ($corrected ? 2 : 1);
            for ($revision = 1; $revision <= max(1, $revisions); $revision++) {
                $attachment = SubmissionAttachment::create(['progress_submission_id' => $submission->id,
                    'report_section' => $item['report_category'], 'document_path' => $this->document($placement->student_id, $revision),
                    'original_name' => 'Demo '.$item['subtitle'].' v'.$revision.'.pdf', 'is_current' => $revision === max(1, $revisions)]);
                if ($revisions === 0) continue;
                $when = $submitted->addHours($revision - 1);
                $version = $submission->versions()->create(['revision' => $revision, 'created_at' => $when,
                    'content' => ['title' => $submission->title, 'report_category' => $item['report_category'],
                        'assignment_revision' => 1, 'due_at' => $due->toIso8601String()]]);
                $version->attachments()->attach($attachment->id);
                $decision = $corrected && $revision === 1 ? 'changes_requested' : $status;
                if (in_array($decision, ['approved', 'changes_requested'], true)) $version->reviews()->create([
                    'reviewer_id' => $placement->supervisor_id, 'decision' => $decision,
                    'feedback' => $decision === 'approved' ? 'Synthetic approval: report meets the demo requirements.' : 'Synthetic correction: update the project outcomes and upload the revised report.',
                    'created_at' => $when->addMinutes(20)]);
            }
        }
    }

    private function evaluation(InternshipPlacement $placement, string $phase, int $n): void
    {
        $scheme = $this->schemes[$phase];
        $scores = $comments = [];
        foreach ($scheme->criteria as $i => $criterion) {
            $scores[$criterion->id] = (int) floor($criterion->maximum_score * (0.62 + (($n * 3 + $i * 5) % 36) / 100));
            $comments[$criterion->id] = 'Synthetic criterion feedback for report demonstration.';
        }
        $micros = (new AssessmentContext(new AcademicMarksStrategy))->calculate($scheme->criteria, $scores);
        $submitted = $n <= 40;
        $when = $phase === 'past' ? CarbonImmutable::parse($placement->ends_on)->subDay() : CarbonImmutable::now()->subDay();
        InternshipEvaluation::create(['internship_placement_id' => $placement->id, 'assessment_scheme_id' => $scheme->id,
            'reviewer_id' => $placement->supervisor_id, 'reviewer_type' => 'academic', 'status' => $submitted ? 'submitted' : 'draft',
            'scores' => $scores, 'criterion_comments' => $comments, 'feedback' => 'Synthetic assessment; not a real student grade.',
            'score_micros' => $micros, 'submitted_at' => $submitted ? $when : null]);
        if ($submitted) AssessmentResult::create(['internship_placement_id' => $placement->id, 'assessment_scheme_id' => $scheme->id,
            'score_hundredths' => intdiv($micros + 5000, 10000), 'finalised_by' => $placement->supervisor_id,
            'released_at' => $n <= 24 ? $when->addHours(2) : null]);
    }

    private function account(string $role, int $number, string $name, array $extra = [], string $scenario = 'Synthetic account', string $cohort = ''): User
    {
        $password = 'Demo!'.bin2hex(random_bytes(10)).'7aZ';
        $user = new User;
        $user->forceFill(array_replace(['name' => $name, 'email' => sprintf('demo120-%s%03d@example.test', $role, $number),
            'phone_number' => sprintf('01%09d', array_sum(array_slice(array_values(self::ROLES), 0, array_search($role, array_keys(self::ROLES), true))) + $number),
            'role' => $role, 'status' => 'active', 'password' => $password,
            'registration_verification_required' => false, 'email_verified_at' => null], $extra))->save();
        $this->credentials[] = [$role, $name, $user->email, $password, $user->student_id ?? '', $cohort, $scenario, $user->status->value];
        return $user;
    }

    private function document(int $owner, int $revision = 1): string
    {
        if (! isset($this->pdfs[$revision])) {
            $pdf = new Dompdf(['isRemoteEnabled' => false]);
            $pdf->loadHtml('<h1>SYNTHETIC DEMO DOCUMENT</h1><p>Demo120 dataset, revision '.$revision.'.</p><p>For local system testing only. This is not real evidence, an offer or an assessed report.</p>');
            $pdf->render();
            $this->pdfs[$revision] = $pdf->output();
        }
        $path = 'internship-documents/'.$owner.'/'.Str::uuid().'.pdf';
        $this->write($path, $this->pdfs[$revision]);
        return $path;
    }

    private function write(string $path, string $contents): void
    {
        $this->check(! Storage::disk()->exists($path), 'A demo file already exists; nothing will be overwritten.');
        $this->files[] = $path;
        $this->check(Storage::disk()->put($path, $contents), 'Cannot save private demo files.');
    }

    private function writeCredentials(): void
    {
        $stream = fopen('php://temp', 'w+');
        fputcsv($stream, ['role', 'name', 'email', 'password', 'student_id', 'cohort', 'scenario', 'status'], ',', '"', '');
        foreach ($this->credentials as $row) fputcsv($stream, $row, ',', '"', '');
        rewind($stream);
        $this->write(self::DIRECTORY.'/accounts.csv', stream_get_contents($stream));
        fclose($stream);
    }

    private function verifyRecords(): array
    {
        $users = $this->users()->get();
        $roles = $users->groupBy(fn ($user) => $user->role->value)->map->count()->all();
        foreach (self::ROLES as $role => $count) $this->check(($roles[$role] ?? 0) === $count, 'Demo role count changed: '.$role);
        $ids = $users->modelKeys();
        $placements = InternshipPlacement::whereIn('student_id', $ids)->with(['requirements.submission', 'result', 'evaluations.scheme.criteria'])->get();
        $applications = InternshipApplication::whereIn('student_id', $ids)->get();
        $requirements = SubmissionRequirement::whereIn('internship_placement_id', $placements->modelKeys())->get();
        $this->check($placements->count() === 72 && $applications->count() === 120 && $requirements->count() === 216, 'Demo record counts changed.');
        foreach ($users->where('role', \App\Enums\UserRole::Student) as $student) {
            $this->check(CandidateProfile::complete($student), 'A demo Student profile is incomplete.');
            $protected = $placements->contains('student_id', $student->id)
                || $applications->where('student_id', $student->id)->contains(fn ($application) => $application->request_submitted_at
                    && $application->request_submitted_at->lt(CarbonImmutable::parse($student->cohort->starts_on->toDateString(), 'Asia/Kuala_Lumpur')->utc())
                    && PlacementSubmissionService::complete($application));
            $this->check($student->cohort->acceptsApplications() || $protected, 'A demo Student would lose their cohort at cutoff.');
        }
        foreach ($placements as $placement) {
            if ($placement->lifecycle_status === 'completed' || $placement->evaluations->isNotEmpty()) {
                $this->check($placement->requirements->every(fn ($requirement) => $requirement->submission?->status === 'approved'), 'An evaluated demo placement has unapproved reports.');
            }
            if ($placement->lifecycle_status === 'completed') $this->check($placement->result?->released_at !== null, 'A completed demo placement has no released result.');
            foreach ($placement->evaluations as $evaluation) {
                $score = (new AssessmentContext(new AcademicMarksStrategy))->calculate($evaluation->scheme->criteria, $evaluation->scores);
                $this->check($score === $evaluation->score_micros, 'A demo assessment score is inconsistent.');
                if ($placement->result) $this->check($placement->result->score_hundredths === intdiv($score + 5000, 10000), 'A demo result total is inconsistent.');
            }
        }
        $reports = [];
        foreach (['admin', 'supervisor'] as $role) {
            $actor = $users->first(fn ($user) => $user->role->value === $role);
            foreach (StaffReportCatalogue::types($actor) as $type => $title) {
                $report = (new StaffReportService)->build($actor, ['type' => $type, 'q' => 'Demo']);
                $export = (new StaffReportService)->prepareExport($report);
                $this->check($export['count'] > 0, 'A demo staff report is empty: '.$type);
                $reports[$type] = $export['count'];
            }
        }
        return ['batch' => self::BATCH, 'accounts' => $roles, 'total_accounts' => $users->count(),
            'opportunities' => InternshipOpportunity::whereIn('company_id', Company::whereIn('user_id', $ids)->select('id'))->count(),
            'applications' => $applications->count(), 'placements' => $placements->groupBy('lifecycle_status')->map->count()->all(),
            'report_requirements' => $requirements->count(),
            'report_submissions' => ProgressSubmission::whereIn('internship_placement_id', $placements->modelKeys())->count(),
            'evaluations' => InternshipEvaluation::whereIn('internship_placement_id', $placements->modelKeys())->count(),
            'results' => $placements->filter(fn ($placement) => $placement->result !== null)->count(),
            'released_results' => $placements->filter(fn ($placement) => $placement->result?->released_at !== null)->count(),
            'report_export_rows' => $reports];
    }

    private function existingFingerprint(): string
    {
        $tables = ['users', 'training_sessions', 'companies', 'internship_opportunities', 'internship_applications',
            'internship_placements', 'supervisor_assignments', 'supervisor_capacities', 'assessment_schemes',
            'assessment_criteria', 'internship_evaluations', 'assessment_results', 'report_assignments',
            'submission_requirements', 'progress_submissions'];
        // Store original IDs on the first call; subsequent calls compare those rows only.
        $hash = hash_init('sha256');
        foreach ($tables as $table) {
            $this->originalIds[$table] ??= DB::table($table)->orderBy('id')->pluck('id')->all();
            foreach (array_chunk($this->originalIds[$table], 250) as $ids) {
                hash_update($hash, json_encode(DB::table($table)->whereIn('id', $ids)->orderBy('id')->get(), JSON_THROW_ON_ERROR));
            }
        }
        return hash_final($hash);
    }

    private function users(): \Illuminate\Database\Eloquent\Builder
    {
        return User::withTrashed()->where('email', 'like', 'demo120-%@example.test');
    }

    private function assertLocal(): void
    {
        $this->check(PHP_SAPI === 'cli' && in_array(config('app.env'), ['local', 'testing'], true), 'Demo imports are restricted to local/testing CLI use.');
        $this->check(DB::connection()->getDriverName() === 'mysql', 'Use the existing MySQL/MariaDB connection for this importer.');
    }

    private function check(bool $condition, string $message): void
    {
        if (! $condition) throw new \DomainException($message);
    }

    private function word(int $index): string
    {
        return ['Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon', 'Zeta', 'Eta', 'Theta', 'Iota', 'Kappa'][$index];
    }
}
