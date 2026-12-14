<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Http\FormRequest;
use App\Validation\Rule;

class PlacementActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('placement'));
    }

    public function rules(): array
    {
        return ['action' => ['required', Rule::in(['activate', 'terminate'])],
            'reason' => ['required_if:action,terminate', 'nullable', 'string', 'max:500']];
    }
}
