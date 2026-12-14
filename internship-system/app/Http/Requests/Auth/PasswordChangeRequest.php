<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Auth;

use App\Http\FormRequest;
use App\Support\PasswordRules;

final class PasswordChangeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['password' => PasswordRules::confirmed(), 'current_password' => ['required', 'string', 'max:2048'], 'code' => ['prohibited'],
            'email' => ['prohibited'], 'user_id' => ['prohibited'], 'purpose' => ['prohibited'],
            'email_verified_at' => ['prohibited'], 'token' => ['prohibited'], 'grant' => ['prohibited']];
    }
}
