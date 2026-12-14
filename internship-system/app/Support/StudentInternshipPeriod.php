<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Support;

use App\Models\InternshipApplication;
use App\Models\TrainingSession;
use App\Models\User;
use App\Enums\UserRole;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;

final class StudentInternshipPeriod
{
    public static function forCohort(?TrainingSession $cohort): ?array
    {
        return $cohort ? self::period($cohort->starts_on?->toDateString(), $cohort->ends_on?->toDateString()) : null;
    }

    public static function forStudent(User $student): ?array
    {
        return $student->role === UserRole::Student ? self::forCohort($student->cohort) : null;
    }

    public static function syncProfileDates(User $student, TrainingSession $cohort): void
    {
        $period = self::forCohort($cohort);
        WorkflowRules::check($period !== null, 'This cohort needs valid internship start and end dates. Contact Admin.', 'training_session_id');
        $student->fill(['available_from' => $period['start'], 'available_until' => $period['end']]);
        $student->setRelation('cohort', $cohort);
    }

    public static function forApplication(InternshipApplication $application): ?array
    {
        $cohort = TrainingSession::whereKey($application->training_session_id ?? $application->student->training_session_id);
        if (DB::connection()->transactionLevel() > 0) {
            $cohort->lockForUpdate();
        }

        return self::forCohort($cohort->first());
    }

    public static function assertCovered(InternshipApplication $application, string $start, string $end): void
    {
        $period = self::forApplication($application);
        self::assertPeriodCovered($period, $start, $end, 'offer');
    }

    public static function assertPeriodCovered(?array $period, string $start, string $end, string $label = 'placement'): void
    {
        WorkflowRules::check($period !== null,
            'The required internship period is unavailable. Contact Admin.', 'proposed_start');
        WorkflowRules::check(self::period($start, $end) !== null, 'Enter valid internship dates with the end on or after the start.', 'proposed_end');
        $startLabel = (new DateTimeImmutable($period['start']))->format('d M Y');
        $endLabel = (new DateTimeImmutable($period['end']))->format('d M Y');
        WorkflowRules::check($start <= $period['start'],
            'The '.$label.' must start on or before '.$startLabel.' to cover the full internship period.', 'proposed_start');
        WorkflowRules::check($end >= $period['end'],
            'The '.$label.' must end on or after '.$endLabel.' to cover the full internship period.', 'proposed_end');
    }

    private static function period(mixed $start, mixed $end): ?array
    {
        foreach ([$start, $end] as $value) {
            if (! is_string($value) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
                return null;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if (! $date || $date->format('Y-m-d') !== $value) {
                return null;
            }
        }

        return $end >= $start ? ['start' => $start, 'end' => $end] : null;
    }
}
