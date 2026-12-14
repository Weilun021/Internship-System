<?php
/* Module owner: Goh Ming Xin. Module: M6 Reporting and Dashboards. */

namespace App\Services\Reporting;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;

class EvaluationReportBuilder
{
    public function rows(Collection $evaluations, User $user): array
    {
        return $evaluations->filter(function ($evaluation) use ($user): bool {
            return $user->role !== UserRole::Student || $evaluation->placement->result?->released_at !== null;
        })->map(function ($evaluation) use ($user): array {
            $row = [
                'Student' => $evaluation->placement->student->name,
                'Company' => $evaluation->placement->company->name,
                'Form' => 'Supervisor assessment',
                'Status' => $evaluation->status,
                'Due (Malaysia)' => $evaluation->due_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') ?? '',
                'Score (%)' => $evaluation->status === 'submitted' && $evaluation->score_micros !== null
                    ? number_format($evaluation->score_micros / 1000000, 2) : '',
                'Feedback' => $evaluation->status === 'submitted' ? $evaluation->feedback : '',
            ];
            if ($user->role !== UserRole::Company) {
                $result = $evaluation->placement->result;
                $row += [
                    'Scoring method' => $evaluation->scheme->scoring_method ?? 'Historical',
                    'Overall score (%)' => $result ? number_format($result->score_hundredths / 100, 2) : '',
                    'Result status' => $result ? ($result->released_at ? 'Released' : 'Finalised') : 'Not finalised',
                    'Released (Malaysia)' => $result?->released_at?->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i') ?? '',
                ];
            }

            return $row;
        })->values()->all();
    }
}
