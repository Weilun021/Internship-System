<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Services\Assessment;

use App\Enums\UserRole;
use App\Models\AssessmentScheme;
use App\Models\RecordChange;
use App\Models\TrainingSession;
use App\Models\User;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

class RubricEditor
{
    public function remove(User $admin, AssessmentScheme $scheme): void
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        DB::transaction(function () use ($admin, $scheme): void {
            $scheme = AssessmentScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            abort_unless($scheme->point_based, 404);
            WorkflowRules::writable($scheme->session);
            if ($scheme->status === 'removed') {
                return;
            }
            $before = $scheme->only(['status']);
            $scheme->update(['status' => 'removed']);
            RecordChange::create(['actor_id' => $admin->id, 'record_type' => 'assessment_scheme', 'record_id' => $scheme->id,
                'before_values' => $before, 'after_values' => $scheme->only(['status']), 'reason' => 'Removed from active rubrics']);
        }, 3);
    }

    public function save(User $admin, array $data, ?AssessmentScheme $scheme = null): AssessmentScheme
    {
        abort_unless($admin->role === UserRole::Admin, 403);

        return DB::transaction(function () use ($admin, $data, $scheme): AssessmentScheme {
            if ($scheme) {
                $scheme = AssessmentScheme::whereKey($scheme->id)->lockForUpdate()->firstOrFail();
            }
            $session = TrainingSession::whereKey($scheme?->training_session_id ?? $data['training_session_id'])
                ->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($session);
            $scheme ??= new AssessmentScheme(['training_session_id' => $session->id, 'supervisor_only' => true,
                'scoring_method' => 'marks', 'point_based' => true, 'status' => 'draft']);
            WorkflowRules::check($scheme->point_based && $scheme->status === 'draft', 'Only draft rubrics can be edited.');
            $scheme->fill(['name' => $data['name'], 'description' => $data['description'] ?? null])->save();
            $scheme->criteria()->delete();

            foreach ($data['criteria'] ?? [] as $index => $criterion) {
                $scheme->criteria()->create($criterion + [
                    'reviewer_type' => 'academic',
                    'weight' => $criterion['maximum_score'],
                    'position' => $index + 1,
                ]);
            }
            if ($data['intent'] === 'publish') {
                app(AssessmentService::class)->publish($admin, $scheme);
            }

            return $scheme->refresh();
        }, 3);
    }

    public function newVersion(User $admin, AssessmentScheme $published): AssessmentScheme
    {
        abort_unless($admin->role === UserRole::Admin, 403);
        abort_unless($published->point_based && $published->status === 'published', 404);

        return DB::transaction(function () use ($published): AssessmentScheme {
            $published = AssessmentScheme::whereKey($published->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::writable($published->session);
            WorkflowRules::check($published->status === 'published', 'Only an active published rubric can have a new version.');
            $draft = $published->replicate();
            $draft->fill(['status' => 'draft', 'publication_number' => null])->save();
            foreach ($published->criteria as $criterion) {
                $draft->criteria()->create($criterion->only(['reviewer_type', 'label', 'description', 'weight', 'maximum_score', 'position']));
            }

            return $draft;
        }, 3);
    }
}
