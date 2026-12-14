<?php
/* Module owner: Edward Long Wai Pin. Module: M1 Accounts and Users. */

namespace App\Services\Auth;

use App\Core\Hash;
use App\Core\Log;
use App\Core\RateLimiter;
use App\Enums\AccountStatus;
use App\Enums\CodeDelivery;
use App\Enums\EmailCodePurpose;
use App\Enums\UserRole;
use App\Models\PendingRegistration;
use App\Models\TrainingSession;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EmailVerification;
use App\Support\PhoneNumber;
use App\Support\StudentInternshipPeriod;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class RegistrationService
{
    public const NOTICE = 'If registration can proceed, a verification code will be sent to your email. If you already have an account, sign in or reset your password.';

    public function begin(array $validated): string
    {
        // Keep signup pending until the email code is verified.
        $expired = PendingRegistration::where('expires_at', '<=', now())->limit(100)->pluck('id');
        if ($expired->isNotEmpty()) PendingRegistration::whereIn('id', $expired)->delete();

        $token = Str::random(64);
        PendingRegistration::create([
            'id' => hash('sha256', $token), 'email' => $validated['email'],
            'payload' => $this->payload($validated), 'expires_at' => now()->addHour(),
        ]);
        $this->resend($token);

        return $token;
    }

    public function resend(string $token): CodeDelivery
    {
        $id = hash('sha256', $token);
        $pending = PendingRegistration::find($id);
        if (! $pending || $pending->expires_at->lte(now())) return CodeDelivery::Limited;

        // Use the same delivery limits for new and existing accounts.
        $key = 'registration-code:'.hash('sha256', $pending->email);
        if (! RateLimiter::consume($key.':cooldown', 1, 60)
            || ! RateLimiter::consume($key.':hour', 5, 3600)) return CodeDelivery::Limited;

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = Hash::make($code);
        $recipient = DB::transaction(function () use ($id, $hash): ?User {
            $pending = PendingRegistration::whereKey($id)->lockForUpdate()->first();
            if (! $pending || $pending->expires_at->lte(now())) return null;
            $pending->forceFill(['code_hash' => $hash, 'attempts' => 0, 'sent_at' => now()])->save();

            return new User(['name' => $pending->payload['name'], 'email' => $pending->email]);
        });
        if (! $recipient) return CodeDelivery::Limited;

        try {
            $recipient->notify(new EmailVerificationCode($code, EmailCodePurpose::VerifyEmail));
        } catch (TransportExceptionInterface $error) {
            PendingRegistration::whereKey($id)->where('code_hash', $hash)->update(['code_hash' => null]);
            Log::warning('Registration email delivery failed.', ['exception_type' => $error::class]);

            return CodeDelivery::Failed;
        }

        return CodeDelivery::Sent;
    }

    /** Returns null for an invalid challenge, or false if verified details cannot create an account. */
    public function finish(string $token, #[\SensitiveParameter] string $code): ?bool
    {
        $id = hash('sha256', $token);
        try {
            return DB::transaction(function () use ($id, $code): ?bool {
                $pending = PendingRegistration::whereKey($id)->lockForUpdate()->first();
                if (! $pending || ! $pending->code_hash || $pending->expires_at->lte(now())
                    || ! $pending->sent_at || $pending->sent_at->lte(now()->subMinutes(10))
                    || $pending->attempts >= EmailCodeService::MAX_ATTEMPTS) return null;

                if (! Hash::check($code, $pending->code_hash)) {
                    $pending->increment('attempts');
                    return null;
                }

                $payload = $pending->payload;
                $pending->delete();

                return $this->createAccount($payload, true);
            });
        } catch (QueryException $error) {
            // Database constraints also prevent concurrent duplicate accounts.
            if (! in_array((string) $error->getCode(), ['23000', '23505'], true)) throw $error;
            PendingRegistration::whereKey($id)->delete();

            return false;
        }
    }

    public function registerLocallyWithoutVerification(array $validated): bool
    {
        if (EmailVerification::required()) throw new \LogicException('Registration verification is required.');

        return DB::transaction(fn () => $this->createAccount($this->payload($validated), false));
    }

    private function payload(array $validated): array
    {
        $payload = Arr::only($validated, ['account_type', 'name', 'email', 'phone_number', 'company_name',
            'website', 'description', 'address', 'registration_number', 'student_id', 'faculty', 'branch', 'training_session_id']);
        $payload['password'] = Hash::make($validated['password']);

        return $payload;
    }

    private function createAccount(array $payload, bool $verified): bool
    {
        if (! PhoneNumber::valid($payload['phone_number'] ?? null)) return false;
        if (User::withTrashed()->whereRaw('LOWER(email) = ?', [$payload['email']])->lockForUpdate()->first()) return false;
        $role = UserRole::from($payload['account_type']);
        if (! in_array($role, [UserRole::Student, UserRole::Company], true)) return false;
        $cohort = null;
        if ($role === UserRole::Student) {
            $cohort = TrainingSession::whereKey($payload['training_session_id'])->lockForUpdate()->first();
            if (! $cohort?->acceptsApplications()
                || User::withTrashed()->where('student_id', $payload['student_id'])->exists()) return false;
        }

        $user = new User(Arr::only($payload, ['name', 'email', 'phone_number', 'password']));
        $user->role = $role;
        $user->status = AccountStatus::Active;
        $user->registration_verification_required = true;
        if ($verified) $user->email_verified_at = now();
        if ($role === UserRole::Student) {
            $user->student_id = $payload['student_id'];
            $user->faculty = $payload['faculty'];
            $user->branch = $payload['branch'];
            $user->training_session_id = $cohort->id;
            StudentInternshipPeriod::syncProfileDates($user, $cohort);
        }
        $user->save();
        if ($role === UserRole::Company) {
            $user->company()->create(['name' => $payload['company_name'],
                ...Arr::only($payload, ['website', 'description', 'address', 'registration_number'])]);
        }

        return true;
    }
}
