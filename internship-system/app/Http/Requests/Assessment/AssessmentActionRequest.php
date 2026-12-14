<?php
/* Module owner: Goh Ming Xin. Module: M5 Academic Evaluation and Assessment. */

namespace App\Http\Requests\Assessment;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Validation\Rule;

class AssessmentActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('schemes.*')) {
            return $this->user()->role === UserRole::Admin;
        }
        if ($this->routeIs('evaluations.save')) {
            return $this->user()->can('score', $this->route('evaluation'));
        }
        if ($this->routeIs('results.release')) {
            return $this->user()->can('releaseResult', $this->route('placement'));
        }
        $placement = $this->route('placement') ?? $this->route('evaluation')?->placement;

        return $placement && $this->user()->role === UserRole::Supervisor && $placement->supervisor_id === $this->user()->id;
    }

    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'schemes.store' => [
                'training_session_id' => ['required', 'integer', 'exists:training_sessions,id'],
                'name' => ['required', 'string', 'max:120'],
                'scoring_method' => ['required', Rule::in(['marks', 'rubric'])],
                'academic_weight' => ['prohibited'],
                'company_weight' => ['prohibited'],
            ],
            'schemes.criterion' => [
                'reviewer_type' => ['nullable', Rule::in(['academic'])], 'label' => ['required', 'string', 'max:160'],
                'weight' => ['required', 'integer', 'between:1,100'],
                'maximum_score' => [$this->route('scheme')?->scoring_method === 'marks' ? 'required' : 'nullable', 'integer', 'between:1,10000'],
                'rating_options' => [$this->route('scheme')?->scoring_method === 'rubric' ? 'required' : 'nullable', 'string', 'max:4000'],
            ],
            'evaluations.request' => ['assessment_scheme_id' => ['required', 'integer', 'exists:assessment_schemes,id'], 'due_at' => ['required', 'date_format:Y-m-d\TH:i']],
            'evaluations.assess', 'evaluations.save' => [
                'assessment_scheme_id' => [$this->routeIs('evaluations.assess') ? 'required' : 'nullable', 'integer', 'min:1'],
                'scores' => [$this->input('intent') === 'save' ? 'nullable' : 'required', 'array', 'max:50'],
                'scores.*' => [$this->input('intent') === 'save' ? 'nullable' : 'required', 'string', 'max:160'],
                'criterion_comments' => ['nullable', 'array', 'max:50'],
                'criterion_comments.*' => ['nullable', 'string', 'max:2000'],
                'feedback' => [$this->input('intent') === 'save' ? 'nullable' : 'required', 'string', 'max:10000'],
                'intent' => ['required', Rule::in(['save', 'submit'])],
            ],
            'evaluations.reopen', 'evaluations.edit' => [],
            default => [],
        };
    }
}
