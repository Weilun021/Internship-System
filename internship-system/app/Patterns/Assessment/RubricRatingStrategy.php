<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Patterns\Assessment;

use App\Support\WorkflowRules;
use Illuminate\Support\Collection;

class RubricRatingStrategy implements AssessmentStrategy
{
    public function calculate(Collection $criteria, array $scores): int
    {
        $total = 0;
        foreach ($criteria as $criterion) {
            $rating = $scores[$criterion->id] ?? null;
            WorkflowRules::check(is_string($rating) && array_key_exists($rating, $criterion->rating_options ?? []),
                'Select a configured competency rating for every criterion.', 'scores');
            $total += $criterion->rating_options[$rating] * $criterion->weight * 10000;
        }

        return $total;
    }
}
