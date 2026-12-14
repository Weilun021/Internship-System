<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Services\Internship;

use App\Models\InternshipOpportunity;
use App\Models\User;
use Illuminate\Support\Collection;

class OpportunityRecommendations
{
    public function reasons(User $student, InternshipOpportunity $vacancy): array
    {
        $reasons = [];
        $skills = preg_split('/[,;\r\n]+/', (string) $student->skills, -1, PREG_SPLIT_NO_EMPTY);
        $required = array_map(fn ($skill) => mb_strtolower(trim($skill)), preg_split('/[,;\r\n]+/', (string) $vacancy->required_skills, -1, PREG_SPLIT_NO_EMPTY));
        $matched = array_values(array_filter(array_map('trim', $skills), fn ($skill) => in_array(mb_strtolower($skill), $required, true)));
        if ($matched) {
            $reasons[] = 'Matches '.implode(', ', array_slice(array_unique($matched), 0, 5));
        }
        foreach (preg_split('/[,;\r\n]+/', (string) $student->preferred_positions, -1, PREG_SPLIT_NO_EMPTY) as $position) {
            if (trim($position) !== '' && mb_stripos($vacancy->title, trim($position)) !== false) {
                $reasons[] = 'Matches your preferred position';
                break;
            }
        }
        $period = \App\Support\StudentInternshipPeriod::forStudent($student);
        if ($period && $vacancy->starts_on && $vacancy->ends_on
            && $vacancy->starts_on->gte($period['start']) && $vacancy->ends_on->lte($period['end'])) {
            $reasons[] = 'Fits your available dates';
        } elseif ($period && $vacancy->starts_on && ! $vacancy->ends_on
            && $vacancy->starts_on->betweenIncluded($period['start'], $period['end'])) {
            $reasons[] = 'Start date fits your availability';
        }

        return $reasons;
    }

    public function forStudent(User $student): Collection
    {
        $ranked = collect();
        InternshipOpportunity::available()->with('company.contact')->whereDoesntHave('applications', fn ($q) => $q->where('student_id', $student->id))
            ->chunkById(200, function ($vacancies) use ($student, &$ranked) {
                foreach ($vacancies as $vacancy) {
                    $reasons = $this->reasons($student, $vacancy);
                    if ($reasons) {
                        $ranked->push(['vacancy' => $vacancy, 'reasons' => $reasons]);
                    }
                }
                $ranked = $ranked->sort(fn ($a, $b) => count($b['reasons']) <=> count($a['reasons']) ?: $b['vacancy']->id <=> $a['vacancy']->id)->take(30)->values();
            });

        return $ranked;
    }
}
