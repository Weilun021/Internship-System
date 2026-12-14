<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use Illuminate\Database\Capsule\Manager as Database;

final class Session implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    private mixed $lock = null;

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('internship_native_session');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => config('session.secure'),
            'httponly' => true, 'samesite' => 'Lax']);
        session_set_save_handler($this, true);
        session_start();
        if (isset($_SESSION['_obsolete_at']) || ($_SESSION['_last_activity'] ?? time()) < time() - 7200) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        $_SESSION['_last_activity'] = time();
        foreach ($_SESSION['_flash_old'] ?? [] as $key) {
            if (! in_array($key, $_SESSION['_flash_new'] ?? [], true)) {
                unset($_SESSION[$key]);
            }
        }
        $_SESSION['_flash_old'] = $_SESSION['_flash_new'] ?? [];
        $_SESSION['_flash_new'] = [];
        $this->token();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION ?? [];
        foreach (explode('.', $key) as $part) {
            if (! is_array($value) || ! array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    public function put(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $target = &$_SESSION;
        foreach ($parts as $part) {
            $target = &$target[$part];
        }
        $target = $value;
    }

    public function flash(string $key, mixed $value): void
    {
        $this->put($key, $value);
        $_SESSION['_flash_new'][] = $key;
    }

    public function forget(string|array $keys): void
    {
        foreach ((array) $keys as $key) {
            $parts = explode('.', $key);
            $last = array_pop($parts);
            $target = &$_SESSION;
            foreach ($parts as $part) {
                if (! isset($target[$part]) || ! is_array($target[$part])) {
                    continue 2;
                }
                $target = &$target[$part];
            }
            unset($target[$last]);
        }
    }

    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->get($key, $default);
        $this->forget($key);

        return $value;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function getId(): string
    {
        return session_id();
    }

    public function regenerate(): void
    {
        $_SESSION['_obsolete_at'] = time();
        session_regenerate_id(false);
        unset($_SESSION['_obsolete_at']);
        $this->regenerateToken();
    }

    public function invalidate(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function regenerateToken(): void
    {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }

    public function token(): string
    {
        if (! isset($_SESSION['_token'])) {
            $this->regenerateToken();
        }

        return $_SESSION['_token'];
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if (is_resource($this->lock)) {
            flock($this->lock, LOCK_UN);
            fclose($this->lock);
        }
        $this->lock = null;

        return true;
    }

    public function read(string $id): string
    {
        $this->close();
        $directory = storage_path('framework/native-sessions');
        $this->lock = fopen($directory.'/'.hash('sha256', $id).'.lock', 'c');
        if (! $this->lock || ! flock($this->lock, LOCK_EX)) {
            throw new \RuntimeException('Session storage is unavailable.');
        }
        $record = Database::table('sessions')->where('id', $id)->first();

        return $record && str_starts_with($record->payload, 'native:') && $record->last_activity > time() - 7200
            ? (base64_decode(substr($record->payload, 7), true) ?: '') : '';
    }

    public function write(string $id, string $data): bool
    {
        Database::table('sessions')->updateOrInsert(['id' => $id], [
            'user_id' => $_SESSION['auth_user_id'] ?? null, 'ip_address' => request()->getClientIp(),
            'user_agent' => substr((string) request()->headers->get('User-Agent'), 0, 500),
            'payload' => 'native:'.base64_encode($data), 'last_activity' => time(),
        ]);

        return true;
    }

    public function destroy(string $id): bool
    {
        Database::table('sessions')->where('id', $id)->delete();

        return true;
    }

    public function validateId(string $id): bool
    {
        $record = Database::table('sessions')->where('id', $id)->first();

        return $record && str_starts_with($record->payload, 'native:') && $record->last_activity > time() - 7200;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function gc(int $max_lifetime): int|false
    {
        return Database::table('sessions')->where('last_activity', '<', time() - 7200)->delete();
    }
}
