<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Support\Collection;

final class Auth
{
    private ?User $account = null;

    private ?User $lastAttempted = null;

    private bool $resolved = false;

    public static function guard(): self
    {
        return auth();
    }

    public static function logout(): void
    {
        auth()->signOut();
    }

    public function user(): ?User
    {
        if ($this->resolved) {
            return $this->account;
        }
        $this->resolved = true;
        $id = session()->get('auth_user_id');
        if ($id) {
            $account = User::find($id);
            if ($account && hash_equals((string) session()->get('auth_password_hash'), $account->password)) {
                return $this->account = $account;
            }
            session()->forget(['auth_user_id', 'auth_password_hash']);
        }
        $cookie = request()->cookies->get('internship_native_remember');
        if (is_string($cookie) && preg_match('/^([0-9]+):([a-f0-9]{64})$/', $cookie, $parts)) {
            $account = User::find($parts[1]);
            if ($account && $account->status === AccountStatus::Active
                && is_string($account->remember_token) && hash_equals($account->remember_token, hash('sha256', $parts[2]))) {
                session()->regenerate();
                $this->login($account, true);

                return $this->account;
            }
        }

        return null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        return $this->user()?->id;
    }

    public function attemptWhen(array|Collection $credentials, callable $allow, bool $remember = false): bool
    {
        $this->lastAttempted = User::where('email', $credentials['email'])->first();
        $hash = $this->lastAttempted?->password ?? '$2y$12$XClFubabVZq1YK43cNZZHeUuGFY6U2uKrSb0YPzz2/x1qyyKSoAg6';
        if (! password_verify($credentials['password'], $hash) || ! $this->lastAttempted || ! $allow($this->lastAttempted)) {
            return false;
        }
        session()->regenerate();
        $this->login($this->lastAttempted, $remember);

        return true;
    }

    public function getLastAttempted(): ?User
    {
        return $this->lastAttempted;
    }

    public function login(User $user, bool $remember = false): void
    {
        $this->resolved = true;
        $this->account = $user;
        session()->put('auth_user_id', $user->id);
        session()->put('auth_password_hash', $user->password);
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $user->forceFill(['remember_token' => hash('sha256', $token)])->save();
            setcookie('internship_native_remember', $user->id.':'.$token, ['expires' => time() + 2592000,
                'path' => '/', 'secure' => config('session.secure'), 'httponly' => true, 'samesite' => 'Lax']);
        }
    }

    public function signOut(): void
    {
        $user = $this->user();
        if ($user) {
            $user->forceFill(['remember_token' => bin2hex(random_bytes(30))])->save();
        }
        $this->account = null;
        $this->resolved = true;
        session()->forget(['auth_user_id', 'auth_password_hash']);
        setcookie('internship_native_remember', '', ['expires' => 1, 'path' => '/', 'secure' => config('session.secure'),
            'httponly' => true, 'samesite' => 'Lax']);
    }
}
