<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Support\RecruitmentDates;

class StoreOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Company;
    }

    public function rules(): array
    {
        return [
            'training_session_id' => ['prohibited'],
            'allowance' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'required_skills' => ['nullable', 'string', 'max:2000'],
            ...\App\Support\ApplicationQuestions::rules(),
            'working_arrangement' => ['nullable', 'in:On-site,Hybrid,Remote'],
            'working_hours' => ['prohibited'],
            'starts_on' => ['nullable', 'date_format:Y-m-d', RecruitmentDates::onOrAfterToday('Choose today or a future internship start date.')],
            'ends_on' => ['prohibited'],
            'duration' => ['nullable', 'string', 'max:120'],
            'requirements' => ['required', 'string', 'max:5000'],
            'company_user_id' => ['prohibited'],
            'company_name' => ['required', 'string', 'max:160'],
            'title' => ['required', 'string', 'max:160'], 'location' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:10000'],
            'closing_date' => ['nullable', 'date_format:Y-m-d', RecruitmentDates::afterToday('Choose a future closing date, from tomorrow onward.')],
            'status' => ['prohibited'], 'recruiting_status' => ['prohibited'],
        ];
    }
}
