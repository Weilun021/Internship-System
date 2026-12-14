<?php
// Local, explicit, read-only provider demonstration. Tokens are never printed.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$service = strtoupper($argv[1] ?? '');
$actorId = $argv[2] ?? '';
$recordId = $argv[3] ?? '';
$services = [
    'L1' => ['consumer' => 'progress', 'path' => '/api/v1/placements/%d/assessment-context', 'record' => true],
    'P1' => ['consumer' => 'accounts', 'path' => '/api/v1/accounts/%d/placement-summary', 'record' => true],
    'P2' => ['consumer' => 'applications', 'path' => '/api/v1/placements/%d/progress-summary', 'record' => true],
    'R1' => ['consumer' => 'reporting', 'path' => '/api/v1/reporting/placements-summary', 'record' => false],
    'R2' => ['consumer' => 'reporting', 'path' => '/api/v1/reporting/progress-summary', 'record' => false],
];
if (! isset($services[$service]) || ! ctype_digit($actorId) || (int) $actorId < 1
    || ($services[$service]['record'] && (! ctype_digit($recordId) || (int) $recordId < 1))) {
    fwrite(STDERR, "Usage: php provider_probe.php L1|P1|P2 ACTOR_ID RECORD_ID [APP_FOLDER]\n       php provider_probe.php R1|R2 ACTOR_ID 0 [APP_FOLDER]\n"); exit(1);
}
$root = realpath($argv[4] ?? dirname(__DIR__, 2).'/internship-system');
if (! $root || ! is_file($root.'/bootstrap/app.php')) { fwrite(STDERR, "Application folder missing.\n"); exit(1); }
try {
    require $root.'/bootstrap/app.php';
    if (! app()->environment(['local', 'testing'])) throw new RuntimeException;
    $spec = $services[$service];
    $token = config('integration.consumers.'.$spec['consumer'].'.token');
    if (! is_string($token) || strlen($token) < 32) {
        fwrite(STDERR, "The configured consumer credential is missing or too short. Ask the operator to check configuration privately.\n"); exit(1);
    }
    $path = $spec['record'] ? sprintf($spec['path'], (int) $recordId) : $spec['path'];
    $requestId = (string) Illuminate\Support\Str::uuid();
    $url = 'http://127.0.0.1:8002'.$path.'?'.http_build_query(['requestID' => $requestId]);
    $headers = [];
    $handle = curl_init($url);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer '.$token, 'X-Actor-ID: '.$actorId],
        CURLOPT_HEADERFUNCTION => function ($curl, $line) use (&$headers): int {
            foreach (['content-type:', 'cache-control:'] as $key) {
                if (str_starts_with(strtolower($line), $key)) $headers[] = trim($line);
            }
            return strlen($line);
        }]);
    $raw = curl_exec($handle); $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE); curl_close($handle);
    if ($raw === false) { fwrite(STDERR, "Provider unavailable. Start the local provider on port 8002.\n"); exit(1); }
    $body = json_decode($raw, true);
    echo "Direct provider request. This is not a website-consumption trace.\n";
    echo "GET ".$url."\nActor ID: ".$actorId."\nConfigured consumer: ".$spec['consumer']." (credential hidden)\nHTTP ".$status."\n";
    foreach ($headers as $line) echo $line."\n";
    echo is_array($body) ? json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n" : "Non-JSON response. Check the endpoint and local service.\n";
    echo 'Request ID matched: '.((is_array($body) && ($body['requestID'] ?? null) === $requestId) ? 'yes' : 'no')."\n";
    exit($status === 200 && ($body['status'] ?? null) === 'S' ? 0 : 1);
} catch (Throwable) {
    fwrite(STDERR, "Demo unavailable. Check local/testing configuration, installed dependencies and the provider. No credential was displayed.\n"); exit(1);
}
