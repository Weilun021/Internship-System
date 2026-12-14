<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Services\Internship;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\InternshipOpportunity;
use App\Models\User;
use App\Patterns\Opportunity\ApplicantNoticeObserver;
use App\Patterns\Opportunity\HistoryObserver;
use App\Patterns\Opportunity\OpportunitySubject;
use App\Support\RecruitmentDates;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;

class OpportunityService
{
    public function create(User $actor, array $data): InternshipOpportunity
    {
        abort_unless($actor->role === UserRole::Company, 403);

        return DB::transaction(function () use ($actor, $data) {
            $this->validateDates($data);
            $contactId = $actor->id;
            $contact = User::whereKey($contactId)->where('role', UserRole::Company)
                ->where('status', AccountStatus::Active)->lockForUpdate()->firstOrFail();
            $company = Company::where('user_id', $contact->id)->lockForUpdate()->first()
                ?? Company::create(['user_id' => $contact->id, 'name' => $data['company_name']]);
            WorkflowRules::check($company->name === $data['company_name'], 'Use the Company name saved in Company profile.');

            $opportunity = InternshipOpportunity::create([
                'company_id' => $company->id, 'title' => $data['title'], 'location' => $data['location'],
                'description' => $data['description'], 'closing_date' => $data['closing_date'] ?? null,
                'status' => 'needs_review',
                'allowance' => $data['allowance'] ?? null,
                'required_skills' => $data['required_skills'] ?? null,
                'application_question' => \App\Support\ApplicationQuestions::pack($data),
                'duration' => $data['duration'] ?? null,
                'working_arrangement' => $data['working_arrangement'] ?? null,
                'starts_on' => $data['starts_on'] ?? null,
                'requirements' => $data['requirements'] ?? null,
            ]);
            if ($company->verification_status === 'approved') {
                $company->update(['recruiting_status' => 'recruiting', 'last_checked_at' => now()]);
                $this->changeStatus($opportunity, $opportunity->closingDatePassed() ? 'closed' : 'open');
            }

            return $opportunity;
        });
    }

    public function review(User $actor, InternshipOpportunity $opportunity, array $data): void
    {
        abort_unless($actor->role === UserRole::Admin, 403);
        DB::transaction(function () use ($opportunity, $data): void {
            $opportunity = InternshipOpportunity::whereKey($opportunity->id)->lockForUpdate()->firstOrFail();
            abort_if($opportunity->status === 'external' || $opportunity->company->user_id === null, 403);
            WorkflowRules::check($data['status'] === 'closed', 'Company approval publishes vacancies automatically. Admin can close a vacancy.', 'status');
            $this->changeStatus($opportunity, 'closed');
        });
    }

    public function publishPending(Company $company): void
    {
        DB::transaction(function () use ($company): void {
            $owner = User::whereKey($company->user_id)->lockForUpdate()->first();
            $company = Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($company->verification_status === 'approved' && $owner
                && $owner->role === UserRole::Company && $owner->status === AccountStatus::Active,
                'Approve an active Company before publishing its vacancies.');
            $company->update(['recruiting_status' => 'recruiting', 'last_checked_at' => now()]);
            foreach ($company->opportunities()->where('status', 'needs_review')->lockForUpdate()->get() as $opportunity) {
                $this->changeStatus($opportunity, $opportunity->closingDatePassed() ? 'closed' : 'open');
            }
        }, 3);
    }

    public function update(User $actor, InternshipOpportunity $opportunity, array $data): void
    {
        abort_unless($actor->role === UserRole::Company && $opportunity->company->user_id === $actor->id, 403);
        DB::transaction(function () use ($actor, $opportunity, $data): void {
            $owner = User::whereKey($actor->id)->where('role', UserRole::Company)->where('status', AccountStatus::Active)->lockForUpdate()->firstOrFail();
            $company = Company::where('user_id', $owner->id)->lockForUpdate()->firstOrFail();
            $opportunity = InternshipOpportunity::whereKey($opportunity->id)->where('company_id', $company->id)->lockForUpdate()->firstOrFail();
            $previous = $opportunity->status;
            if ($data['action'] === 'close') {
                $status = 'closed';
            } else {
                $this->validateDates($data, $opportunity);
                $original = \App\Support\OpportunitySnapshot::capture($opportunity, 'before_opportunity_edit');
                foreach ($opportunity->applications()->orderBy('id')->lockForUpdate()->get() as $application) {
                    $snapshot = $application->candidate_snapshot ?? [];
                    if (! isset($snapshot['opportunity'])) {
                        $snapshot['opportunity'] = $original;
                        $application->update(['candidate_snapshot' => $snapshot]);
                    }
                }
                if (array_key_exists('application_questions', $data) || array_key_exists('application_question', $data)) {
                    $data['application_question'] = \App\Support\ApplicationQuestions::pack($data);
                }
                $opportunity->fill(collect($data)->only(['working_arrangement', 'starts_on', 'title', 'location', 'description', 'requirements', 'required_skills', 'duration', 'application_question', 'allowance', 'closing_date'])->all());
                $status = $previous === 'closed' ? 'closed' : ($company->verification_status === 'approved' ? 'open' : 'needs_review');
            }
            if ($status === 'open') {
                $company->update(['recruiting_status' => 'recruiting', 'last_checked_at' => now()]);
            }
            $this->changeStatus($opportunity, $status);
        });
    }

    private function validateDates(array $data, ?InternshipOpportunity $existing = null): void
    {
        WorkflowRules::check(RecruitmentDates::dateAllowed($data['closing_date'] ?? null, $existing?->closing_date?->toDateString(), true),
            'Choose a future closing date, from tomorrow onward.', 'closing_date');
        WorkflowRules::check(RecruitmentDates::dateAllowed($data['starts_on'] ?? null, $existing?->starts_on?->toDateString()),
            'Choose today or a future internship start date.', 'starts_on');
    }

    private function changeStatus(InternshipOpportunity $opportunity, string $status): void
    {
        $previous = $opportunity->status;
        $opportunity->update(['status' => $status, 'last_checked_at' => now()]);
        if ($previous !== $status) {
            $subject = new OpportunitySubject($opportunity, $previous);
            $subject->attach(new HistoryObserver);
            $subject->attach(new ApplicantNoticeObserver);
            $subject->notify();
        }
    }
}
