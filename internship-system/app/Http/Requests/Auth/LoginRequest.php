<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Auth;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Enums\AccountStatus;
use App\Http\FormRequest;
use App\Models\User;
use App\Validation\ValidationException;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    private const MAX_FAILED_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:2048'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function authenticate(): ?User
    {
        $email = Str::lower(trim((string) $this->string('email')));
        $throttleKeys = ['login:'.hash('sha256', $email.'|'.$this->ip()), 'login-account:'.hash('sha256', $email)];

        $retryAfter = 0;
        foreach ($throttleKeys as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_FAILED_ATTEMPTS)) {
                $retryAfter = max($retryAfter, RateLimiter::availableIn($key));
            }
        }
        if ($retryAfter > 0) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Try again in '.$retryAfter.' seconds.',
            ]);
        }
        foreach ($throttleKeys as $key) {
            if (! RateLimiter::consume($key, self::MAX_FAILED_ATTEMPTS, self::LOCKOUT_SECONDS)) {
                throw ValidationException::withMessages(['email' => 'Too many sign-in attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
            }
        }

        $credentials = $this->safe()->only(['email', 'password']);
        $guard = Auth::guard();
        $blockedStatus = null;
        // Check account status only after verifying the password.
        $canSignIn = function (User $user) use (&$blockedStatus): bool {
            if ($user->status === AccountStatus::Active) return true;
            $blockedStatus = $user->status;

            return false;
        };

        $signedIn = $guard->attemptWhen($credentials, $canSignIn, $this->boolean('remember'));

        if (! $signedIn) {
            if ($blockedStatus !== null) {
                throw ValidationException::withMessages([
                    'email' => 'Your account has been marked '.$blockedStatus->value.' by an administrator. Contact support for assistance.',
                ]);
            }
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        foreach ($throttleKeys as $key) RateLimiter::clear($key);

        return null;
    }
}
