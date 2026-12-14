<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Password;
use App\Enums\AccountStatus;
use App\Enums\EmailCodePurpose;
use App\Models\User;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

class PasswordResetService
{
    public function __construct(private EmailCodeService $codes) {}

    public function sendCode(string $email): void
    {
        $user = User::where('email', $email)->where('status', AccountStatus::Active)->first();

        if ($user) {
            $this->codes->send($user, EmailCodePurpose::ResetPassword);
        }
    }

    public function verifyCode(string $email, string $code): ?array
    {
        $user = User::where('email', $email)->where('status', AccountStatus::Active)->first();
        if (! $user) {
            return null;
        }

        $grant = null;
        $this->codes->consume($user, EmailCodePurpose::ResetPassword, $code, function (User $account) use (&$grant): void {
            if ($account->status !== AccountStatus::Active) {
                return;
            }

            $grant = [
                'email' => $account->email,
                'token' => Password::createToken($account),
                'verified_at' => now()->timestamp,
            ];
        });

        return $grant;
    }

    public function reset(array $grant, string $password): bool
    {
        return DB::transaction(function () use ($grant, $password): bool {
            // Lock the grant so concurrent requests cannot reuse it.
            $user = User::where('email', $grant['email'])->lockForUpdate()->first();
            if (! $user || $user->status !== AccountStatus::Active) {
                return false;
            }

            $status = Password::reset([
                'email' => $grant['email'],
                'token' => $grant['token'],
                'password' => $password,
            ], function (User $account, string $newPassword): void {
                $account->forceFill([
                    'password' => $newPassword,
                    'remember_token' => Str::random(60),
                ])->save();
                $account->sessions()->delete();
                $account->emailCodes()->delete();
            });

            return $status === Password::PASSWORD_RESET;
        });
    }
}
