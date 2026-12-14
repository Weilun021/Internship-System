<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

final class RateLimiter
{
    private static function path(string $key): string
    {
        $directory = storage_path('framework/limits');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        return $directory.'/'.hash('sha256', $key).'.json';
    }

    private static function access(string $key, callable $callback): mixed
    {
        $file = fopen(self::path($key), 'c+');
        if (! $file || ! flock($file, LOCK_EX)) {
            abort(503, 'Request limit storage is unavailable.');
        }
        try {
            $data = json_decode(stream_get_contents($file), true) ?: ['count' => 0, 'expires' => 0];
            if ($data['expires'] <= time()) {
                $data = ['count' => 0, 'expires' => 0];
            }
            $result = $callback($data);
            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($data, JSON_THROW_ON_ERROR));

            return $result;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }

    public static function hit(string $key, int $decay = 60): int
    {
        return self::access($key, function (&$data) use ($decay) {
            if (! $data['expires']) {
                $data['expires'] = time() + $decay;
            }

            return ++$data['count'];
        });
    }

    public static function consume(string $key, int $max, int $decay = 60): bool
    {
        return self::access($key, function (&$data) use ($max, $decay): bool {
            if ($data['count'] >= $max) return false;
            if (! $data['expires']) $data['expires'] = time() + $decay;
            $data['count']++;
            return true;
        });
    }

    public static function tooManyAttempts(string $key, int $max): bool
    {
        return self::access($key, fn (&$data) => $data['count'] >= $max);
    }

    public static function availableIn(string $key): int
    {
        return self::access($key, fn (&$data) => max(0, $data['expires'] - time()));
    }

    public static function clear(string $key): void
    {
        self::access($key, function (&$data) {
            $data = ['count' => 0, 'expires' => 0];
        });
    }
}
