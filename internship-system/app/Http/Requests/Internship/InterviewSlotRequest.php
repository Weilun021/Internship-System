<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Http\FormRequest;
use App\Support\PhoneNumber;
use App\Support\RecruitmentDates;
use App\Validation\Rule;

class InterviewSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('companyResponse', $this->route('application'));
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i', RecruitmentDates::futureTime('Choose an interview time later than the current Malaysia date and time.')],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'method' => ['required', 'in:Online,In person,Phone'],
            'location' => ['required_unless:method,Online', 'nullable', 'string', 'max:500',
                Rule::when($this->input('method') === 'Online', 'url:http,https'),
                Rule::when($this->input('method') === 'Phone', PhoneNumber::RULE)],
            'instructions' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function messages(): array
    {
        return ['starts_at.required' => 'Choose the interview start date and time.',
            'ends_at.required' => 'Choose the interview end date and time.',
            'ends_at.after' => 'The interview end time must be after its start time.',
            'location.url' => 'Enter a complete meeting link starting with https:// or http://.',
            'location.regex' => PhoneNumber::ERROR,
            'location.required_unless' => 'Provide the interview location or phone contact.'];
    }
}
