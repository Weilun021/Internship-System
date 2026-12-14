<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Admin;

use App\Enums\AccountStatus;
use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\SupervisorCapacity;
use App\Models\User;
use App\Validation\Rule;
use Illuminate\Support\Str;

class UpdateSupervisorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()->can('manageSupervisors', User::class)
            && $this->route('supervisor')->role === UserRole::Supervisor;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'email' => ['sometimes', 'required', 'email', 'max:254', Rule::unique('users')->ignore($this->route('supervisor'))],
            'status' => ['sometimes', 'required', Rule::enum(AccountStatus::class)],
            'faculty' => ['required', Rule::enum(Faculty::class)],
            'branch' => ['required', Rule::enum(Branch::class)],
            'training_session_id' => ['nullable', 'integer', 'required_with:capacity', 'exists:training_sessions,id'],
            'capacity' => ['nullable', 'integer', 'required_with:training_session_id', 'between:0,'.SupervisorCapacity::MAX_CAPACITY],
        ];
    }
}
