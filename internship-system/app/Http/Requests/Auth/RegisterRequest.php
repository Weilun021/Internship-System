<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Auth;

use App\Enums\Branch;
use App\Enums\Faculty;
use App\Enums\UserRole;
use App\Http\FormRequest;
use App\Models\Company;
use App\Support\PasswordRules;
use App\Support\PhoneNumber;
use App\Validation\Rule;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'account_type' => $this->routeIs('company.register.store') ? UserRole::Company->value : UserRole::Student->value,
        ]);

        foreach (['email', 'name'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $this->merge([$field => $field === 'email' ? Str::lower($value) : $value]);
            }
        }
    }

    public function rules(): array
    {
        $emailRules = ['required', 'string', 'email', 'max:254'];
        $isStudent = $this->accountRole() === UserRole::Student;
        if ($isStudent) {
            $emailRules[] = 'ends_with:@student.tarc.edu.my';
        }

        return [
            'account_type' => ['required', 'string', Rule::in([UserRole::Student->value, UserRole::Company->value])],
            'name' => ['required', 'string', 'max:120', \App\Support\PersonName::withoutNumbers()],
            'email' => $emailRules,
            'company_name' => $isStudent ? ['prohibited'] : ['required', 'string', 'max:160'],
            'registration_number' => $isStudent ? ['prohibited'] : ['required', 'string', 'regex:'.Company::REGISTRATION_NUMBER_PATTERN],
            'address' => $isStudent ? ['prohibited'] : ['required', 'string', 'max:500'],
            'website' => $isStudent ? ['prohibited'] : ['required', 'url:http,https', 'max:2000'],
            'description' => $isStudent ? ['prohibited'] : ['required', 'string', 'max:4000'],
            'student_id' => $isStudent
                ? ['bail', 'required', 'string', 'regex:/\A[0-9]{7}\z/']
                : ['prohibited'],
            'phone_number' => ['bail', 'required', 'string', PhoneNumber::RULE],
            'faculty' => $isStudent
                ? ['bail', 'required', 'string', Rule::enum(Faculty::class)]
                : ['prohibited'],
            'branch' => $isStudent
                ? ['required', Rule::enum(Branch::class)] : ['prohibited'],
            'training_session_id' => $isStudent
                ? ['required', 'integer', Rule::exists('training_sessions', 'id')->where(fn ($query) => $query->where('status', 'open')->whereDate('starts_on', '>', \App\Support\RecruitmentDates::today()))]
                : ['prohibited'],
            'password' => PasswordRules::confirmed(),
            'role' => ['prohibited'],
            'status' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'registration_verification_required' => ['prohibited'],
            'created_by' => ['prohibited'],
            'available_from' => ['prohibited'], 'available_until' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'registration_number.regex' => 'Enter a registration number containing exactly 12 digits.',
            'student_id.required' => 'Enter your Student ID.',
            'student_id.regex' => 'Enter a Student ID containing exactly 7 digits.',
            'faculty.required' => 'Select your faculty.',
            'faculty.enum' => 'Select a faculty from the list.',
            'training_session_id.required' => 'Select your cohort.',
            'training_session_id.exists' => 'Select an open cohort from the list.',
            'phone_number.regex' => PhoneNumber::ERROR,
            'email.ends_with' => 'Use your @student.tarc.edu.my student email address.',
        ];
    }

    public function accountRole(): UserRole
    {
        return $this->input('account_type') === UserRole::Company->value ? UserRole::Company : UserRole::Student;
    }
}
