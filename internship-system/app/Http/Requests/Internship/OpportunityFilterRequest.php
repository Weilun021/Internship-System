<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class OpportunityFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role !== UserRole::Supervisor;
    }

    public function rules(): array
    {
        $rules = [
            'q' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'availability' => ['nullable', 'string', Rule::in(['all', 'open', 'closed'])],
        ];
        return $rules;
    }
}
