<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Admin;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Http\FormRequest;
use App\Models\User;
use App\Support\PasswordRules;
use App\Validation\Rule;
use Illuminate\Support\Str;

class StoreSupervisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageSupervisors', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }

        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'password' => PasswordRules::confirmed(),
            'faculty' => ['required', Rule::enum(Faculty::class)],
            'branch' => ['required', Rule::enum(Branch::class)],
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'created_by' => ['prohibited'],
        ];
    }
}
