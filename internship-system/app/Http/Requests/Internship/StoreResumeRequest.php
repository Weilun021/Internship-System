<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;

class StoreResumeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Student;
    }

    public function rules(): array
    {
        $fileRules = ['file', 'max:10240', 'mimes:pdf,docx', 'extensions:pdf,docx'];

        return [
            'opportunity_id' => ['nullable', 'integer', 'min:1'],
            'document' => ['required_without:documents', 'prohibits:documents', ...$fileRules],
            'documents' => ['required_without:document', 'array', 'min:1', 'max:5'],
            'documents.*' => ['required', ...$fileRules],
        ];
    }
}

