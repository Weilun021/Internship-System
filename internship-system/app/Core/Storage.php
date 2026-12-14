<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

final class Storage
{
    public static function disk(string $name = 'local'): self
    {
        if ($name !== 'local') {
            throw new \InvalidArgumentException('Only private local storage is configured.');
        }

        return new self;
    }

    public function path(string $path): string
    {
        if ($path === '' || str_contains($path, '\\') || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, ':')) {
            throw new \InvalidArgumentException('Invalid private path.');
        }

        return rtrim(config('filesystems.private_root'), '/\\').'/'.$path;
    }

    public function exists(string $path): bool
    {
        return is_file($this->path($path));
    }

    public function put(string $path, mixed $contents): bool
    {
        $target = $this->path($path);
        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0700, true);
        }

        return file_put_contents($target, $contents, LOCK_EX) !== false;
    }

    public function get(string $path): string
    {
        $data = file_get_contents($this->path($path));
        if ($data === false) {
            throw new \RuntimeException('Private file unavailable.');
        }

        return $data;
    }

    public function delete(string|array $paths): bool
    {
        $ok = true;
        foreach ((array) $paths as $path) {
            if ($this->exists($path)) {
                $ok = unlink($this->path($path)) && $ok;
            }
        }

        return $ok;
    }

    public function files(string $directory): array
    {
        $path = $this->path($directory);
        if (! is_dir($path)) {
            return [];
        }

        return array_values(array_map(fn ($file) => $directory.'/'.basename($file), array_filter(glob($path.'/*') ?: [], 'is_file')));
    }

    public function mimeType(string $path): string
    {
        return (new \finfo(FILEINFO_MIME_TYPE))->file($this->path($path));
    }

    public function size(string $path): int
    {
        return filesize($this->path($path));
    }

    public function download(string $path, string $name, array $headers = []): BinaryFileResponse
    {
        $response = new BinaryFileResponse($this->path($path), 200, $headers, false);

        return $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name, preg_replace('/[^a-zA-Z0-9._-]/', '_', $name));
    }

    public function response(string $path, ?string $name = null, array $headers = []): BinaryFileResponse
    {
        return new BinaryFileResponse($this->path($path), 200, $headers, false);
    }
}
