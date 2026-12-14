<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

final class SafeErrorLog
{
    public static function record(\Throwable $error, string $root, string $stage = 'request'): void
    {
        self::write($root, $stage, $error::class, $error->getFile(), $error->getLine());
    }

    public static function fatal(array $error, string $root): void
    {
        self::write($root, 'shutdown', 'PHP fatal error', (string) ($error['file'] ?? ''), (int) ($error['line'] ?? 0));
    }

    public static function warning(int $severity, string $file, int $line, string $root): void
    {
        self::write($root, 'php', 'PHP error '.$severity, $file, $line);
    }

    private static function write(string $root, string $stage, string $type, string $file, int $line): void
    {
        try {
            $type = strstr($type, '@anonymous', true) ?: $type;
            $normalRoot = rtrim(str_replace('\\', '/', $root), '/');
            $normalFile = str_replace('\\', '/', $file);
            $location = str_starts_with($normalFile, $normalRoot.'/')
                ? substr($normalFile, strlen($normalRoot) + 1) : 'external/'.basename($normalFile);
            $entry = ['time' => gmdate('Y-m-d\TH:i:s\Z'), 'stage' => in_array($stage, ['request', 'bootstrap', 'response', 'shutdown', 'php'], true) ? $stage : 'request',
                'exception' => preg_replace('/[^A-Za-z0-9_\\\\ ]/', '', $type),
                'location' => substr(preg_replace('/[^A-Za-z0-9_\/.\-]/', '_', $location), 0, 240), 'line' => $line];
            $directory = $normalRoot.'/storage/logs';
            if (! is_dir($directory)) @mkdir($directory, 0700, true);
            $encoded = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
            if (@file_put_contents($directory.'/errors.log', $encoded, FILE_APPEND | LOCK_EX) === false) {
                error_log(rtrim($encoded));
            }
        } catch (\Throwable) {
            error_log('Portal diagnostic recording failed.');
        }
    }
}
