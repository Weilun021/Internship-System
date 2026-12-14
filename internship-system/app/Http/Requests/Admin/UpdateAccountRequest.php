<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Admin;

use App\Enums\AccountStatus;
use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\User;
use App\Validation\Rule;
use Illuminate\Support\Str;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageSupervisors', User::class)
            && in_array($this->route('account')->role, [UserRole::Student, UserRole::Company], true);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('account');
        $emailRules = ['sometimes', 'required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($account)];
        if ($this->input('role') === UserRole::Student->value && $this->input('email') !== Str::lower($account->email)) {
            $emailRules[] = 'ends_with:@student.tarc.edu.my';
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'email' => $emailRules,
            'role' => ['required', Rule::in(['student', 'company'])],
            'status' => ['required', Rule::enum(AccountStatus::class)],
            'faculty' => ['nullable', Rule::enum(Faculty::class)],
            'branch' => ['nullable', Rule::enum(Branch::class)],
            'training_session_id' => $account->role === UserRole::Student
                ? ['sometimes', 'required', 'integer', Rule::exists('training_sessions', 'id')->where(fn ($query) => $query->where('status', 'open')->orWhere('id', $account->training_session_id))]
                : ['prohibited'],
            'reason' => ['nullable', 'string', 'max:500'],
            'password' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }
}
