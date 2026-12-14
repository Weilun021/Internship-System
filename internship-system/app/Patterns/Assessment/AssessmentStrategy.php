<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Patterns\Assessment;

use Illuminate\Support\Collection;

interface AssessmentStrategy
{
    public function calculate(Collection $criteria, array $scores): int;
}
