<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Support\RecruitmentDates;
use App\Validation\Rule;

class UpdateOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Company
            && $this->route('opportunity')->company->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['edit', 'close'])],
            'title' => ['required_if:action,edit', 'nullable', 'string', 'max:160'],
            'location' => ['required_if:action,edit', 'nullable', 'string', 'max:160'],
            'description' => ['required_if:action,edit', 'nullable', 'string', 'max:10000'],
            'required_skills' => ['nullable', 'string', 'max:2000'],
            ...\App\Support\ApplicationQuestions::rules(),
            'working_arrangement' => ['nullable', 'in:On-site,Hybrid,Remote'],
            'working_hours' => ['prohibited'],
            'starts_on' => ['nullable', 'date_format:Y-m-d', RecruitmentDates::onOrAfterToday('Choose today or a future internship start date.', $this->route('opportunity')?->starts_on?->toDateString())],
            'ends_on' => ['prohibited'],
            'duration' => ['nullable', 'string', 'max:120'],
            'requirements' => ['required_if:action,edit', 'nullable', 'string', 'max:5000'],
            'allowance' => ['nullable', 'numeric', 'between:0,99999999.99'],
            'closing_date' => ['nullable', 'date_format:Y-m-d', RecruitmentDates::afterToday('Choose a future closing date, from tomorrow onward.', $this->route('opportunity')?->closing_date?->toDateString())],
            'company_id' => ['prohibited'], 'status' => ['prohibited'], 'training_session_id' => ['prohibited'],
        ];
    }
}
