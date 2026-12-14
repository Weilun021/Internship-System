<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Hash;
use App\Core\Log;
use App\Core\RateLimiter;
use App\Enums\AccountStatus;
use App\Enums\CodeDelivery;
use App\Enums\EmailCodePurpose;
use App\Models\EmailCode;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use Closure;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailCodeService
{
    public const LIFETIME_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public function send(User $user, EmailCodePurpose $purpose): CodeDelivery
    {
        if (config('mail.default') === 'array' && ! app()->environment('testing')) {
            return CodeDelivery::Failed;
        }
        // Never log verification codes for real accounts.
        if (config('mail.default') === 'log' && ! str_ends_with($user->email, '@example.test')) {
            return CodeDelivery::Failed;
        }

        $issued = DB::transaction(function () use ($user, $purpose): ?array {
            // Lock the account before replacing its code.
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($account->email !== $user->email || $account->status !== AccountStatus::Active
                || ($purpose === EmailCodePurpose::VerifyEmail && $account->hasVerifiedEmail())) {
                return null;
            }
            $challenge = $this->challenge($user, $purpose)->first();
            $sendKey = 'email-code:send:'.$purpose->value.':'.$user->id;

            if ($challenge?->sent_at?->greaterThan(now()->subMinute())
                || RateLimiter::tooManyAttempts($sendKey, 5)) {
                return null;
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $challenge = EmailCode::updateOrCreate(
                ['user_id' => $user->id, 'purpose' => $purpose],
                [
                    'code_hash' => Hash::make($code),
                    'attempts' => 0,
                    'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES),
                    'sent_at' => now(),
                ],
            );
            RateLimiter::hit($sendKey, 3600);

            return ['code' => $code, 'hash' => $challenge->code_hash];
        });

        if ($issued === null) {
            return CodeDelivery::Limited;
        }

        try {
            // Send after the transaction without queuing plaintext codes.
            $user->notify(new EmailVerificationCode($issued['code'], $purpose));
        } catch (TransportExceptionInterface $exception) {
            $this->challenge($user, $purpose)
                ->where('code_hash', $issued['hash'])
                ->delete();

            Log::warning('Verification email delivery failed.', [
                'user_id' => $user->id,
                'purpose' => $purpose->value,
                'exception_type' => $exception::class,
            ]);

            return CodeDelivery::Failed;
        }

        return CodeDelivery::Sent;
    }

    public function consume(User $user, EmailCodePurpose $purpose, string $code, Closure $onSuccess): bool
    {
        return DB::transaction(function () use ($user, $purpose, $code, $onSuccess): bool {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->email !== $user->email || $lockedUser->status !== AccountStatus::Active) {
                return false;
            }

            $challenge = $this->challenge($lockedUser, $purpose)->lockForUpdate()->first();

            if (! $challenge || $challenge->expires_at->lte(now()) || $challenge->attempts >= self::MAX_ATTEMPTS) {
                return false;
            }

            if (! Hash::check($code, $challenge->code_hash)) {
                $challenge->increment('attempts');

                return false;
            }

            $challenge->delete();
            $onSuccess($lockedUser);

            return true;
        });
    }

    private function challenge(User $user, EmailCodePurpose $purpose): Builder
    {
        return EmailCode::where('user_id', $user->id)->where('purpose', $purpose);
    }
}
