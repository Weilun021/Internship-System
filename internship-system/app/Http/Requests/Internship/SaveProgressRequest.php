<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class SaveProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($submission = $this->route('submission')) {
            return $this->user()->can('update', $submission);
        }
        $placement = $this->route('placement');

        return $this->user()->role === UserRole::Student && $placement->student_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(['report'])],
            'report_category' => ['nullable', Rule::in(['interim', 'final'])],
            'title' => ['nullable', 'string', 'max:160'],
            'week_start' => ['prohibited'], 'activities' => ['prohibited'], 'tasks' => ['prohibited'],
            'learning' => ['prohibited'], 'challenges' => ['prohibited'],
            'submission_requirement_id' => ['required', 'integer', 'exists:submission_requirements,id'],
            'document' => ['nullable', 'file', 'mimes:pdf,docx', 'max:10240'],
            'interim_files' => ['nullable', 'array', 'max:2'],
            'interim_files.*' => ['required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'final_files' => ['nullable', 'array', 'max:2'],
            'final_files.*' => ['required', 'file', 'mimes:pdf,docx', 'max:10240'],
            'remove_attachment_ids' => ['nullable', 'array', 'max:12'],
            'remove_attachment_ids.*' => ['required', 'integer', 'min:1'],
            'assignment_revision' => ['nullable', 'integer', 'min:1'],
            'edit_revision' => ['nullable', 'integer', 'min:0'],
            'intent' => ['required', Rule::in(['save', 'submit'])],
            'status' => ['prohibited'], 'student_id' => ['prohibited'], 'document_path' => ['prohibited'],
            'internship_placement_id' => ['prohibited'], 'submitted_at' => ['prohibited'],
            'company_verification' => ['prohibited'],
        ];
    }
}

