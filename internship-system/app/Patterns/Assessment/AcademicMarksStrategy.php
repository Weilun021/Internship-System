<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Patterns\Assessment;

use App\Support\WorkflowRules;
use Illuminate\Support\Collection;

class AcademicMarksStrategy implements AssessmentStrategy
{
    public function calculate(Collection $criteria, array $scores): int
    {
        $total = 0;
        foreach ($criteria as $criterion) {
            $score = $scores[$criterion->id] ?? null;
            WorkflowRules::check(is_scalar($score) && preg_match('/\A[0-9]+\z/', (string) $score) === 1
                && (int) $score <= $criterion->maximum_score, 'Enter a whole mark within the permitted range.', 'scores');
            $total += intdiv((int) $score * $criterion->weight * 1000000, $criterion->maximum_score);
        }

        return $total;
    }
}
