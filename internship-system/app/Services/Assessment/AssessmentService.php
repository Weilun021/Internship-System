<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Services\Assessment;

use App\Core\Gate;
use App\Enums\UserRole;
use App\Models\AssessmentResult;
use App\Models\AssessmentScheme;
use App\Models\InternshipEvaluation;
use App\Models\InternshipPlacement;
use App\Models\RecordChange;
use App\Models\User;
use App\Patterns\Assessment\AcademicMarksStrategy;
use App\Patterns\Assessment\AssessmentContext;
use App\Patterns\Assessment\RubricRatingStrategy;
use App\Services\Integration\ModuleClient;
use App\Services\Notifications\UserAlertService;
use App\Support\WorkflowRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Capsule\Manager as DB;

class AssessmentService
{
    public function currentScheme(int $cohortId): ?AssessmentScheme
    {
        return AssessmentScheme::where('training_session_id', $cohortId)->where('supervisor_only', true)
            ->where('status', 'published')->orderByDesc('point_based')->latest('publication_number')->latest('id')->first();
    }

    public function notifyReady(InternshipPlacement $placement): void
    {
        if (! $placement->supervisor_id || ! $this->currentScheme((int) $placement->training_session_id)
            || ! InternshipPlacement::whereKey($placement->id)->where('lifecycle_status', 'active')->withApprovedReports()->exists()
            || in_array($placement->session?->status, ['archived', 'deleted'], true)
            || $placement->result()->exists()
            || $placement->evaluations()->where('reviewer_id', $placement->supervisor_id)->where('status', 'submitted')->exists()) return;
        app(UserAlertService::class)->send([$placement->supervisor_id], 'Assessment ready', 'evaluations.index', $placement->id);
    }

    public function assess(User $supervisor, InternshipPlacement $placement, array $data): InternshipEvaluation
    {
        abort_unless($supervisor->role === UserRole::Supervisor && $placement->supervisor_id === $supervisor->id, 403);
        $remote = app(ModuleClient::class)->get('/api/v1/placements/'.$placement->id.'/assessment-context', $supervisor, 'assessment');
        WorkflowRules::check(($remote['placementId'] ?? null) === $placement->id
            && ($remote['academicSupervisorId'] ?? null) === $supervisor->id, 'The placement service could not verify this assignment.');

        return DB::transaction(function () use ($supervisor, $placement, $data) {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            $placement->setRelation('session', $placement->session()->lockForUpdate()->first());
            WorkflowRules::active($placement);
            abort_unless($placement->supervisor_id === $supervisor->id, 403);
            WorkflowRules::check(InternshipPlacement::whereKey($placement->id)->withApprovedReports()->exists(),
                'Approve the student\'s required reports before evaluating.');
            $scheme = $this->currentScheme((int) $placement->training_session_id);
            WorkflowRules::check($scheme !== null, 'No published rubric is available for this cohort.');
            WorkflowRules::check($scheme->id === (int) $data['assessment_scheme_id'],
                'The published rubric changed. Refresh before evaluating.', 'assessment_scheme_id');
            WorkflowRules::check(! $placement->evaluations()->exists(), 'This evaluation was already saved. Refresh to open it.');
            $evaluation = InternshipEvaluation::create(['internship_placement_id' => $placement->id,
                'assessment_scheme_id' => $scheme->id, 'reviewer_id' => $supervisor->id,
                'reviewer_type' => 'academic', 'status' => 'draft', 'due_at' => null]);
            $this->score($supervisor, $evaluation, $data);

            return $evaluation->fresh();
        });
    }

