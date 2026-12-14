<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Http\FormRequest;

class RecruitmentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('application');
        $student = $this->user()->can('studentDecision', $record);
        $company = $this->user()->can('companyResponse', $record);

        return match ($this->route('action')) {
            'review', 'complete' => $company,
            'message' => $student || $company,
            default => false,
        };
    }

    public function rules(): array
    {
        return match ($this->route('action')) {
            'message' => ['body' => ['required', 'string', 'max:4000']],
            'complete' => ['meeting_id' => ['required', 'integer']],
            default => [],
        };
    }
}
