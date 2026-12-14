<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Capsule\Manager as Database;

final class Password
{
    public const PASSWORD_RESET = 'password.reset';

    public const INVALID_TOKEN = 'password.invalid';

    public static function createToken(User $user): string
    {
        $token = bin2hex(random_bytes(32));
        Database::table('password_reset_tokens')->updateOrInsert(['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()]);

        return $token;
    }

    public static function deleteToken(User $user): void
    {
        Database::table('password_reset_tokens')->where('email', $user->email)->delete();
    }

    public static function reset(array $data, callable $callback): string
    {
        $record = Database::table('password_reset_tokens')->where('email', $data['email'])->lockForUpdate()->first();
        $user = User::where('email', $data['email'])->first();
        if (! $record || ! $user || Carbon::parse($record->created_at)->lt(now()->subMinutes(10))
            || ! Hash::check($data['token'], $record->token)) {
            return self::INVALID_TOKEN;
        }
        $callback($user, $data['password']);
        self::deleteToken($user);

        return self::PASSWORD_RESET;
    }
}
