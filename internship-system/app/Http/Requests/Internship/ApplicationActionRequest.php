<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Support\RecruitmentDates;
use App\Validation\Rule;

class ApplicationActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');

        return match ($this->route()->getName()) {
            'applications.store' => $this->user()->role === UserRole::Student,
            'applications.response' => $this->user()->can('companyResponse', $application),
            'applications.offer', 'applications.request' => $this->user()->can('studentDecision', $application),
            'applications.confirm' => $this->user()->can('confirm', $application),
            default => $this->user()->can('review', $application),
        };
    }

    public function messages(): array
    {
        return ['proposed_end.after_or_equal' => 'The offer end date cannot be before the start date.',
            'application_answers.*.required' => 'Answer each application question before submitting.',
            'application_answers.*.max' => 'Each application answer must not exceed 4,000 characters.'];
    }

    public function rules(): array
    {
        $pdf = ['nullable', 'file', 'mimes:pdf', 'max:10240'];
        $rules = match ($this->route()->getName()) {
            'applications.store' => ['application_answer' => ['nullable', 'string', 'max:4000', 'prohibits:application_answers'],
                'opportunity_version' => ['nullable', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
                'application_answers' => ['nullable', 'array', 'list', 'max:5'],
                'application_answers.*' => ['required', 'string', 'max:4000'],
                'message' => ['prohibited'], 'student_resume_id' => ['required', 'integer']],
            'applications.response' => [
                'company_response' => ['required', Rule::in(['shortlisted', 'accepted', 'rejected'])],
                'document' => [Rule::requiredIf($this->input('company_response') === 'accepted'), 'nullable', 'file', 'mimes:pdf', 'max:10240'],
                'offer_due_at' => ['prohibited'],
                'letter_method' => ['nullable', Rule::in(['upload'])],
                'department' => ['prohibited'], 'monthly_allowance' => ['prohibited'], 'working_hours' => ['prohibited'],
                'reporting_manager' => ['prohibited'], 'terms' => ['prohibited'], 'signatory' => ['prohibited'],
                'proposed_start' => ['required_if:company_response,accepted', 'nullable', 'date_format:Y-m-d', RecruitmentDates::onOrAfterToday('Choose today or a future start date for the new offer.')],
                'proposed_end' => ['required_if:company_response,accepted', 'nullable', 'date_format:Y-m-d', 'after_or_equal:proposed_start'],
            ],
            'applications.offer' => ['student_decision' => ['required', Rule::in(['accepted', 'declined'])],
                'offer_version' => ['nullable', 'integer'],
                'signed_acceptance' => ['prohibited_unless:student_decision,accepted', ...$pdf]],
            'applications.request' => ['document' => $pdf],
            'applications.review' => [
                'academic_decision' => ['required', Rule::in(['approved', 'rejected', 'changes_requested'])],
                'academic_comment' => ['required_unless:academic_decision,approved', 'nullable', 'string', 'max:4000'],
            ],
            default => [],
        };
        foreach (['student_id', 'company_id', 'status', 'lifecycle_status', 'offer_letter_path', 'reviewed_by',
            'supervisor_id', 'academic_reviewed_by', 'training_session_id', 'admin_decision'] as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }
}