    public function criterion(User $admin, AssessmentScheme $scheme, array $data): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($scheme, $data): void {
            $scheme = AssessmentScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($scheme->session);
            WorkflowRules::check($scheme->status === 'draft', 'Published assessment forms are locked. Create a new scheme.');
            WorkflowRules::check($scheme->supervisor_only, 'Create a Supervisor-only scheme for new assessment.');
            WorkflowRules::check(! $scheme->point_based, 'Use the rubric editor to update the criteria.');
            $options = null;
            if ($scheme->scoring_method === 'rubric') {
                $options = [];
                foreach (preg_split('/\R/', trim($data['rating_options'])) as $line) {
                    $parts = explode('=', $line);
                    WorkflowRules::check(count($parts) === 2 && trim($parts[0]) !== ''
                        && preg_match('/\A[0-9]{1,3}\z/', trim($parts[1])) === 1 && (int) trim($parts[1]) <= 100,
                        'Enter one rating per line as Label=percentage, between 0 and 100.', 'rating_options');
                    $label = trim($parts[0]);
                    WorkflowRules::check(! array_key_exists($label, $options) && strlen($label) <= 160, 'Use distinct rating labels.', 'rating_options');
                    $options[$label] = (int) trim($parts[1]);
                }
                WorkflowRules::check(count($options) >= 2, 'Configure at least two competency ratings.', 'rating_options');
            }
            WorkflowRules::check($scheme->criteria()->count() < 50, 'A form can have at most 50 criteria.');
            $scheme->criteria()->create(collect($data)->only(['label', 'weight', 'maximum_score'])->all()
                + ['reviewer_type' => 'academic', 'rating_options' => $options]);
        });
    }

    public function publish(User $admin, AssessmentScheme $scheme): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($scheme): void {
            $scheme = AssessmentScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($scheme->session()->lockForUpdate()->firstOrFail());
            WorkflowRules::check($scheme->supervisor_only && $scheme->status === 'draft'
                && in_array($scheme->scoring_method, ['marks', 'rubric'], true), 'Choose a Supervisor scoring method.');
            $criteria = $scheme->criteria()->where('reviewer_type', 'academic')->get();
            WorkflowRules::check($criteria->isNotEmpty(), 'Add at least one criterion before publishing the rubric.', 'criteria');
            WorkflowRules::check($criteria->sum('weight') === 100,
                $scheme->point_based ? 'Criterion marks must total 100 before publishing.' : 'Assessment criteria must total 100%.', $scheme->point_based ? 'criteria' : 'workflow');
            foreach ($criteria as $criterion) {
                WorkflowRules::check($scheme->scoring_method === 'marks' ? $criterion->maximum_score > 0
                    : count($criterion->rating_options ?? []) >= 2, 'Complete every criterion before publishing.');
            }
            $publicationNumber = $scheme->point_based
                ? AssessmentScheme::where('training_session_id', $scheme->training_session_id)->where('point_based', true)->max('publication_number') + 1
                : null;
            $scheme->update(['status' => 'published', 'publication_number' => $publicationNumber]);
            InternshipPlacement::where('training_session_id', $scheme->training_session_id)->where('lifecycle_status', 'active')
                ->withApprovedReports()->chunkById(100, function ($placements): void {
                    foreach ($placements as $placement) $this->notifyReady($placement);
                });
        });
    }

    public function request(User $supervisor, InternshipPlacement $placement, array $data): void
    {
        abort_unless($supervisor->role === UserRole::Supervisor && $placement->supervisor_id === $supervisor->id, 403);
        $remote = app(ModuleClient::class)->get('/api/v1/placements/'.$placement->id.'/assessment-context', $supervisor, 'assessment');
        WorkflowRules::check(($remote['placementId'] ?? null) === $placement->id && ($remote['academicSupervisorId'] ?? null) === $supervisor->id, 'The placement service could not verify this assignment.');
        DB::transaction(function () use ($supervisor, $placement, $data): void {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            $placement->setRelation('session', $placement->session()->lockForUpdate()->first());
            WorkflowRules::active($placement);
            abort_unless($placement->supervisor_id === $supervisor->id, 403);
            $scheme = AssessmentScheme::findOrFail($data['assessment_scheme_id']);
            WorkflowRules::check($scheme->supervisor_only && $scheme->status === 'published' && $scheme->training_session_id === $placement->training_session_id,
                'Choose a published scheme for this internship session.');
            if ($scheme->point_based) {
                $currentId = AssessmentScheme::where('training_session_id', $placement->training_session_id)
                    ->where('point_based', true)->where('status', 'published')->latest('publication_number')->latest('id')->value('id');
                WorkflowRules::check($currentId === $scheme->id, 'Select the current published rubric.', 'assessment_scheme_id');
            }
            WorkflowRules::check(! $placement->evaluations()->exists(), 'Evaluations have already been requested.');
            $due = CarbonImmutable::parse($data['due_at'], 'Asia/Kuala_Lumpur')->utc();
            WorkflowRules::check($due->isFuture(), 'Choose a future assessment deadline.');
            InternshipEvaluation::create([
                'internship_placement_id' => $placement->id, 'assessment_scheme_id' => $scheme->id,
                'reviewer_type' => 'academic', 'reviewer_id' => $supervisor->id, 'due_at' => $due,
            ]);
        });
    }

    public function score(User $reviewer, InternshipEvaluation $evaluation, array $data): void
    {
        Gate::forUser($reviewer)->authorize('score', $evaluation);
        DB::transaction(function () use ($reviewer, $evaluation, $data): void {
            // Lock the placement before the evaluation to prevent release races.
            $placement = InternshipPlacement::whereKey($evaluation->internship_placement_id)->lockForUpdate()->firstOrFail();
            $evaluation = InternshipEvaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($reviewer)->authorize('score', $evaluation);
            WorkflowRules::active($placement);
            WorkflowRules::check(! $placement->result()->exists(), 'Finalised evaluations cannot be changed.');
            WorkflowRules::check($evaluation->status === 'draft', 'Choose Edit evaluation before changing submitted marks.');
            $strategy = $evaluation->scheme->scoring_method === 'rubric' ? new RubricRatingStrategy : new AcademicMarksStrategy;
            $criteria = $evaluation->scheme->criteria()->where('reviewer_type', $evaluation->reviewer_type)->get();
            $comments = $data['criterion_comments'] ?? $evaluation->criterion_comments ?? [];
            WorkflowRules::check(is_array($comments) && count($comments) <= 50
                && collect(array_keys($comments))->diff($criteria->pluck('id'))->isEmpty(),
                'Use comments for the configured criteria only.', 'criterion_comments');
            foreach ($comments as $key => $comment) {
                WorkflowRules::check($comment === null || (is_string($comment) && mb_strlen($comment) <= 2000),
                    'Each criterion comment must be 2,000 characters or fewer.', 'criterion_comments');
                $comments[$key] = $comment === null ? null : trim($comment);
            }
            $submitted = $data['intent'] === 'submit';
            $context = new AssessmentContext($strategy);
            $scores = $submitted ? $data['scores'] : $context->draftScores($criteria, $data['scores'] ?? []);
            $score = $submitted ? $context->calculate($criteria, $scores) : null;
            $evaluation->update(['scores' => $scores, 'criterion_comments' => $comments, 'feedback' => $data['feedback'] ?? null, 'score_micros' => $score,
                'status' => $submitted ? 'submitted' : 'draft', 'submitted_at' => $submitted ? now() : null]);
            $evaluation->revisions()->create(['actor_id' => $reviewer->id, 'scores' => $scores, 'criterion_comments' => $comments, 'feedback' => $data['feedback'] ?? null,
                'action' => $submitted ? 'submitted' : 'draft_saved']);
        });
    }

    public function reopen(User $supervisor, InternshipEvaluation $evaluation, string $reason): void
    {
        $this->editSubmitted($supervisor, $evaluation, $reason);
    }

    public function editSubmitted(User $supervisor, InternshipEvaluation $evaluation, ?string $auditReason = null): void
    {
        abort_unless($supervisor->role === UserRole::Supervisor && $evaluation->placement->supervisor_id === $supervisor->id, 403);
        DB::transaction(function () use ($supervisor, $evaluation, $auditReason): void {
            $placement = InternshipPlacement::whereKey($evaluation->internship_placement_id)->lockForUpdate()->firstOrFail();
            Gate::forUser($supervisor)->authorize('setRequirements', $placement);
            WorkflowRules::active($placement);
            $evaluation = InternshipEvaluation::whereKey($evaluation->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($supervisor)->authorize('score', $evaluation);
            WorkflowRules::check(! $placement->result()->exists(), 'Finalised evaluations cannot be changed.');
            WorkflowRules::check($evaluation->status === 'submitted', 'Only a submitted evaluation can be edited.');
            $evaluation->revisions()->create(['actor_id' => $supervisor->id, 'scores' => $evaluation->scores,
                'criterion_comments' => $evaluation->criterion_comments,
                'feedback' => $evaluation->feedback, 'action' => 'edited', 'reason' => $auditReason]);
            $evaluation->update(['status' => 'draft', 'submitted_at' => null, 'score_micros' => null]);
        });
    }

    public function finalise(User $supervisor, InternshipPlacement $placement): void
    {
        abort_unless($supervisor->role === UserRole::Supervisor && $placement->supervisor_id === $supervisor->id, 403);
        $remote = app(ModuleClient::class)->get('/api/v1/placements/'.$placement->id.'/progress-summary', $supervisor, 'assessment');
        WorkflowRules::check(($remote['placementId'] ?? null) === $placement->id && ($remote['missing'] ?? null) === 0,
            'Complete required submissions before finalising results.');
        DB::transaction(function () use ($supervisor, $placement): void {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($supervisor)->authorize('setRequirements', $placement);
            WorkflowRules::active($placement);
            WorkflowRules::check(! $placement->requirements()->where('kind', 'report')->whereDoesntHave('submission', fn ($q) => $q->where('status', 'approved'))->exists(),
                'Approve all required submissions first.');
            WorkflowRules::check($placement->submissions()->where('kind', 'report')->whereIn('report_category', ['final', 'combined'])->where('status', 'approved')->exists(),
                'An approved final report is required.');
            $evaluation = $placement->evaluations()->where('reviewer_type', 'academic')
                ->where('reviewer_id', $supervisor->id)->where('status', 'submitted')->first();
            WorkflowRules::check($evaluation !== null
                && $evaluation->score_micros !== null, 'Complete the assigned Supervisor evaluation first.');
            $scheme = $evaluation->scheme;
            $micros = $evaluation->score_micros;
            WorkflowRules::check(! AssessmentResult::where('internship_placement_id', $placement->id)->exists(), 'Results are already finalised.');
            AssessmentResult::create(['internship_placement_id' => $placement->id, 'assessment_scheme_id' => $scheme->id,
                'score_hundredths' => intdiv($micros + 5000, 10000), 'finalised_by' => $supervisor->id]);
            app(UserAlertService::class)->send(User::where('role', UserRole::Admin)->where('status', 'active')->pluck('id')->all(),
                'Result ready for release', 'results.show', $placement->id, $supervisor);
        });
    }

    public function releaseMany(User $admin, array $placementIds): int
    {
        abort_unless($admin->role === \App\Enums\UserRole::Admin, 403);
        $ids = array_values(array_unique(array_map('intval', $placementIds)));
        WorkflowRules::check(count($ids) > 0 && count($ids) <= 100, 'Select between 1 and 100 results to release.', 'placements');

        return DB::transaction(function () use ($admin, $ids): int {
            $placements = InternshipPlacement::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            WorkflowRules::check($placements->count() === count($ids), 'A selected placement is no longer available. Refresh the list.', 'placements');
            $released = 0;
            foreach ($placements as $placement) {
                if ($placement->result()->whereNotNull('released_at')->exists()) continue;
                $this->release($admin, $placement);
                $released++;
            }

            return $released;
        });
    }

    public function release(User $admin, InternshipPlacement $placement): void
    {
        Gate::forUser($admin)->authorize('releaseResult', $placement);
        DB::transaction(function () use ($admin, $placement): void {
            $placement = InternshipPlacement::whereKey($placement->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($admin)->authorize('releaseResult', $placement);
            $result = AssessmentResult::where('internship_placement_id', $placement->id)->lockForUpdate()->first();
            if ($result?->released_at !== null) return;
            WorkflowRules::active($placement);
            WorkflowRules::check($result !== null, 'The assigned Supervisor must finalise this result before release.');
            WorkflowRules::check($placement->evaluations()->where('reviewer_type', 'academic')->where('reviewer_id', $placement->supervisor_id)
                ->where('status', 'submitted')->where('assessment_scheme_id', $result->assessment_scheme_id)->exists(),
                'Complete the assigned Supervisor evaluation first.');
            WorkflowRules::check(InternshipPlacement::whereKey($placement->id)->withApprovedReports()->exists(),
                'Approve all required reports before releasing this result.');
            $result->update(['released_at' => now()]);
            app(\App\Services\Internship\PlacementWorkflow::class)->transition($admin, $placement, ['action' => 'complete']);
            RecordChange::create(['actor_id' => $admin->id, 'record_type' => 'assessment_result', 'record_id' => $result->id,
                'before_values' => ['released_at' => null], 'after_values' => ['released_at' => $result->released_at->toIso8601String()],
                'reason' => 'Result released to Student']);
            app(UserAlertService::class)->send([$placement->student_id], 'Internship result released', 'results.show', $placement->id, $admin);
        });
    }
}
