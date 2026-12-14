<?php
/* Module owner: Leow Wei Lun. Module: M4 Internship Reports and Progress. */

namespace App\Http\Requests\Admin;

use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\StudentResource;
use App\Validation\Rule;

class StoreResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(array_keys(StudentResource::CATEGORIES))],
            'training_session_id' => ['nullable', 'integer', 'exists:training_sessions,id'],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
            'description' => ['nullable', 'string', 'max:2000'],
            'document' => ['required_without:documents', 'prohibits:documents', 'file', 'max:10240', 'mimes:pdf,docx'],
            'documents' => ['required_without:document', 'array', 'min:1', 'max:3'],
            'documents.*' => ['required', 'file', 'max:10240', 'mimes:pdf,docx'],
            'uploaded_by' => ['prohibited'], 'document_path' => ['prohibited'], 'extension' => ['prohibited'],
        ];
    }
}
