<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class ReportAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $this->user()->role === UserRole::Supervisor
            && (! $assignment || $assignment->supervisor_id === $this->user()->id);
    }

    public function rules(): array
    {
        $structured = $this->route('assignment')?->report_items !== null || $this->input('items') !== null;
        $rules = $structured ? ['title' => ['required', 'string', 'max:160'],
            'items' => ['required', 'array', 'min:2', 'max:21'], 'items.*.key' => ['nullable', 'string', 'max:32'],
            'items.*.report_category' => ['required', Rule::in(['interim', 'final'])],
            'items.*.subtitle' => ['required', 'string', 'max:160'], 'items.*.instructions' => ['required', 'string', 'max:10000'],
            'items.*.due_at' => ['required', 'date_format:Y-m-d']]
            : ['title' => ['required', 'string', 'max:160'], 'description' => ['required', 'string', 'max:10000'], 'due_at' => ['required', 'date_format:Y-m-d']];
        if ($this->route('assignment')) {
            return $rules + ['revision' => ['required', 'integer', 'min:1'],
                'placement_ids' => ['prohibited'], 'training_session_id' => ['prohibited'], 'audience' => ['prohibited']];
        }

        return $rules + ['training_session_id' => ['required', 'integer', 'min:1'],
            'audience' => ['required', Rule::in(['all', 'selected'])],
            'placement_ids' => ['nullable', 'array', 'max:500'], 'placement_ids.*' => ['required', 'integer', 'min:1']];
    }
}
