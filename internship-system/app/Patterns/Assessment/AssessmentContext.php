<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Patterns\Assessment;

use App\Support\WorkflowRules;
use Illuminate\Support\Collection;

class AssessmentContext
{
    public function __construct(private AssessmentStrategy $strategy) {}

    public function useStrategy(AssessmentStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    public function calculate(Collection $criteria, array $scores): int
    {
        WorkflowRules::check($criteria->isNotEmpty() && $criteria->sum('weight') === 100,
            'The assessment criteria must total 100%.');
        WorkflowRules::check(count($scores) === $criteria->count()
            && collect(array_keys($scores))->diff($criteria->pluck('id'))->isEmpty(), 'Provide scores for the configured criteria only.', 'scores');

        return $this->strategy->calculate($criteria, $scores);
    }

    public function draftScores(Collection $criteria, array $scores): array
    {
        WorkflowRules::check($criteria->isNotEmpty() && $criteria->sum('weight') === 100,
            'The assessment criteria must total 100%.');
        WorkflowRules::check(collect(array_keys($scores))->diff($criteria->pluck('id'))->isEmpty(),
            'Provide scores for the configured criteria only.', 'scores');
        $provided = array_filter($scores, fn ($score) => $score !== null && $score !== '');
        if ($provided !== []) {
            $this->strategy->calculate($criteria->whereIn('id', array_keys($provided)), $provided);
        }

        return $provided;
    }
}
