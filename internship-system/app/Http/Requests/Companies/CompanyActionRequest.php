<?php
/* Module owner: Edward Long Wai Pin. Module: M2 Companies and Opportunities. */

namespace App\Http\Requests\Companies;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\Company;
use App\Services\Companies\CompanyManagementService;
use App\Validation\Rule;

class CompanyActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->routeIs('companies.review') ? $this->user()->role === UserRole::Admin
            : $this->user()->role === UserRole::Company;
    }

    public function rules(): array
    {
        if ($this->routeIs('companies.review')) {
            return ['verification_status' => ['required', Rule::in(['approved', 'rejected', 'changes_requested'])],
                'verification_comment' => ['required_unless:verification_status,approved', 'nullable', 'string', 'max:4000']];
        }

        return [
            'name' => ['required', 'string', 'max:160'], 'address' => ['required', 'string', 'max:500'],
            'industry' => ['nullable', 'string', 'max:160'],
            'registration_number' => ['required', 'string', 'regex:'.Company::REGISTRATION_NUMBER_PATTERN],
            'website' => ['sometimes', 'required', 'url:http,https', 'max:2000'],
            'description' => ['sometimes', 'required', 'string', 'max:4000'],
            'document' => [app(CompanyManagementService::class)->hasRegistrationDocument($this->user()?->company) ? 'nullable' : 'required',
                'file', 'mimes:pdf', 'max:10240'],
            'user_id' => ['prohibited'], 'verification_status' => ['prohibited'], 'verified_by' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return ['registration_number.regex' => 'Enter a registration number containing exactly 12 digits.',
            'document.required' => 'Upload the Company registration PDF before submitting for verification.',
            'document.mimes' => 'Choose a PDF file for the Company registration document.'];
    }
}

