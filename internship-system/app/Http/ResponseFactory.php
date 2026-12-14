<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Http;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ResponseFactory
{
    public function json(array $data, int $status = 200, array $headers = []): JsonResponse
    {
        return new JsonResponse($data, $status, $headers);
    }

    public function view(string $name, array $data = [], int $status = 200, array $headers = []): Response
    {
        return new Response(view($name, $data)->render(), $status, $headers);
    }

    public function file(string $path, array $headers = []): BinaryFileResponse
    {
        return new BinaryFileResponse($path, 200, $headers);
    }

    public function streamDownload(callable $callback, string $name, array $headers = []): StreamedResponse
    {
        $headers['Content-Disposition'] = 'attachment; filename="'.str_replace(['"', "\r", "\n"], '', basename($name)).'"';

        return new StreamedResponse($callback, 200, $headers);
    }
}
