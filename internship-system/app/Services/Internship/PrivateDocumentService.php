<?php
/* Module owner: Leow Wei Lun. Modules: M3 Applications and Placements; M4 Internship Reports and Progress. */

namespace App\Services\Internship;

use App\Core\Storage;
use App\Http\Request;
use App\Http\UploadedFile;
use App\Validation\ValidationException;
use Illuminate\Support\Str;
use ZipArchive;

class PrivateDocumentService
{
    public function store(UploadedFile $file, int $studentId, string $extension = 'pdf', string $field = 'document'): string
    {
        $valid = match ($extension) {
            'pdf' => $file->getMimeType() === 'application/pdf'
                && file_get_contents($file->getRealPath(), false, null, 0, 5) === '%PDF-',
            'docx' => self::isValidWordDocument($file),
            default => false,
        };
        if (! $valid || $file->getSize() > 10 * 1024 * 1024) {
            throw ValidationException::withMessages([
                $field => $extension === 'pdf' ? 'Choose a PDF up to 10 MB.' : 'Choose a DOCX up to 10 MB.',
            ]);
        }

        $path = $file->storeAs('internship-documents/'.$studentId, Str::uuid().'.'.$extension, 'local');
        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([$field => 'The file could not be saved. Try again.']);
        }

        return $path;
    }

    public static function isValidWordDocument(UploadedFile $file): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath()) !== true) {
            return false;
        }

        $contentTypes = $zip->getFromName('[Content_Types].xml', 65537);
        $valid = is_string($contentTypes) && strlen($contentTypes) <= 65536
            && stripos($contentTypes, 'vbaProject') === false
            && stripos($contentTypes, 'macroEnabled') === false
            && $zip->locateName('word/document.xml') !== false
            && $zip->locateName('word/vbaProject.bin', ZipArchive::FL_NOCASE) === false;
        $zip->close();

        return $valid;
    }

    public static function originalName(UploadedFile $file, string $fallback): string
    {
        return self::downloadName($file->getClientOriginalName(), $fallback.'.'.strtolower($file->getClientOriginalExtension()));
    }

    public static function downloadName(?string $name, string $fallback): string
    {
        $name = basename(str_replace('\\', '/', $name ?: $fallback));
        $name = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $name));
        $extension = strtolower(pathinfo($fallback, PATHINFO_EXTENSION));
        $stem = trim(str_replace(['<', '>', ':', '"', '|', '?', '*'], '_', pathinfo($name, PATHINFO_FILENAME)), " .\t");

        return Str::limit($stem !== '' ? $stem : pathinfo($fallback, PATHINFO_FILENAME), 190, '').'.'.$extension;
    }

    public function respond(Request $request, ?string $path, int $owner, string $name, string $backRoute)
    {
        $extension = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        abort_unless($path && in_array($extension, ['pdf', 'docx'], true)
            && preg_match('#\Ainternship-documents/'.$owner.'/[a-f0-9-]{36}\.'.$extension.'\z#', $path)
            && Storage::disk('local')->exists($path), 404);
        $name = self::downloadName($name, 'document.'.$extension);

        if ($extension === 'pdf' && $request->boolean('view')) {
            $downloadUrl = $request->url();
            if ($request->query('file') !== null) {
                $downloadUrl .= '?'.http_build_query(['file' => $request->query('file')]);
            }

            return self::viewer($name, $downloadUrl, $backRoute);
        }
        if ($extension === 'pdf' && $request->boolean('preview')) {
            return self::inlinePdf($path, $name);
        }

        return Storage::disk('local')->download($path, $name, [
            'Content-Type' => $extension === 'pdf'
                ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
        ]);
    }

    public static function viewer(string $fileName, string $downloadRoute, string $backRoute)
    {
        return response()->view('internship.resources.preview', [
            'fileName' => $fileName,
            'downloadRoute' => $downloadRoute,
            'inlineRoute' => $downloadRoute.(str_contains($downloadRoute, '?') ? '&' : '?').'preview=1',
            'backRoute' => $backRoute,
        ], 200, ['Cache-Control' => 'no-store, private']);
    }

    public static function inlinePdf(string $path, ?string $name = null)
    {
        $response = response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
        ]);
        if ($name !== null) {
            $name = self::downloadName($name, 'document.pdf');
            $response->setContentDisposition('inline', $name, preg_replace('/[^a-zA-Z0-9._-]/', '_', $name));
        }

        return $response;
    }
}

