<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class ReviewOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['closed'])],
            'recruiting_status' => ['prohibited'],
            'training_session_id' => ['prohibited'],
        ];
    }
}
