<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Core;

use App\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NavigationHistory
{
    public static function remember(Request $request, Response $response): void
    {
        $destination = $request->headers->get('Sec-Fetch-Dest');
        $contentType = strtolower(explode(';', $response->headers->get('Content-Type', ''))[0]);

        // Keep the return page unchanged during background requests.
        if (! $request->isMethod('GET') || $request->is('api/*') || $response->getStatusCode() !== 200
            || $request->isXmlHttpRequest() || $request->expectsJson()
            || ($destination !== null && $destination !== 'document')
            || $contentType !== 'text/html' || $response->headers->has('Content-Disposition')) {
            return;
        }

        session()->put('previous_url', $request->getRequestUri());
    }
}
