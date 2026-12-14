<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Requests\Internship;

use App\Http\FormRequest;
use App\Validation\Rule;

class StoreRequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('setRequirements', $this->route('placement'));
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(['report'])],
            'report_category' => ['required', Rule::in(['interim', 'final'])],
            'title' => ['nullable', 'string', 'max:160'],
            'submission_template_id' => ['nullable', 'integer', 'exists:submission_templates,id'],
            'week_start' => ['prohibited'],
            'due_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Kuala_Lumpur')->toDateString()],
            'created_by' => ['prohibited'], 'internship_placement_id' => ['prohibited'],
        ];
    }
}
