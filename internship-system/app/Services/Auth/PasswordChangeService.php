<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Hash;
use App\Core\Password;
use App\Enums\AccountStatus;
use App\Enums\CodeDelivery;
use App\Enums\EmailCodePurpose;
use App\Models\EmailCode;
use App\Models\User;
use App\Support\WorkflowRules;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Support\Str;

final class PasswordChangeService
{
    public function __construct(private EmailCodeService $codes) {}

    public function requestCode(User $actor): array
    {
        $account = DB::transaction(function () use ($actor): User {
            $account = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            WorkflowRules::check($account->status === AccountStatus::Active && $account->email === $actor->email,
                'Your account changed. Sign in again before requesting a code.', 'code');

            return $account;
        });

        return $this->deliver($account);
    }

    public function resendCode(User $actor, array $grant): array
    {
        $account = User::findOrFail($actor->id);
        WorkflowRules::check($this->matches($account, $grant) && ($grant['stage'] ?? null) === 'code',
            'Start email verification again to request a new code.', 'code');

        return $this->deliver($account);
    }

    public function pending(User $actor, mixed $grant): bool
    {
        if (! $this->matches($actor, $grant) || ($grant['stage'] ?? null) !== 'code') return false;
        $challenge = $this->challenge($actor)->first();

        return $challenge && ! str_starts_with($challenge->code_hash, 'verified:')
            && hash_equals($grant['challenge'], hash('sha256', $challenge->code_hash));
    }

    public function verified(User $actor, mixed $grant): bool
    {
        if (! $this->matches($actor, $grant) || ($grant['stage'] ?? null) !== 'verified') return false;
        $proof = $this->challenge($actor)->first();

        return $proof && $proof->expires_at->gt(now()) && str_starts_with($proof->code_hash, 'verified:')
            && hash_equals($grant['challenge'], hash('sha256', $proof->code_hash));
    }

    public function verifyCode(User $actor, mixed $grant, #[\SensitiveParameter] string $code): ?array
    {
        return DB::transaction(function () use ($actor, $grant, $code): ?array {
            $account = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (! $this->pending($account, $grant)) return null;
            $proof = null;
            $sentAt = $this->challenge($account)->first()->sent_at;
            // Replace the used code with proof invalidated by the next code request.
            $valid = $this->codes->consume($account, EmailCodePurpose::ChangePassword, $code,
                function (User $user) use (&$proof, $sentAt): void {
                    $challenge = EmailCode::create(['user_id' => $user->id, 'purpose' => EmailCodePurpose::ChangePassword,
                        'code_hash' => 'verified:'.hash('sha256', Str::random(64)), 'attempts' => 0,
                        'sent_at' => $sentAt, 'expires_at' => now()->addMinutes(10)]);
                    $proof = $this->grant($user, $challenge, 'verified');
                });

            return $valid ? $proof : null;
        });
    }

    public function change(User $actor, mixed $grant, #[\SensitiveParameter] string $currentPassword,
        #[\SensitiveParameter] string $password, string $currentSessionId): bool
    {
        return DB::transaction(function () use ($actor, $grant, $currentPassword, $password, $currentSessionId): bool {
            $account = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (! $this->verified($account, $grant)) return false;
            WorkflowRules::check(Hash::check($currentPassword, $account->password), 'The current password is incorrect.', 'current_password');
            WorkflowRules::check(! Hash::check($password, $account->password), 'Choose a new password different from your current password.', 'password');

            $account->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            Password::deleteToken($account);
            $account->emailCodes()->delete();
            $account->sessions()->where('id', '!=', $currentSessionId)->delete();

            return true;
        });
    }

    public function cancel(User $actor, mixed $grant): void
    {
        DB::transaction(function () use ($actor, $grant): void {
            $account = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            if (! $this->matches($account, $grant)) return;
            $challenge = $this->challenge($account)->lockForUpdate()->first();
            if ($challenge && hash_equals($grant['challenge'], hash('sha256', $challenge->code_hash))) {
                $challenge->delete();
            }
        });
    }

    private function deliver(User $account): array
    {
        $delivery = $this->codes->send($account, EmailCodePurpose::ChangePassword);
        $challenge = $this->challenge($account)->first();
        $grant = null;
        if ($delivery !== CodeDelivery::Failed && $challenge && $challenge->expires_at->gt(now())
            && ! str_starts_with($challenge->code_hash, 'verified:')) {
            $grant = $this->grant($account, $challenge, 'code');
        }

        return compact('delivery', 'grant');
    }

    private function grant(User $account, EmailCode $challenge, string $stage): array
    {
        return ['user_id' => $account->id, 'email' => $account->email, 'stage' => $stage,
            'password' => hash('sha256', $account->password), 'challenge' => hash('sha256', $challenge->code_hash),
            'expires_at' => $challenge->expires_at->timestamp];
    }

    private function matches(User $account, mixed $grant): bool
    {
        return is_array($grant) && isset($grant['user_id'], $grant['email'], $grant['password'], $grant['challenge'], $grant['expires_at'])
            && is_int($grant['expires_at']) && is_string($grant['password']) && is_string($grant['challenge'])
            && $grant['user_id'] === $account->id && $grant['email'] === $account->email && $account->status === AccountStatus::Active
            && $grant['expires_at'] > now()->timestamp
            && hash_equals($grant['password'], hash('sha256', $account->password));
    }

    private function challenge(User $account): \Illuminate\Database\Eloquent\Builder
    {
        return EmailCode::where('user_id', $account->id)->where('purpose', EmailCodePurpose::ChangePassword);
    }
}
