<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Http\Requests\Auth;

final class PasswordChangeVerificationRequest extends PasswordChangeCodeRequest
{
    public function rules(): array
    {
        return array_replace(parent::rules(), ['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);
    }
}
