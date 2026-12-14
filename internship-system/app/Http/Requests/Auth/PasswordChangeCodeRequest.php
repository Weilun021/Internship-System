<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Auth;

use App\Http\FormRequest;

class PasswordChangeCodeRequest extends FormRequest
{
    public function rules(): array
    {
        return ['current_password' => ['prohibited'], 'password' => ['prohibited'], 'code' => ['prohibited'],
            'email' => ['prohibited'], 'user_id' => ['prohibited'], 'purpose' => ['prohibited'],
            'email_verified_at' => ['prohibited'], 'token' => ['prohibited'], 'grant' => ['prohibited']];
    }
}
