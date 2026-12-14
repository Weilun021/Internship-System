<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Services\Internship;

use App\Enums\UserRole;
use App\Models\InternshipApplication;
use App\Models\InternshipOpportunity;
use App\Models\User;
use App\Support\ProfileSkills;
use App\Support\WorkflowRules;
use App\Validation\Rule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class ApplicantMatchingService
{
    public const STAGES = ['new' => 'New', 'review' => 'Under review',
        'interviewing' => 'Interviewing', 'interviewed' => 'Interview completed', 'shortlisted' => 'Shortlisted', 'offered' => 'Offer sent',
        'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn', 'offers_sent' => 'All sent offers',
        'offer_accepted' => 'Offer accepted', 'offer_declined' => 'Offer declined'];

    public static function rules(User $actor): array
    {
        return [
            'vacancy' => ['nullable', 'integer', Rule::exists('internship_opportunities', 'id')->where('company_id', $actor->company?->id ?? 0)],
            'stage' => ['nullable', Rule::in(array_keys(self::STAGES))],
            'skills' => ['nullable', 'string', 'max:500'],
            'skill_match' => ['nullable', Rule::in(['any', 'all', 'none', 'unknown'])],
            'availability' => ['nullable', Rule::in(['fits', 'not_fit', 'unknown'])],
            'sort' => ['nullable', Rule::in(['newest', 'oldest_unreviewed', 'best_match'])],
            'page' => ['nullable', 'integer', 'between:1,10000'],
        ];
    }

    public function explain(InternshipApplication $application): array
    {
        $candidate = $application->candidate_snapshot ?? [];
        $required = $this->skills($application->opportunity->required_skills);
        $supplied = $this->skills($candidate['skills'] ?? null);
        $known = count($supplied) > 0;
        $matched = array_values(array_filter($required, fn ($skill) => isset($supplied[mb_strtolower($skill)])));
        $missing = $known ? array_values(array_diff($required, $matched)) : [];
        $start = $this->date($candidate['available_from'] ?? null);
        $end = $this->date($candidate['available_until'] ?? null);
        $jobStart = $application->opportunity->starts_on?->toDateString();
        $jobEnd = $application->opportunity->ends_on?->toDateString();
        $dateKnown = $start && $end && $end >= $start;
        $fit = ! $dateKnown || ! $jobStart ? 'unknown'
            : ($start <= $jobStart && $end >= ($jobEnd ?? $jobStart) ? 'fits' : 'not_fit');
        $total = count($required);

        return ['matched' => $matched, 'missing' => $missing, 'total' => $total, 'known' => $known,
            'score' => $known && $total ? count($matched) / $total : -1,
            'label' => ! $total ? 'Required skills not specified' : (! $known ? 'Skills not provided' : count($matched).' of '.$total.' skills matched'),
            'availability' => $fit, 'available_from' => $dateKnown ? $start : null, 'available_until' => $dateKnown ? $end : null,
            'availability_label' => match ($fit) {
                'fits' => $jobEnd ? 'Covers advertised dates' : 'Start date fits; end date not specified',
                'not_fit' => 'Dates do not cover the advertised period',
                default => ! $dateKnown ? 'Availability not provided' : 'Opportunity dates not specified',
            }];
    }

    public function page(User $actor, array $filters): array
    {
        abort_unless($actor->role === UserRole::Company, 403);
        $vacancies = InternshipOpportunity::whereHas('company', fn ($query) => $query->where('user_id', $actor->id))
            ->orderBy('title')->get(['id', 'title', 'required_skills', 'starts_on', 'ends_on']);
        WorkflowRules::check(empty($filters['vacancy']) || $vacancies->contains('id', (int) $filters['vacancy']),
            'Choose one of your own vacancies.', 'vacancy');
        WorkflowRules::check(($filters['sort'] ?? '') !== 'best_match' || filled($filters['vacancy'] ?? null),
            'Select a vacancy before sorting by best skills match.', 'vacancy');
        WorkflowRules::check((empty($filters['availability']) && empty($filters['skill_match'])) || filled($filters['vacancy'] ?? null),
            'Select a vacancy to filter by its required skills or dates.', 'vacancy');
        $query = app(RecordAccess::class)->filteredApplications($actor, $filters)
            ->where('offer_source', '!=', 'external')
            ->when($filters['vacancy'] ?? null, fn ($rows, $id) => $rows->where('internship_opportunity_id', $id));
        $this->stage($query, $filters['stage'] ?? null);
        if (($filters['sort'] ?? '') === 'oldest_unreviewed') {
            $this->stage($query, 'new');
        }
        $needsMatching = filled($filters['skills'] ?? null) || filled($filters['skill_match'] ?? null)
            || filled($filters['availability'] ?? null) || ($filters['sort'] ?? '') === 'best_match';
        if (! $needsMatching) {
            $direction = ($filters['sort'] ?? '') === 'oldest_unreviewed' ? 'asc' : 'desc';
            $applications = $query->orderBy('created_at', $direction)->orderBy('id', $direction)
                ->paginate(20)->appends($filters);
        } else {
            // Rank all matches before loading the current page.
            $ranked = [];
            $requested = array_keys($this->skills($filters['skills'] ?? null));
            $vacancyMap = $vacancies->keyBy('id');
            foreach ((clone $query)->setEagerLoads([])->select(['id', 'internship_opportunity_id', 'candidate_snapshot', 'created_at'])
                ->lazyById(200) as $application) {
                $application->setRelation('opportunity', $vacancyMap->get($application->internship_opportunity_id));
                $match = $this->explain($application);
                if (($filters['sort'] ?? '') === 'best_match' && count($match['matched']) === 0) {
                    continue;
                }
                $candidateSkills = $this->skills($application->candidate_snapshot['skills'] ?? null);
                if (array_diff($requested, array_keys($candidateSkills))) {
                    continue;
                }
                $matchesSkill = match ($filters['skill_match'] ?? '') {
                    'any' => count($match['matched']) > 0,
                    'all' => $match['total'] > 0 && count($match['matched']) === $match['total'],
                    'none' => $match['known'] && $match['total'] > 0 && count($match['matched']) === 0,
                    'unknown' => ! $match['known'] || $match['total'] === 0,
                    default => true,
                };
                if (! $matchesSkill || (! empty($filters['availability']) && $match['availability'] !== $filters['availability'])) {
                    continue;
                }
                $ranked[] = ['id' => $application->id, 'score' => $match['score'], 'created_at' => $application->created_at->format('Y-m-d H:i:s')];
            }
            usort($ranked, function ($a, $b) use ($filters): int {
                $score = ($filters['sort'] ?? '') === 'best_match' ? $b['score'] <=> $a['score'] : 0;

                return $score ?: (($filters['sort'] ?? '') === 'oldest_unreviewed'
                    ? ($a['created_at'] <=> $b['created_at'] ?: $a['id'] <=> $b['id'])
                    : ($b['created_at'] <=> $a['created_at'] ?: $b['id'] <=> $a['id']));
            });
            $page = LengthAwarePaginator::resolveCurrentPage();
            $ids = array_column(array_slice($ranked, ($page - 1) * 20, 20), 'id');
            $records = (clone $query)->whereIn('id', $ids)->get()->keyBy('id');
            $applications = new LengthAwarePaginator(collect($ids)->map(fn ($id) => $records->get($id))->filter()->values(),
                count($ranked), 20, $page, ['path' => request()->url(), 'query' => $filters]);
        }
        $matches = $applications->getCollection()->mapWithKeys(fn ($application) => [$application->id => $this->explain($application)])->all();

        return compact('applications', 'matches', 'vacancies');
    }

    private function skills(mixed $text): array
    {
        $skills = [];
        foreach (ProfileSkills::items(str_replace(';', ',', is_string($text) ? $text : '')) as $item) {
            $item = preg_replace('/\s+/u', ' ', $item);
            $skills[mb_strtolower($item)] = $item;
        }

        return $skills;
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $value)) {
            return null;
        }
        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

            return $date->format('Y-m-d') === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function stage(Builder $query, ?string $stage): void
    {
        if (! $stage) {
            return;
        }
        if (in_array($stage, ['offers_sent', 'offer_accepted', 'offer_declined'], true)) {
            $query->where(fn ($offers) => $offers->whereNotNull('offered_at')
                ->orWhereHas('documents', fn ($documents) => $documents->where('kind', 'company_offer')));
            if ($stage !== 'offers_sent') {
                $query->where('student_decision', $stage === 'offer_accepted' ? 'accepted' : 'declined');
            }

            return;
        }
        if ($stage === 'withdrawn') {
            $query->whereNotNull('withdrawn_at');

            return;
        }
        $query->whereNull('withdrawn_at');
        if (in_array($stage, ['offered', 'rejected'], true)) {
            $query->where('company_response', $stage === 'offered' ? 'accepted' : 'rejected');

            return;
        }
        $query->whereIn('company_response', ['pending', 'shortlisted']);
        if ($stage === 'interviewing') {
            $query->whereHas('latestInterview', fn ($meeting) => $meeting->where('status', 'scheduled'));

            return;
        }
        if ($stage === 'shortlisted') {
            $query->where('company_response', 'shortlisted');

            return;
        }
        $query->where('company_response', 'pending');
        if (in_array($stage, ['interviewing', 'interviewed'], true)) {
            $query->whereHas('latestInterview', fn ($meeting) => $meeting->where('status', $stage === 'interviewing' ? 'scheduled' : 'completed'));

            return;
        }
        $query->whereDoesntHave('latestInterview', fn ($meeting) => $meeting->whereIn('status', ['scheduled', 'completed']));
        $stage === 'new' ? $query->whereNull('hr_reviewed_at') : $query->whereNotNull('hr_reviewed_at');
    }
}
