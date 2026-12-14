<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;

class PlacementSubmissionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $selection = $this->input('accepted_offer_selection');
        if (is_string($selection) && preg_match('/\A([1-9][0-9]*):([0-9]+)\z/', $selection, $parts)) {
            $this->merge(['accepted_offer_id' => $parts[1], 'accepted_offer_version' => $parts[2]]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Student
            && (! $this->route('application') || $this->route('application')->student_id === $this->user()->id);
    }

    public function rules(): array
    {
        $application = $this->route('application');
        $offerId = $this->input('accepted_offer_id');
        if (! $application && (is_int($offerId) || (is_string($offerId) && preg_match('/\A[1-9][0-9]*\z/', $offerId)))) {
            $application = \App\Models\InternshipApplication::where('student_id', $this->user()->id)->find($offerId);
        }

        return [
            'accepted_offer_selection' => ['nullable', 'string', 'regex:/\A[1-9][0-9]*:[0-9]+\z/'],
            'accepted_offer_id' => ['nullable', 'integer', 'min:1'],
            'accepted_offer_version' => [\App\Validation\Rule::requiredIf($this->filled('accepted_offer_id') || ($application && $application->offer_source !== 'external')), 'nullable', 'integer', 'min:0'],
            'training_session_id' => ['prohibited'],
            'registered_company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'company_name' => ['required', 'string', 'max:160'],
            'address' => ['required', 'string', 'max:500'],
            'position' => ['required', 'string', 'max:160'],
            'monthly_allowance' => ['required', 'numeric', 'between:0,99999999.99'],
            'company_supervisor_name' => ['required', 'string', 'max:120'],
            'company_supervisor_email' => ['required', 'email', 'max:254'],
            'proposed_start' => ['required', 'date_format:Y-m-d'],
            'proposed_end' => ['required', 'date_format:Y-m-d', 'after_or_equal:proposed_start'],
            'acceptance_form' => [$application?->acceptance_form_path ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:10240'],
            'parent_acknowledgement' => [$application?->parent_acknowledgement_path ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:10240'],
            'indemnity' => [$application?->indemnity_path ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:10240'],
            'hired_evidence' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'student_id' => ['prohibited'], 'supervisor_id' => ['prohibited'], 'offer_source' => ['prohibited'],
            'company_id' => ['prohibited'], 'company_response' => ['prohibited'], 'academic_decision' => ['prohibited'],
            'status' => ['prohibited'], 'placement_details' => ['prohibited'], 'acceptance_form_path' => ['prohibited'],
            'parent_acknowledgement_path' => ['prohibited'], 'indemnity_path' => ['prohibited'],
            'hired_evidence_path' => ['prohibited'], 'offer_letter_path' => ['prohibited'],
        ];
    }
}

