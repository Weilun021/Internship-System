<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

namespace App\Services\Integration;

use App\Models\User;
use App\Validation\ValidationException;
use Illuminate\Support\Str;
use Throwable;

class ModuleClient
{
    public function get(string $path, User $actor, string $consumer): array
    {
        $baseUrl = rtrim(config('integration.base_url'), '/');
        $token = config('integration.consumers.'.$consumer.'.token');
        $host = parse_url($baseUrl, PHP_URL_HOST);
        $port = parse_url($baseUrl, PHP_URL_PORT) ?? (str_starts_with($baseUrl, 'https:') ? 443 : 80);
        $loopback = ['127.0.0.1', 'localhost', '::1'];
        $sameHost = $host === request()->getHost()
            || (in_array($host, $loopback, true) && in_array(request()->getHost(), $loopback, true));
        if ((! app()->environment(['local', 'testing']) && parse_url($baseUrl, PHP_URL_SCHEME) !== 'https') || ! is_string($token) || strlen($token) < 32 || ($sameHost && $port === request()->getPort())) {
            throw ValidationException::withMessages(['service' => 'The module service is unavailable. Ask the Admin to check its configuration.']);
        }
        $requestId = (string) Str::uuid();
        try {
            $handle = curl_init($baseUrl.$path.'?'.http_build_query(['requestID' => $requestId]));
            curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer '.$token, 'X-Actor-ID: '.$actor->id]]);
            try {
                $raw = curl_exec($handle);
                $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
                if ($raw === false) {
                    throw new \RuntimeException('Provider connection failed.');
                }
                $body = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
            } finally {
                curl_close($handle);
            }
            if (($status < 200 || $status >= 300) || ! is_array($body) || ($body['status'] ?? null) !== 'S'
                || ($body['requestID'] ?? null) !== $requestId || ! is_string($body['timeStamp'] ?? null)
                || ! is_array($body['data'] ?? null)) {
                throw new \RuntimeException('Invalid service response.');
            }
            $timestamp = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $body['timeStamp']);
            if (! $timestamp || $timestamp->format('Y-m-d H:i:s') !== $body['timeStamp']) {
                throw new \RuntimeException('Invalid response timestamp.');
            }

            return $body['data'];
        } catch (Throwable) {
            throw ValidationException::withMessages(['service' => 'The module service could not confirm this action. Please try again.']);
        }
    }
}
