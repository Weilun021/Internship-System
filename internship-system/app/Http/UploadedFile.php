<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

use App\Core\Storage;

class UploadedFile extends \Symfony\Component\HttpFoundation\File\UploadedFile
{
    public static function fromSymfony(\Symfony\Component\HttpFoundation\File\UploadedFile $file): self
    {
        return new self($file->getPathname(), $file->getClientOriginalName(), $file->getClientMimeType(), $file->getError(), PHP_SAPI === 'cli');
    }

    public function storeAs(string $directory, string $name, string $disk = 'local'): string|false
    {
        $path = trim($directory, '/').'/'.$name;

        return Storage::disk($disk)->put($path, file_get_contents($this->getPathname())) ? $path : false;
    }

    public function extension(): string
    {
        return $this->guessExtension() ?? strtolower($this->getClientOriginalExtension());
    }
}
