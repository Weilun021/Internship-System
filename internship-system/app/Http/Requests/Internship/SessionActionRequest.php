<?php
/* Module owner: Leow Wei Lun. Module: M3 Applications and Placements. */

namespace App\Http\Requests\Internship;

use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Support\RecruitmentDates;

class SessionActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === UserRole::Admin;
    }

    public function rules(): array
    {
        return match ($this->route()->getName()) {
            'sessions.store' => self::creationRules(),
            'sessions.assign' => [
                'student_id' => ['required_without:student_ids', 'prohibits:student_ids', 'integer', 'exists:users,id'],
                'student_ids' => ['required_without:student_id', 'array', 'min:1', 'max:100'],
                'student_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
                'supervisor_id' => ['required', 'integer', 'exists:users,id'],
                'reason' => ['nullable', 'string', 'max:500'],
            ],
            default => [],
        };
    }

    public static function creationRules(): array
    {
        return [
            'remark' => ['nullable', 'string', 'max:2000'],
            'name' => ['required', 'string', 'max:120', 'unique:training_sessions'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after:'.RecruitmentDates::today()],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after:starts_on'],
            'application_deadline' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'starts_on.after' => 'Choose a cohort start date after today in Malaysia time.',
            'name.unique' => 'This cohort name is already in use.',
        ];
    }
}
