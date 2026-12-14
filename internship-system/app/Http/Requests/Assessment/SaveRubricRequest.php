<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Http\Requests\Assessment;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class SaveRubricRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'training_session_id' => [$this->route('scheme') ? 'prohibited' : 'required', 'integer', 'exists:training_sessions,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'criteria' => ['required_if:intent,publish', 'nullable', 'array', 'list', 'min:1', 'max:50'],
            'criteria.*' => ['required', 'array:label,maximum_score,description'],
            'criteria.*.label' => ['required', 'string', 'max:160', 'distinct:ignore_case'],
            'criteria.*.maximum_score' => ['required', 'integer', 'between:1,100'],
            'criteria.*.description' => ['nullable', 'string', 'max:2000'],
            'intent' => ['required', Rule::in(['draft', 'publish'])],
        ];
    }

    public function messages(): array
    {
        return ['criteria.required_if' => 'Add at least one criterion before publishing the rubric.',
            'criteria.min' => 'Add at least one criterion before publishing the rubric.'];
    }
}
