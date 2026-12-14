<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Http\FormRequest;
use App\Support\RecruitmentDates;

class RecruitmentToolsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('companyResponse', $this->route('application'));
    }

    public function rules(): array
    {
        return $this->route()->getName() === 'applications.note'
            ? ['kind' => ['required', 'in:Recruitment note,Interview feedback,Next action'], 'body' => ['required', 'string', 'max:4000']]
            : ['offer_due_at' => ['required', 'date_format:Y-m-d\\TH:i', RecruitmentDates::futureTime('Choose an offer deadline later than the current Malaysia date and time.')], 'reason' => ['required', 'string', 'max:1000']];
    }
}
